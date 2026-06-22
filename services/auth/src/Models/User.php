<?php
namespace Auth\Models;

use Shared\Database\Connection;
use PDO;

class User {
    private $db;

    public function __construct() {
        $this->db = Connection::getInstance();
    }

    public function findByUsername($username) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        return $stmt->fetch();
    }

    public function create($data) {
        $hash = password_hash($data['password'], PASSWORD_DEFAULT);
        $stmt = $this->db->prepare("INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, ?)");
        return $stmt->execute([
            $data['username'],
            $hash,
            $data['email'],
            $data['role'] ?? 'customer'
        ]);
    }
}
