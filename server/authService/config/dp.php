<?php
/**
 * Legacy database configuration file
 * @deprecated Use App\Config\Database instead
 */

require_once __DIR__ . '/env.php';
require_once __DIR__ . '/../app/Config/Database.php';

\Env::load();

// Legacy global $pdo variable for backward compatibility
try {
    $pdo = \App\Config\Database::getInstance()->getConnection();
} catch (Exception $e) {
    die("DB connection failed: " . $e->getMessage());
}
