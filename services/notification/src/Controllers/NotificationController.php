<?php
// services/notification/src/Controllers/NotificationController.php

use CampRent\Shared\Database\Connection;
use CampRent\Shared\Http\Response;
use CampRent\Shared\Http\Request;
use CampRent\Shared\Events\EventBus;

class NotificationController
{
    /**
     * POST /api/v1/notifications/send
     * Send a notification
     */
    public function send(Request $request): void
    {
        $pdo = Connection::getInstance();

        // Get template
        $stmt = $pdo->prepare("SELECT * FROM notification_templates WHERE code = ? AND is_active = 1");
        $stmt->execute([$request->input('template_code')]);
        $template = $stmt->fetch();

        if (!$template) {
            Response::error('Template notifikasi tidak ditemukan.', 404);
        }

        // Replace placeholders
        $message = $template['body'];
        $variables = $request->input('variables', []);
        foreach ($variables as $key => $value) {
            $message = str_replace("{{{$key}}}", (string)$value, $message);
        }

        // Insert notification
        $stmt = $pdo->prepare("
            INSERT INTO notifications (
                user_id, booking_id, type, channel, title, message,
                recipient, status, scheduled_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'queued', ?)
        ");
        $stmt->execute([
            $request->input('user_id'),
            $request->input('booking_id'),
            $request->input('type', 'general'),
            $template['channel'],
            $template['name'],
            $message,
            $request->input('recipient'),
            $request->input('scheduled_at'),
        ]);

        $notifId = $pdo->lastInsertId();

        // If not scheduled, send immediately
        if (!$request->input('scheduled_at')) {
            $this->processNotification((int)$notifId);
        }

        Response::success(['notification_id' => $notifId], 'Notifikasi berhasil di-queue.', 201);
    }

    /**
     * Process and send a notification
     */
    public function processNotification(int $notifId): void
    {
        $pdo  = Connection::getInstance();
        $stmt = $pdo->prepare("SELECT * FROM notifications WHERE id = ? AND status = 'queued'");
        $stmt->execute([$notifId]);
        $notif = $stmt->fetch();

        if (!$notif) return;

        try {
            $result = match ($notif['channel']) {
                'sms'   => $this->sendSms($notif['recipient'], $notif['message']),
                'email' => $this->sendEmail($notif['recipient'], $notif['title'], $notif['message']),
                default => ['success' => false, 'error' => 'Unsupported channel'],
            };

            if ($result['success']) {
                $stmt = $pdo->prepare("
                    UPDATE notifications SET status = 'sent', sent_at = NOW(), provider_ref = ?
                    WHERE id = ?
                ");
                $stmt->execute([$result['provider_ref'] ?? null, $notifId]);
            } else {
                $this->handleFailure($notifId, $result['error'] ?? 'Unknown error');
            }

        } catch (\Throwable $e) {
            $this->handleFailure($notifId, $e->getMessage());
        }
    }

    private function sendSms(string $phone, string $message): array
    {
        $provider = $_ENV['SMS_PROVIDER'] ?? 'twilio';

        return match ($provider) {
            'twilio' => $this->sendViaTwilio($phone, $message),
            default  => ['success' => false, 'error' => 'Unknown SMS provider'],
        };
    }

    private function sendViaTwilio(string $phone, string $message): array
    {
        $sid   = $_ENV['TWILIO_SID'] ?? '';
        $token = $_ENV['TWILIO_TOKEN'] ?? '';
        $from  = $_ENV['TWILIO_FROM'] ?? '';

        if (!$sid || !$token) {
            return ['success' => false, 'error' => 'Twilio credentials not configured'];
        }

        $url = "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json";

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query(['To' => $phone, 'From' => $from, 'Body' => $message]),
            CURLOPT_USERPWD        => "{$sid}:{$token}",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 201) {
            $data = json_decode($response, true);
            return [
                'success'      => true,
                'provider_ref' => $data['sid'] ?? null,
            ];
        }

        return ['success' => false, 'error' => "Twilio error: HTTP {$httpCode} - {$response}"];
    }

    private function handleFailure(int $notifId, string $error): void
    {
        $pdo = Connection::getInstance();

        $stmt = $pdo->prepare("
            UPDATE notifications SET
                retry_count = retry_count + 1,
                error_message = ?,
                status = CASE
                    WHEN retry_count >= max_retries THEN 'failed'
                    ELSE 'queued'
                END,
                failed_at = CASE
                    WHEN retry_count >= max_retries THEN NOW()
                    ELSE NULL
                END
            WHERE id = ?
        ");
        $stmt->execute([$error, $notifId]);
    }

    /**
     * GET /api/v1/notifications
     */
    public function index(Request $request): void
    {
        $pdo   = Connection::getInstance();
        $userId = $_SERVER['HTTP_X_USER_ID'] ?? null;

        if (!$userId) {
            Response::error('Unauthorized', 401);
        }

        $stmt = $pdo->prepare("
            SELECT * FROM notifications
            WHERE user_id = ?
            ORDER BY created_at DESC
            LIMIT 50
        ");
        $stmt->execute([$userId]);
        $notifications = $stmt->fetchAll();

        Response::success($notifications);
    }

    private function sendEmail($to, $subject, $body) { return ['success' => false, 'error' => 'Email not implemented']; }
}
