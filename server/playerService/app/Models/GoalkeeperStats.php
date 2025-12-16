<?php

namespace App\Models;

use App\Config\Database;
use PDO;

class GoalkeeperStats {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function getByPlayerId($playerId) {
        $stmt = $this->pdo->prepare(
            "SELECT id, player_id, diving, handling, kicking, reflexes, positioning
             FROM goalkeeper_stats 
             WHERE player_id = ?"
        );
        $stmt->execute([$playerId]);
        return $stmt->fetch();
    }

    public function update($playerId, $stats) {
        // Check if stats exist
        $existing = $this->getByPlayerId($playerId);
        
        if ($existing) {
            // Update existing stats
            $stmt = $this->pdo->prepare(
                "UPDATE goalkeeper_stats SET 
                    diving = ?, handling = ?, kicking = ?, reflexes = ?, positioning = ?
                 WHERE player_id = ?"
            );
            return $stmt->execute([
                $stats['diving'] ?? 0,
                $stats['handling'] ?? 0,
                $stats['kicking'] ?? 0,
                $stats['reflexes'] ?? 0,
                $stats['positioning'] ?? 0,
                $playerId
            ]);
        } else {
            // Create new stats
            $stmt = $this->pdo->prepare(
                "INSERT INTO goalkeeper_stats 
                    (player_id, diving, handling, kicking, reflexes, positioning)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            return $stmt->execute([
                $playerId,
                $stats['diving'] ?? 0,
                $stats['handling'] ?? 0,
                $stats['kicking'] ?? 0,
                $stats['reflexes'] ?? 0,
                $stats['positioning'] ?? 0
            ]);
        }
    }
}

