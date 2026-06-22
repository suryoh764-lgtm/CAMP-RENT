<?php
// services/auth/src/Controllers/AuthController.php

use CampRent\Shared\Database\Connection;
use CampRent\Shared\Http\Response;
use CampRent\Shared\Http\Request;
use CampRent\Shared\Helpers\Validator;
use CampRent\Shared\Events\EventBus;

class AuthController
{
    /**
     * POST /api/v1/auth/login
     */
    public function login(Request $request): void
    {
        $validator = new Validator();
        if (!$validator->validate($request->all(), [
            'email'    => 'required|email',
            'password' => 'required|min:6',
        ])) {
            Response::error('Validasi gagal', 422, $validator->errors());
        }

        $pdo  = Connection::getInstance();
        $stmt = $pdo->prepare("
            SELECT id, uuid, name, email, phone, password_hash, role, is_active, is_verified
            FROM users WHERE email = ? AND deleted_at IS NULL
        ");
        $stmt->execute([$request->input('email')]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($request->input('password'), $user['password_hash'])) {
            Response::error('Email atau password salah.', 401);
        }

        if (!$user['is_active']) {
            Response::error('Akun Anda telah dinonaktifkan.', 403);
        }

        // Generate JWT
        $token = $this->generateJwt($user);
        $refreshToken = bin2hex(random_bytes(64));

        // Store refresh token
        $stmt = $pdo->prepare("
            INSERT INTO refresh_tokens (user_id, token, expires_at)
            VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 DAY))
        ");
        $stmt->execute([$user['id'], $refreshToken]);

        // Update last login
        $stmt = $pdo->prepare("
            UPDATE users SET last_login_at = NOW(), last_login_ip = ?
            WHERE id = ?
        ");
        $stmt->execute([$_SERVER['REMOTE_ADDR'] ?? '127.0.0.1', $user['id']]);

        // Log activity
        $this->logActivity($user['id'], 'login', 'user', $user['id'], 'User login');

        Response::success([
            'user' => [
                'id'     => $user['id'],
                'uuid'   => $user['uuid'],
                'name'   => $user['name'],
                'email'  => $user['email'],
                'phone'  => $user['phone'],
                'role'   => $user['role'],
            ],
            'token'         => $token,
            'refresh_token' => $refreshToken,
            'expires_in'    => 86400,
        ], 'Login berhasil.');
    }

    /**
     * POST /api/v1/auth/register
     */
    public function register(Request $request): void
    {
        $validator = new Validator();
        if (!$validator->validate($request->all(), [
            'name'     => 'required|min:3|max:150',
            'email'    => 'required|email|unique:users.email',
            'phone'    => 'required|phone|unique:users.phone',
            'password' => 'required|min:8',
        ])) {
            Response::error('Validasi gagal', 422, $validator->errors());
        }

        $pdo = Connection::getInstance();
        $passwordHash = password_hash($request->input('password'), PASSWORD_BCRYPT, ['cost' => 12]);

        $stmt = $pdo->prepare("
            INSERT INTO users (name, email, phone, password_hash, role, address, city)
            VALUES (?, ?, ?, ?, 'customer', ?, ?)
        ");
        $stmt->execute([
            $request->input('name'),
            $request->input('email'),
            $request->input('phone'),
            $passwordHash,
            $request->input('address'),
            $request->input('city'),
        ]);

        $userId = $pdo->lastInsertId();

        // Publish event for notification service
        EventBus::publish('user.registered', [
            'user_id' => $userId,
            'name'    => $request->input('name'),
            'email'   => $request->input('email'),
            'phone'   => $request->input('phone'),
        ]);

        $this->logActivity($userId, 'register', 'user', $userId, 'New user registered');

        Response::success([
            'user_id' => $userId,
            'message' => 'Registrasi berhasil. Silakan login.',
        ], 'Registrasi berhasil.', 201);
    }

    /**
     * POST /api/v1/auth/refresh
     */
    public function refresh(Request $request): void
    {
        $refreshToken = $request->input('refresh_token');
        if (!$refreshToken) {
            Response::error('Refresh token diperlukan.', 400);
        }

        $pdo  = Connection::getInstance();
        $stmt = $pdo->prepare("
            SELECT rt.*, u.id as user_id, u.name, u.email, u.role, u.is_active
            FROM refresh_tokens rt
            JOIN users u ON rt.user_id = u.id
            WHERE rt.token = ? AND rt.expires_at > NOW() AND rt.revoked = 0
        ");
        $stmt->execute([$refreshToken]);
        $tokenData = $stmt->fetch();

        if (!$tokenData) {
            Response::error('Refresh token tidak valid atau expired.', 401);
        }

        // Revoke old token
        $stmt = $pdo->prepare("UPDATE refresh_tokens SET revoked = 1 WHERE id = ?");
        $stmt->execute([$tokenData['id']]);

        // Generate new tokens
        $user = [
            'id'    => $tokenData['user_id'],
            'name'  => $tokenData['name'],
            'email' => $tokenData['email'],
            'role'  => $tokenData['role'],
        ];
        $newToken = $this->generateJwt($user);
        $newRefreshToken = bin2hex(random_bytes(64));

        $stmt = $pdo->prepare("
            INSERT INTO refresh_tokens (user_id, token, expires_at)
            VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 DAY))
        ");
        $stmt->execute([$tokenData['user_id'], $newRefreshToken]);

        Response::success([
            'token'         => $newToken,
            'refresh_token' => $newRefreshToken,
            'expires_in'    => 86400,
        ], 'Token berhasil di-refresh.');
    }

    /**
     * GET /api/v1/auth/me
     */
    public function me(Request $request): void
    {
        $userId = $_SERVER['HTTP_X_USER_ID'] ?? null;
        if (!$userId) {
            Response::error('Unauthorized', 401);
        }

        $pdo  = Connection::getInstance();
        $stmt = $pdo->prepare("
            SELECT id, uuid, name, email, phone, role, avatar, ktp_number,
                   address, city, is_verified, created_at, last_login_at
            FROM users WHERE id = ? AND deleted_at IS NULL
        ");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user) {
            Response::error('User tidak ditemukan.', 404);
        }

        Response::success($user);
    }

    /**
     * GET /api/v1/auth/users (admin only)
     */
    public function listUsers(Request $request): void
    {
        $role = $_SERVER['HTTP_X_USER_ROLE'] ?? '';
        if (!in_array($role, ['admin', 'superadmin'])) {
            Response::error('Akses ditolak.', 403);
        }

        $pdo   = Connection::getInstance();
        $page  = $request->page();
        $limit = $request->perPage();
        $offset = ($page - 1) * $limit;
        $search = $request->input('search', '');
        $filterRole = $request->input('role', '');

        $where = 'WHERE deleted_at IS NULL';
        $params = [];

        if ($search) {
            $where .= ' AND (name LIKE ? OR email LIKE ? OR phone LIKE ?)';
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }
        if ($filterRole) {
            $where .= ' AND role = ?';
            $params[] = $filterRole;
        }

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users {$where}");
        $stmt->execute($params);
        $total = $stmt->fetchColumn();

        $stmt = $pdo->prepare("
            SELECT id, uuid, name, email, phone, role, is_verified, is_active,
                   created_at, last_login_at
            FROM users {$where}
            ORDER BY created_at DESC
            LIMIT {$limit} OFFSET {$offset}
        ");
        $stmt->execute($params);
        $users = $stmt->fetchAll();

        Response::paginated($users, (int) $total, $page, $limit);
    }

    /**
     * POST /api/v1/auth/logout
     */
    public function logout(Request $request): void
    {
        $refreshToken = $request->input('refresh_token');
        if ($refreshToken) {
            $pdo = Connection::getInstance();
            $stmt = $pdo->prepare("UPDATE refresh_tokens SET revoked = 1 WHERE token = ?");
            $stmt->execute([$refreshToken]);
        }
        Response::success(null, 'Logout berhasil.');
    }

    // ---- Helpers ----

    private function generateJwt(array $user): string
    {
        $header  = base64_encode(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
        $payload = base64_encode(json_encode([
            'sub'  => $user['id'],
            'name' => $user['name'] ?? '',
            'email'=> $user['email'] ?? '',
            'role' => $user['role'] ?? 'customer',
            'iat'  => time(),
            'exp'  => time() + 86400,
        ]));

        $secret = $_ENV['JWT_SECRET'] ?? 'default_secret';
        $signature = base64_encode(hash_hmac('sha256', "{$header}.{$payload}", $secret, true));

        // Clean base64 for JWT
        $header = str_replace(['+', '/', '='], ['-', '_', ''], $header);
        $payload = str_replace(['+', '/', '='], ['-', '_', ''], $payload);
        $signature = str_replace(['+', '/', '='], ['-', '_', ''], $signature);

        return "{$header}.{$payload}.{$signature}";
    }

    private function logActivity(?int $userId, string $action, ?string $entityType, ?int $entityId, ?string $description): void
    {
        try {
            $pdo = Connection::getInstance();
            $stmt = $pdo->prepare("
                INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$userId, $action, $entityType, $entityId, $description, $_SERVER['REMOTE_ADDR'] ?? '']);
        } catch (\Throwable $e) {
            error_log("Activity log failed: " . $e->getMessage());
        }
    }

    public function updateProfile(Request $request): void { /* stub */ }
    public function uploadKtp(Request $request): void { /* stub */ }
}
