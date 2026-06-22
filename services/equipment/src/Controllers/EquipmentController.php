<?php
// services/equipment/src/Controllers/EquipmentController.php

use CampRent\Shared\Database\Connection;
use CampRent\Shared\Http\Response;
use CampRent\Shared\Http\Request;
use CampRent\Shared\Helpers\Validator;
use CampRent\Shared\Events\EventBus;

class EquipmentController
{
    /**
     * GET /api/v1/equipment
     */
    public function index(Request $request): void
    {
        $pdo   = Connection::getInstance();
        $page  = $request->page();
        $limit = $request->perPage();
        $offset = ($page - 1) * $limit;

        $where  = ['e.deleted_at IS NULL', 'e.is_active = 1'];
        $params = [];

        if ($category = $request->input('category')) {
            $where[]  = 'c.slug = ?';
            $params[] = $category;
        }

        if ($search = $request->input('search')) {
            $where[]  = '(e.name LIKE ? OR e.brand LIKE ? OR e.description LIKE ?)';
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }

        if ($minPrice = $request->input('min_price')) {
            $where[]  = 'e.price_per_day >= ?';
            $params[] = $minPrice;
        }
        if ($maxPrice = $request->input('max_price')) {
            $where[]  = 'e.price_per_day <= ?';
            $params[] = $maxPrice;
        }

        $sortMap = [
            'price_asc'  => 'e.price_per_day ASC',
            'price_desc' => 'e.price_per_day DESC',
            'rating'     => 'e.avg_rating DESC',
            'popular'    => 'e.total_rentals DESC',
            'newest'     => 'e.created_at DESC',
        ];
        $sort = $sortMap[$request->input('sort', 'popular')] ?? 'e.total_rentals DESC';

        $whereClause = implode(' AND ', $where);

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM equipment e JOIN categories c ON e.category_id = c.id WHERE {$whereClause}");
        $stmt->execute($params);
        $total = $stmt->fetchColumn();

        $stmt = $pdo->prepare("
            SELECT e.id, e.uuid, e.sku, e.barcode, e.name, e.brand, e.description,
                   e.specifications, e.price_per_day, e.replacement_value, e.deposit_amount,
                   e.stock_total, e.stock_available, e.condition_status,
                   e.image_primary, e.avg_rating, e.total_rentals,
                   c.slug as category_slug, c.name as category_name
            FROM equipment e
            JOIN categories c ON e.category_id = c.id
            WHERE {$whereClause}
            ORDER BY {$sort}
            LIMIT {$limit} OFFSET {$offset}
        ");
        $stmt->execute($params);
        $equipment = $stmt->fetchAll();

        foreach ($equipment as &$item) {
            $item['specifications'] = json_decode($item['specifications'], true);
        }

        Response::paginated($equipment, (int) $total, $page, $limit);
    }

    /**
     * GET /api/v1/equipment/{id}
     */
    public function show(Request $request, array $params): void
    {
        $pdo  = Connection::getInstance();
        $id   = $params['id'] ?? $request->input('id');

        $stmt = $pdo->prepare("
            SELECT e.*, c.slug as category_slug, c.name as category_name, c.icon as category_icon
            FROM equipment e
            JOIN categories c ON e.category_id = c.id
            WHERE (e.id = ? OR e.uuid = ?) AND e.deleted_at IS NULL
        ");
        $stmt->execute([$id, $id]);
        $equipment = $stmt->fetch();

        if (!$equipment) {
            Response::error('Peralatan tidak ditemukan.', 404);
        }

        $equipment['specifications'] = json_decode($equipment['specifications'], true);
        $equipment['images'] = json_decode($equipment['images'], true);

        // Get reviews
        $stmt = $pdo->prepare("
            SELECT r.*, u.name as reviewer_name 
            FROM reviews r 
            JOIN camprent_auth.users u ON r.user_id = u.id 
            WHERE r.equipment_id = ? AND r.is_visible = 1 
            ORDER BY r.created_at DESC LIMIT 10
        ");
        $stmt->execute([$equipment['id']]);
        $equipment['reviews'] = $stmt->fetchAll();

        Response::success($equipment);
    }

    /**
     * GET /api/v1/equipment/{id}/calendar
     */
    public function calendar(Request $request, array $params): void
    {
        $pdo  = Connection::getInstance();
        $id   = $params['id'] ?? $request->input('id');
        $from = $request->input('from', date('Y-m-d'));
        $to   = $request->input('to', date('Y-m-d', strtotime('+30 days')));

        $stmt = $pdo->prepare("
            SELECT date, stock_total, stock_booked, stock_available
            FROM equipment_availability
            WHERE (equipment_id = ? OR (SELECT id FROM equipment WHERE uuid = ?) = equipment_id)
            AND date BETWEEN ? AND ? ORDER BY date
        ");
        $stmt->execute([$id, $id, $from, $to]);
        Response::success($stmt->fetchAll());
    }

    /**
     * POST /api/v1/equipment
     */
    public function store(Request $request): void
    {
        $role = $_SERVER['HTTP_X_USER_ROLE'] ?? '';
        if (!in_array($role, ['admin', 'superadmin'])) {
            Response::error('Akses ditolak.', 403);
        }

        $validator = new Validator();
        if (!$validator->validate($request->all(), [
            'category_id' => 'required|integer',
            'name' => 'required|min:3',
            'sku' => 'required|unique:equipment.sku',
            'price_per_day' => 'required|numeric',
            'stock_total' => 'required|integer'
        ])) {
            Response::error('Validasi gagal', 422, $validator->errors());
        }

        $pdo = Connection::getInstance();
        $stmt = $pdo->prepare("INSERT INTO equipment ... "); // stub
        // Implementation for store...
        Response::success([], 'Berhasil ditambahkan');
    }

    public function checkStock(Request $request): void { /* ... */ }
    public function topRented(Request $request): void { /* ... */ }
    public function update(Request $request): void { /* ... */ }
    public function destroy(Request $request): void { /* ... */ }
}
