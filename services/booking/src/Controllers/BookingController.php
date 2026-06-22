<?php
// services/booking/src/Controllers/BookingController.php

use CampRent\Shared\Database\Connection;
use CampRent\Shared\Http\Response;
use CampRent\Shared\Http\Request;
use CampRent\Shared\Helpers\Validator;
use CampRent\Shared\Events\EventBus;

class BookingController
{
    /**
     * POST /api/v1/bookings
     * Create new booking
     */
    public function store(Request $request): void
    {
        $userId = $_SERVER['HTTP_X_USER_ID'] ?? null;
        if (!$userId) {
            Response::error('Unauthorized', 401);
        }

        $validator = new Validator();
        if (!$validator->validate($request->all(), [
            'equipment_id' => 'required|integer',
            'quantity'     => 'required|integer|min:1',
            'start_date'   => 'required|date',
            'end_date'     => 'required|date',
            'insurance'    => 'integer',
        ])) {
            Response::error('Validasi gagal', 422, $validator->errors());
        }

        $startDate = $request->input('start_date');
        $endDate   = $request->input('end_date');
        $quantity  = (int) $request->input('quantity', 1);

        // Validate date range
        if (strtotime($endDate) <= strtotime($startDate)) {
            Response::error('Tanggal selesai harus setelah tanggal mulai.', 400);
        }

        $durationDays = (int) ((strtotime($endDate) - strtotime($startDate)) / 86400);
        if ($durationDays > 30) {
            Response::error('Maksimal durasi sewa adalah 30 hari.', 400);
        }
        if ($durationDays < 1) {
            Response::error('Minimal durasi sewa adalah 1 hari.', 400);
        }

        // Check stock via Equipment Service (HTTP call)
        $stockAvailable = $this->checkEquipmentStock(
            $request->input('equipment_id'),
            $startDate,
            $endDate,
            $quantity
        );

        if (!$stockAvailable) {
            Response::error('Peralatan tidak tersedia untuk tanggal yang dipilih.', 409);
        }

        // Get equipment details via Equipment Service
        $equipment = $this->getEquipment($request->input('equipment_id'));
        if (!$equipment) {
            Response::error('Peralatan tidak ditemukan.', 404);
        }

        // Calculate costs
        $pricePerDay     = $equipment['price_per_day'];
        $rentalCost      = $pricePerDay * $durationDays * $quantity;
        $depositAmount   = $equipment['replacement_value'] * ($_ENV['DEPOSIT_PERCENTAGE'] ?? 30) / 100;
        $insuranceAmount = $request->input('insurance', 0)
            ? $rentalCost * ($_ENV['INSURANCE_PERCENTAGE'] ?? 5) / 100
            : 0;
        $subtotal        = $rentalCost + $depositAmount + $insuranceAmount;
        $totalAmount     = $subtotal;

        // Generate booking code
        $bookingCode = $this->generateBookingCode();

        $pdo = Connection::getInstance();

        $stmt = $pdo->prepare("
            INSERT INTO bookings (
                booking_code, user_id, equipment_id, quantity,
                start_date, end_date, duration_days,
                price_per_day, rental_cost, deposit_amount,
                insurance_amount, insurance_opted,
                subtotal, total_amount, status, customer_notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)
        ");
        $stmt->execute([
            $bookingCode, $userId, $request->input('equipment_id'), $quantity,
            $startDate, $endDate, $durationDays,
            $pricePerDay, $rentalCost, $depositAmount,
            $insuranceAmount, $request->input('insurance', 0) ? 1 : 0,
            $subtotal, $totalAmount,
            $request->input('customer_notes'),
        ]);

        $bookingId = $pdo->lastInsertId();

        // Log status history
        $this->logStatusChange($bookingId, null, 'pending', $userId, 'Booking dibuat');

        // Publish event
        EventBus::publish('booking.created', [
            'booking_id'   => $bookingId,
            'booking_code' => $bookingCode,
            'user_id'      => (int) $userId,
            'equipment_id' => (int) $request->input('equipment_id'),
            'equipment_name' => $equipment['name'],
            'start_date'   => $startDate,
            'end_date'     => $endDate,
            'total_amount' => $totalAmount,
        ]);

        Response::success([
            'booking_id'   => $bookingId,
            'booking_code' => $bookingCode,
            'equipment'    => [
                'id'   => $equipment['id'],
                'name' => $equipment['name'],
            ],
            'duration_days' => $durationDays,
            'cost_breakdown' => [
                'rental_cost'      => $rentalCost,
                'deposit_amount'   => $depositAmount,
                'insurance_amount' => $insuranceAmount,
                'subtotal'         => $subtotal,
                'total_amount'     => $totalAmount,
            ],
            'status' => 'pending',
        ], 'Booking berhasil dibuat.', 201);
    }

    /**
     * POST /api/v1/bookings/{id}/verify
     * Admin verifies booking
     */
    public function verify(Request $request, array $params): void
    {
        $adminId = $_SERVER['HTTP_X_USER_ID'] ?? null;
        $role    = $_SERVER['HTTP_X_USER_ROLE'] ?? '';

        if (!in_array($role, ['admin', 'superadmin'])) {
            Response::error('Akses ditolak.', 403);
        }

        $pdo  = Connection::getInstance();
        $id   = $params['id'];
        $action = $request->input('action', 'approve'); // approve or reject

        $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND status = 'pending'");
        $stmt->execute([$id]);
        $booking = $stmt->fetch();

        if (!$booking) {
            Response::error('Booking tidak ditemukan atau sudah diproses.', 404);
        }

        if ($action === 'approve') {
            $newStatus = 'verified';

            $stmt = $pdo->prepare("
                UPDATE bookings SET status = 'verified',
                    verified_by = ?, verified_at = NOW(), admin_notes = ?
                WHERE id = ?
            ");
            $stmt->execute([$adminId, $request->input('notes'), $id]);

            // Publish event
            EventBus::publish('booking.verified', [
                'booking_id'   => $id,
                'booking_code' => $booking['booking_code'],
                'user_id'      => $booking['user_id'],
            ]);

            $message = 'Booking berhasil diverifikasi.';

        } else {
            $newStatus = 'cancelled';

            $stmt = $pdo->prepare("
                UPDATE bookings SET status = 'cancelled',
                    verified_by = ?, verified_at = NOW(),
                    cancelled_at = NOW(),
                    cancellation_reason = ?, admin_notes = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $adminId,
                $request->input('reason', 'Ditolak oleh admin'),
                $request->input('notes'),
                $id,
            ]);

            EventBus::publish('booking.cancelled', [
                'booking_id'   => $id,
                'booking_code' => $booking['booking_code'],
                'user_id'      => $booking['user_id'],
                'reason'       => $request->input('reason', 'Ditolak oleh admin'),
            ]);

            $message = 'Booking ditolak.';
        }

        $this->logStatusChange($id, 'pending', $newStatus, $adminId, $request->input('notes'));

        Response::success(['booking_id' => $id, 'status' => $newStatus], $message);
    }

    /**
     * POST /api/v1/bookings/{id}/confirm-payment
     */
    public function confirmPayment(Request $request, array $params): void
    {
        $role = $_SERVER['HTTP_X_USER_ROLE'] ?? '';
        if (!in_array($role, ['admin', 'superadmin', 'finance'])) {
            Response::error('Akses ditolak.', 403);
        }

        $pdo  = Connection::getInstance();
        $id   = $params['id'];

        $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND status = 'verified'");
        $stmt->execute([$id]);
        $booking = $stmt->fetch();

        if (!$booking) {
            Response::error('Booking tidak ditemukan atau belum diverifikasi.', 404);
        }

        $stmt = $pdo->prepare("
            UPDATE bookings SET status = 'paid', paid_at = NOW() WHERE id = ?
        ");
        $stmt->execute([$id]);

        $this->logStatusChange($id, 'verified', 'paid', $_SERVER['HTTP_X_USER_ID']);

        // Reserve stock via Equipment Service (Simulated)
        // In reality, this would be an HTTP POST to the equipment service
        $this->reserveStock($booking['equipment_id'], $booking['start_date'], $booking['end_date'], $booking['quantity']);

        // Publish events
        EventBus::publish('booking.paid', [
            'booking_id'   => $id,
            'booking_code' => $booking['booking_code'],
            'user_id'      => $booking['user_id'],
            'total_amount' => $booking['total_amount'],
        ]);

        EventBus::publish('finance.invoice_created', [
            'booking_id'   => $id,
            'booking_code' => $booking['booking_code'],
            'user_id'      => $booking['user_id'],
            'amount'       => $booking['total_amount'],
        ]);

        Response::success(['booking_id' => $id, 'status' => 'paid'], 'Pembayaran dikonfirmasi.');
    }

    /**
     * POST /api/v1/bookings/{id}/checkout
     * Warehouse staff checks out equipment
     */
    public function checkout(Request $request, array $params): void
    {
        $pdo  = Connection::getInstance();
        $id   = $params['id'];

        $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND status = 'paid'");
        $stmt->execute([$id]);
        $booking = $stmt->fetch();

        if (!$booking) {
            Response::error('Booking tidak ditemukan atau belum dibayar.', 404);
        }

        $stmt = $pdo->prepare("
            UPDATE bookings SET status = 'active', checked_out_at = NOW() WHERE id = ?
        ");
        $stmt->execute([$id]);

        $this->logStatusChange($id, 'paid', 'active', $_SERVER['HTTP_X_USER_ID'], 'Barang checkout');

        EventBus::publish('warehouse.checkout', [
            'booking_id'   => $id,
            'booking_code' => $booking['booking_code'],
            'equipment_id' => $booking['equipment_id'],
            'user_id'      => $booking['user_id'],
            'end_date'     => $booking['end_date'],
        ]);

        Response::success(['booking_id' => $id, 'status' => 'active'], 'Checkout berhasil.');
    }

    /**
     * POST /api/v1/bookings/{id}/checkin
     * Warehouse staff checks in returned equipment
     */
    public function checkin(Request $request, array $params): void
    {
        $pdo  = Connection::getInstance();
        $id   = $params['id'];

        $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND status IN ('active', 'overdue')");
        $stmt->execute([$id]);
        $booking = $stmt->fetch();

        if (!$booking) {
            Response::error('Booking tidak ditemukan atau belum aktif.', 404);
        }

        // Calculate late fee
        $lateFee = 0;
        $graceHours = $_ENV['GRACE_PERIOD_HOURS'] ?? 2;
        $returnDeadline = strtotime($booking['end_date'] . ' 23:59:59') + ($graceHours * 3600);

        if (time() > $returnDeadline) {
            $daysLate = (int) ceil((time() - $returnDeadline) / 86400);
            $lateFee = $daysLate * ($_ENV['LATE_FEE_PER_DAY'] ?? 25000);
        }

        // Calculate damage charge
        $damageCharge = 0;
        $conditionIn = $request->input('condition', 'good');
        if (in_array($conditionIn, ['poor', 'damaged'])) {
            $damageCharge = $this->calculateDamageCharge($booking, $conditionIn);
        }

        $stmt = $pdo->prepare("
            UPDATE bookings SET
                status = 'returned',
                checked_in_at = NOW(),
                late_fee = ?,
                damage_charge = ?,
                total_amount = subtotal + ? + ?
            WHERE id = ?
        ");
        $stmt->execute([$lateFee, $damageCharge, $lateFee, $damageCharge, $id]);

        $this->logStatusChange($id, $booking['status'], 'returned', $_SERVER['HTTP_X_USER_ID'],
            "Checkin - Kondisi: {$conditionIn}, Denda: {$lateFee}, Charge: {$damageCharge}");

        // Publish events
        EventBus::publish('warehouse.checkin', [
            'booking_id'     => $id,
            'booking_code'   => $booking['booking_code'],
            'equipment_id'   => $booking['equipment_id'],
            'user_id'        => $booking['user_id'],
            'condition'      => $conditionIn,
            'late_fee'       => $lateFee,
            'damage_charge'  => $damageCharge,
        ]);

        if ($lateFee > 0 || $damageCharge > 0) {
            EventBus::publish('finance.penalty_calculated', [
                'booking_id'    => $id,
                'user_id'       => $booking['user_id'],
                'late_fee'      => $lateFee,
                'damage_charge' => $damageCharge,
                'deposit_amount'=> $booking['deposit_amount'],
            ]);
        }

        Response::success([
            'booking_id'    => $id,
            'status'        => 'returned',
            'late_fee'      => $lateFee,
            'damage_charge' => $damageCharge,
            'deposit_amount'=> $booking['deposit_amount'],
            'refund_amount' => max(0, $booking['deposit_amount'] - $lateFee - $damageCharge),
        ], 'Checkin berhasil.');
    }

    /**
     * GET /api/v1/bookings
     */
    public function index(Request $request): void
    {
        $pdo   = Connection::getInstance();
        $page  = $request->page();
        $limit = $request->perPage();
        $offset = ($page - 1) * $limit;
        $userId = $_SERVER['HTTP_X_USER_ID'] ?? null;
        $role   = $_SERVER['HTTP_X_USER_ROLE'] ?? '';

        $where  = ['1=1'];
        $params = [];

        // Non-admin sees only own bookings
        if (!in_array($role, ['admin', 'superadmin', 'finance', 'warehouse'])) {
            $where[]  = 'b.user_id = ?';
            $params[] = $userId;
        }

        if ($status = $request->input('status')) {
            $where[]  = 'b.status = ?';
            $params[] = $status;
        }

        if ($search = $request->input('search')) {
            $where[]  = '(b.booking_code LIKE ? OR u.name LIKE ?)';
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }

        $whereClause = implode(' AND ', $where);

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings b WHERE {$whereClause}");
        $stmt->execute($params);
        $total = $stmt->fetchColumn();

        $stmt = $pdo->prepare("
            SELECT b.*, u.name as customer_name, u.phone as customer_phone
            FROM bookings b
            JOIN camprent_auth.users u ON b.user_id = u.id
            WHERE {$whereClause}
            ORDER BY b.created_at DESC
            LIMIT {$limit} OFFSET {$offset}
        ");
        $stmt->execute($params);
        $bookings = $stmt->fetchAll();

        Response::paginated($bookings, (int) $total, $page, $limit);
    }

    /**
     * GET /api/v1/bookings/{id}
     */
    public function show(Request $request, array $params): void
    {
        $pdo  = Connection::getInstance();
        $id   = $params['id'];

        $stmt = $pdo->prepare("
            SELECT b.*, u.name as customer_name, u.phone as customer_phone, u.email as customer_email
            FROM bookings b
            JOIN camprent_auth.users u ON b.user_id = u.id
            WHERE b.id = ?
        ");
        $stmt->execute([$id]);
        $booking = $stmt->fetch();

        if (!$booking) {
            Response::error('Booking tidak ditemukan.', 404);
        }

        // Get equipment details
        $equipment = $this->getEquipment($booking['equipment_id']);
        $booking['equipment'] = $equipment;

        // Get status history
        $stmt = $pdo->prepare("
            SELECT * FROM booking_status_history
            WHERE booking_id = ? ORDER BY created_at
        ");
        $stmt->execute([$id]);
        $booking['status_history'] = $stmt->fetchAll();

        Response::success($booking);
    }

    /**
     * GET /api/v1/bookings/stats
     */
    public function stats(Request $request): void
    {
        $pdo = Connection::getInstance();

        $stmt = $pdo->prepare("
            SELECT
                COUNT(*) as total_bookings,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_bookings,
                SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) as overdue_bookings,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_bookings,
                SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as today_bookings,
                SUM(total_amount) as total_revenue,
                SUM(late_fee) as total_late_fees,
                SUM(damage_charge) as total_damage_charges
            FROM bookings
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ");
        $stmt->execute();
        $stats = $stmt->fetch();

        Response::success($stats);
    }

    // ---- Helpers ----

    private function generateBookingCode(): string
    {
        $pdo  = Connection::getInstance();
        $year = date('Y');
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM bookings WHERE booking_code LIKE ?
        ");
        $stmt->execute(["ORD-{$year}-%"]);
        $count = $stmt->fetchColumn() + 1;

        return sprintf('ORD-%s-%04d', $year, $count);
    }

    private function logStatusChange(int $bookingId, ?string $from, string $to, ?int $changedBy, ?string $reason = null): void
    {
        $pdo = Connection::getInstance();
        $stmt = $pdo->prepare("
            INSERT INTO booking_status_history (booking_id, from_status, to_status, changed_by, reason)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$bookingId, $from, $to, $changedBy, $reason]);
    }

    private function checkEquipmentStock(int $equipmentId, string $start, string $end, int $qty): bool
    {
        $url = ($_ENV['EQUIPMENT_SERVICE_URL'] ?? 'http://equipment:8002')
             . "/api/v1/equipment/check-stock?equipment_id={$equipmentId}&start_date={$start}&end_date={$end}&quantity={$qty}";

        $response = @file_get_contents($url);
        if ($response) {
            $data = json_decode($response, true);
            return ($data['data']['is_available'] ?? false) === true;
        }
        return false;
    }

    private function getEquipment(int $id): ?array
    {
        $url = ($_ENV['EQUIPMENT_SERVICE_URL'] ?? 'http://equipment:8002')
             . "/api/v1/equipment/{$id}";

        $response = @file_get_contents($url);
        if ($response) {
            $data = json_decode($response, true);
            return $data['data'] ?? null;
        }
        return null;
    }

    private function reserveStock(int $equipmentId, string $start, string $end, int $qty): void
    {
        // This would call Equipment Service to decrement availability
    }

    private function calculateDamageCharge(array $booking, string $condition): float
    {
        $replacementValue = $booking['deposit_amount'] / 0.3; // back-calculate assuming 30%
        return match ($condition) {
            'poor'     => $replacementValue * 0.20, // 20%
            'damaged'  => $replacementValue * 0.60, // 60%
            default    => 0,
        };
    }
}
