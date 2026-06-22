<?php
// services/finance/src/Controllers/InvoiceController.php

use CampRent\Shared\Database\Connection;
use CampRent\Shared\Http\Response;
use CampRent\Shared\Http\Request;
use CampRent\Shared\Events\EventBus;

class InvoiceController
{
    /**
     * GET /api/v1/invoices
     */
    public function index(Request $request): void
    {
        $pdo   = Connection::getInstance();
        $page  = $request->page();
        $limit = $request->perPage();
        $offset = ($page - 1) * $limit;

        $where  = ['1=1'];
        $params = [];

        if ($status = $request->input('status')) {
            $where[]  = 'i.status = ?';
            $params[] = $status;
        }
        if ($search = $request->input('search')) {
            $where[]  = '(i.invoice_number LIKE ? OR i.booking_id LIKE ?)';
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }

        $whereClause = implode(' AND ', $where);

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM invoices i WHERE {$whereClause}");
        $stmt->execute($params);
        $total = $stmt->fetchColumn();

        $stmt = $pdo->prepare("
            SELECT i.*, u.name as customer_name
            FROM invoices i
            JOIN camprent_auth.users u ON i.user_id = u.id
            WHERE {$whereClause}
            ORDER BY i.created_at DESC
            LIMIT {$limit} OFFSET {$offset}
        ");
        $stmt->execute($params);
        $invoices = $stmt->fetchAll();

        Response::paginated($invoices, (int) $total, $page, $limit);
    }

    /**
     * POST /api/v1/invoices/generate/{booking_id}
     * Auto-generate invoice from booking event
     */
    public function generateFromBooking(int $bookingId, string $bookingCode, int $userId, float $amount): void
    {
        $pdo = Connection::getInstance();

        // Check if invoice already exists
        $stmt = $pdo->prepare("SELECT id FROM invoices WHERE booking_id = ?");
        $stmt->execute([$bookingId]);
        if ($stmt->fetch()) return; // already exists

        $invoiceNumber = $this->generateInvoiceNumber();

        // Get booking details
        $bookingUrl = ($_ENV['BOOKING_SERVICE_URL'] ?? 'http://booking:8003')
                    . "/api/v1/bookings/{$bookingId}";
        $response = @file_get_contents($bookingUrl);
        $bookingData = json_decode($response, true)['data'] ?? [];

        $stmt = $pdo->prepare("
            INSERT INTO invoices (
                invoice_number, booking_id, user_id, invoice_type,
                rental_subtotal, deposit_amount, insurance_amount,
                total_amount, amount_due, status, due_date
            ) VALUES (?, ?, ?, 'rental', ?, ?, ?, ?, ?, 'sent', ?)
        ");
        $stmt->execute([
            $invoiceNumber,
            $bookingId,
            $userId,
            $bookingData['rental_cost'] ?? 0,
            $bookingData['deposit_amount'] ?? 0,
            $bookingData['insurance_amount'] ?? 0,
            $amount,
            $amount,
            date('Y-m-d', strtotime('+3 days')),
        ]);

        // Create deposit record
        $stmt = $pdo->prepare("
            INSERT INTO deposits (booking_id, user_id, amount_held, status)
            VALUES (?, ?, ?, 'held')
        ");
        $stmt->execute([$bookingId, $userId, $bookingData['deposit_amount'] ?? 0]);
    }

    /**
     * POST /api/v1/transactions
     * Record a payment
     */
    public function recordPayment(Request $request): void
    {
        $validator = new \CampRent\Shared\Helpers\Validator();
        if (!$validator->validate($request->all(), [
            'invoice_id'     => 'required|integer',
            'booking_id'     => 'required|integer',
            'amount'         => 'required|numeric',
            'payment_method' => 'required',
        ])) {
            Response::error('Validasi gagal', 422, $validator->errors());
        }

        $userId = $_SERVER['HTTP_X_USER_ID'] ?? $request->input('user_id');
        $pdo = Connection::getInstance();

        $trxCode = 'TRX-' . date('Ymd') . '-' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);

        $stmt = $pdo->prepare("
            INSERT INTO transactions (
                transaction_code, invoice_id, booking_id, user_id,
                type, amount, direction, payment_method,
                payment_reference, bank_name, status, processed_by, paid_at
            ) VALUES (?, ?, ?, ?, 'payment', ?, 'in', ?, ?, ?, 'completed', ?, NOW())
        ");
        $stmt->execute([
            $trxCode,
            $request->input('invoice_id'),
            $request->input('booking_id'),
            $userId,
            $request->input('amount'),
            $request->input('payment_method'),
            $request->input('payment_reference'),
            $request->input('bank_name'),
            $userId,
        ]);

        // Update invoice
        $stmt = $pdo->prepare("
            UPDATE invoices SET
                amount_paid = amount_paid + ?,
                amount_due = amount_due - ?,
                status = CASE WHEN amount_due - ? <= 0 THEN 'paid' ELSE 'partial' END,
                paid_at = CASE WHEN amount_due - ? <= 0 THEN NOW() ELSE paid_at END
            WHERE id = ?
        ");
        $amount = $request->input('amount');
        $stmt->execute([$amount, $amount, $amount, $amount, $request->input('invoice_id')]);

        EventBus::publish('finance.payment_received', [
            'transaction_code' => $trxCode,
            'booking_id'       => $request->input('booking_id'),
            'amount'           => $amount,
            'payment_method'   => $request->input('payment_method'),
        ]);

        Response::success(['transaction_code' => $trxCode], 'Pembayaran berhasil dicatat.', 201);
    }

    /**
     * GET /api/v1/finance/revenue
     * Revenue analytics
     */
    public function revenue(Request $request): void
    {
        $pdo    = Connection::getInstance();
        $period = $request->input('period', 'monthly');
        $year   = $request->input('year', date('Y'));

        // Monthly revenue
        $stmt = $pdo->prepare("
            SELECT
                MONTH(created_at) as month,
                COUNT(*) as invoice_count,
                SUM(rental_subtotal) as total_rental,
                SUM(deposit_amount) as total_deposit,
                SUM(late_fee) as total_late_fee,
                SUM(damage_charge) as total_damage,
                SUM(total_amount) as total_amount,
                SUM(amount_paid) as total_paid
            FROM invoices
            WHERE YEAR(created_at) = ?
            GROUP BY MONTH(created_at)
            ORDER BY month
        ");
        $stmt->execute([$year]);
        $monthly = $stmt->fetchAll();

        // Revenue daily summary
        $stmt = $pdo->prepare("
            SELECT rd.*
            FROM revenue_daily rd
            WHERE rd.report_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            ORDER BY rd.report_date
        ");
        $stmt->execute();
        $daily = $stmt->fetchAll();

        Response::success([
            'year'   => (int) $year,
            'monthly'=> $monthly,
            'daily'  => $daily,
            'summary' => [
                'total_revenue' => (float) array_sum(array_column($monthly, 'total_rental')),
                'total_late_fees' => (float) array_sum(array_column($monthly, 'total_late_fee')),
                'total_damage' => (float) array_sum(array_column($monthly, 'total_damage')),
            ]
        ]);
    }

    private function generateInvoiceNumber(): string
    {
        $pdo  = Connection::getInstance();
        $year = date('Y');
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM invoices WHERE invoice_number LIKE ?");
        $stmt->execute(["INV-{$year}-%"]);
        $count = $stmt->fetchColumn() + 1;

        return sprintf('INV-%s-%04d', $year, $count);
    }

    public function show(Request $request, array $params): void { /* stub */ }
    public function listDeposits(Request $request): void { /* stub */ }
}
