<?php
// services/equipment/src/Controllers/CategoryController.php

use CampRent\Shared\Database\Connection;
use CampRent\Shared\Http\Response;
use CampRent\Shared\Http\Request;

class CategoryController
{
    public function index(Request $request): void
    {
        $pdo  = Connection::getInstance();
        $stmt = $pdo->prepare("
            SELECT c.*,
                   COUNT(e.id) as equipment_count,
                   SUM(e.stock_available) as total_available
            FROM categories c
            LEFT JOIN equipment e ON c.id = e.category_id AND e.deleted_at IS NULL
            WHERE c.is_active = 1
            GROUP BY c.id
            ORDER BY c.sort_order
        ");
        $stmt->execute();
        $categories = $stmt->fetchAll();

        Response::success($categories);
    }

    public function store(Request $request): void
    {
        $role = $_SERVER['HTTP_X_USER_ROLE'] ?? '';
        if (!in_array($role, ['admin', 'superadmin'])) {
            Response::error('Akses ditolak.', 403);
        }

        $pdo = Connection::getInstance();
        $slug = strtolower(preg_replace('/[^a-z0-9]+/', '-', $request->input('name')));

        $stmt = $pdo->prepare("
            INSERT INTO categories (slug, name, description, icon, sort_order)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $slug,
            $request->input('name'),
            $request->input('description'),
            $request->input('icon'),
            $request->input('sort_order', 0),
        ]);

        Response::success(['id' => $pdo->lastInsertId()], 'Kategori berhasil ditambahkan.', 201);
    }
}
