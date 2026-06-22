<?php
// services/notification/cron/auto-penalty.php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../../../shared/Database/Connection.php';

use CampRent\Shared\Database\Connection;

echo "[" . date('Y-m-d H:i:s') . "] Starting auto-penalty calculation...\n";

try {
    $pdo = Connection::getInstance();
    $lateFeePerDay = (float) ($_ENV['LATE_FEE_PER_DAY'] ?? 25000);

    // Find overdue bookings without penalty calculated
    $stmt = $pdo->prepare("
        SELECT b.id, b.booking_code, b.end_date, b.user_id, b.deposit_amount,
               DATEDIFF(CURDATE(), b.end_date) as days_late
        FROM camprent_booking.bookings b
        WHERE b.status = 'overdue'
        AND b.late_fee = 0
        AND DATEDIFF(CURDATE(), b.end_date) > 0
    ");
    $stmt->execute();
    $overdueBookings = $stmt->fetchAll();

    foreach ($overdueBookings as $booking) {
        $daysLate = (int) $booking['days_late'];
        $lateFee  = $daysLate * $lateFeePerDay;

        // Cap at 100% of replacement value
        $replacementValue = $booking['deposit_amount'] / (($_ENV['DEPOSIT_PERCENTAGE'] ?? 30) / 100);
        $lateFee = min($lateFee, $replacementValue);

        echo "  Booking {$booking['booking_code']}: {$daysLate} days late, fee = Rp " . number_format($lateFee, 0, ',', '.') . "\n";

        // Update booking
        $stmt = $pdo->prepare("
            UPDATE camprent_booking.bookings SET late_fee = ? WHERE id = ?
        ");
        $stmt->execute([$lateFee, $booking['id']]);

        // Send SMS warning
        $stmt = $pdo->prepare("
            SELECT name, phone FROM camprent_auth.users WHERE id = ?
        ");
        $stmt->execute([$booking['user_id']]);
        $user = $stmt->fetch();

        if ($user) {
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, booking_id, type, channel, title, message, recipient, status, sent_at)
                VALUES (?, ?, 'late_return_warning', 'sms', 'Peringatan Keterlambatan', ?, ?, 'sent', NOW())
            ");
            $message = "Hai {$user['name']}, booking {$booking['booking_code']} TERLAMBAT {$daysLate} hari. Denda: Rp " . number_format($lateFee, 0, ',', '.') . ". Segera kembalikan! - CampRent Pro";
            $stmt->execute([$booking['user_id'], $booking['id'], $message, $user['phone']]);
        }
    }

    echo "  Processed " . count($overdueBookings) . " bookings.\n";

} catch (\Throwable $e) {
    echo "  ERROR: " . $e->getMessage() . "\n";
}

echo "[" . date('Y-m-d H:i:s') . "] Auto-penalty complete.\n";
