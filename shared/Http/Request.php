<?php
// shared/Http/Request.php

namespace CampRent\Shared\Http;

class Request
{
    private array $body;
    private array $query;
    private array $headers;

    public function __construct()
    {
        $this->body    = json_decode(file_get_contents('php://input'), true) ?? [];
        $this->query   = $_GET;
        $this->headers = getallheaders() ?? [];
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->query, $this->body);
    }

    public function header(string $key, string $default = null): ?string
    {
        return $this->headers[$key] ?? $default;
    }

    public function bearerToken(): ?string
    {
        $auth = $this->header('Authorization', '');
        if (str_starts_with($auth, 'Bearer ')) {
            return substr($auth, 7);
        }
        return null;
    }

    public function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD']);
    }

    public function path(): string
    {
        return parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    }

    public function page(): int
    {
        return max(1, (int) $this->input('page', 1));
    }

    public function perPage(): int
    {
        return min(100, max(1, (int) $this->input('per_page', 15)));
    }
}
