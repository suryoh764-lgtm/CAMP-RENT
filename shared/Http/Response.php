<?php
// shared/Http/Response.php

namespace CampRent\Shared\Http;

class Response
{
    public static function json(mixed $data, int $status = 200, array $headers = []): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Service: ' . ($_ENV['SERVICE_NAME'] ?? 'unknown'));
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Request-ID');

        foreach ($headers as $key => $value) {
            header("{$key}: {$value}");
        }

        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    public static function success(mixed $data, string $message = 'Success', int $status = 200): never
    {
        self::json([
            'success' => true,
            'message' => $message,
            'data'    => $data,
            'meta'    => [
                'timestamp'  => date('c'),
                'service'    => $_ENV['SERVICE_NAME'] ?? 'unknown',
                'request_id' => $_SERVER['HTTP_X_REQUEST_ID'] ?? bin2hex(random_bytes(8)),
            ]
        ], $status);
    }

    public static function error(string $message, int $status = 400, mixed $errors = null): never
    {
        self::json([
            'success' => false,
            'message' => $message,
            'errors'  => $errors,
            'meta'    => [
                'timestamp'  => date('c'),
                'service'    => $_ENV['SERVICE_NAME'] ?? 'unknown',
                'request_id' => $_SERVER['HTTP_X_REQUEST_ID'] ?? bin2hex(random_bytes(8)),
            ]
        ], $status);
    }

    public static function paginated(mixed $items, int $total, int $page, int $perPage): never
    {
        self::json([
            'success' => true,
            'data'    => $items,
            'pagination' => [
                'total'        => $total,
                'per_page'     => $perPage,
                'current_page' => $page,
                'last_page'    => (int) ceil($total / $perPage),
                'from'         => ($page - 1) * $perPage + 1,
                'to'           => min($page * $perPage, $total),
            ]
        ]);
    }
}
