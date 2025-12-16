<?php

namespace App\Config;

use PDO;
use PDOException;
use Exception;

class Database {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        require_once __DIR__ . '/../../config/env.php';
        \Env::load();

        $dsn = sprintf(
            "mysql:host=%s;dbname=%s;charset=%s",
            \Env::get('DB_HOST', 'localhost'),
            \Env::get('DB_NAME', 'FCB'),
            \Env::get('DB_CHARSET', 'utf8')
        );

        $user = \Env::get('DB_USER', 'root');
        $pass = \Env::get('DB_PASS', '');

        try {
            $this->pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        } catch (PDOException $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->pdo;
    }

    private function __clone() {}
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

