<?php

namespace App\Models;

use App\Config\Database;
use PDO;

class User {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function findByEmail($email) {
        $stmt = $this->pdo->prepare("SELECT * FROM persons WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    public function findById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM persons WHERE person_id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function updatePassword($email, $hashedPassword) {
        $stmt = $this->pdo->prepare("UPDATE persons SET password = ? WHERE email = ?");
        return $stmt->execute([$hashedPassword, $email]);
    }

    public function create($email, $hashedPassword, $role = null) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO persons (email, password, role_category) VALUES (?, ?, ?)"
        );
        return $stmt->execute([$email, $hashedPassword, $role]);
    }
}

