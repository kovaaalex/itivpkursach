<?php

namespace App\Models;

use App\Config\Database;
use PDO;

class PlayerStats {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function getByPlayerId($playerId) {
        $stmt = $this->pdo->prepare(
            "SELECT id, player_id, pace, crossing, shooting, finishing, shot_accuracy, 
                    passing, creativity, teamwork, dribbling, strength, tackling, 
                    interceptions, blocked_shots, forward_heading, stamina
             FROM player_stats 
             WHERE player_id = ?"
        );
        $stmt->execute([$playerId]);
        return $stmt->fetch();
    }

    public function getAll() {
        $stmt = $this->pdo->prepare(
            "SELECT id, player_id, pace, crossing, shooting, finishing, shot_accuracy, 
                    passing, creativity, teamwork, dribbling, strength, tackling, 
                    interceptions, blocked_shots, forward_heading, stamina
             FROM player_stats 
             ORDER BY player_id"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function update($playerId, $stats) {
        // Check if stats exist
        $existing = $this->getByPlayerId($playerId);
        
        if ($existing) {
            // Update existing stats
            $stmt = $this->pdo->prepare(
                "UPDATE player_stats SET 
                    pace = ?, crossing = ?, shooting = ?, finishing = ?, shot_accuracy = ?,
                    passing = ?, creativity = ?, teamwork = ?, dribbling = ?, strength = ?,
                    tackling = ?, interceptions = ?, blocked_shots = ?, forward_heading = ?, stamina = ?
                 WHERE player_id = ?"
            );
            return $stmt->execute([
                $stats['pace'] ?? 0,
                $stats['crossing'] ?? 0,
                $stats['shooting'] ?? 0,
                $stats['finishing'] ?? 0,
                $stats['shot_accuracy'] ?? 0,
                $stats['passing'] ?? 0,
                $stats['creativity'] ?? 0,
                $stats['teamwork'] ?? 0,
                $stats['dribbling'] ?? 0,
                $stats['strength'] ?? 0,
                $stats['tackling'] ?? 0,
                $stats['interceptions'] ?? 0,
                $stats['blocked_shots'] ?? 0,
                $stats['forward_heading'] ?? 0,
                $stats['stamina'] ?? 0,
                $playerId
            ]);
        } else {
            // Create new stats
            $stmt = $this->pdo->prepare(
                "INSERT INTO player_stats 
                    (player_id, pace, crossing, shooting, finishing, shot_accuracy,
                     passing, creativity, teamwork, dribbling, strength, tackling,
                     interceptions, blocked_shots, forward_heading, stamina)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            return $stmt->execute([
                $playerId,
                $stats['pace'] ?? 0,
                $stats['crossing'] ?? 0,
                $stats['shooting'] ?? 0,
                $stats['finishing'] ?? 0,
                $stats['shot_accuracy'] ?? 0,
                $stats['passing'] ?? 0,
                $stats['creativity'] ?? 0,
                $stats['teamwork'] ?? 0,
                $stats['dribbling'] ?? 0,
                $stats['strength'] ?? 0,
                $stats['tackling'] ?? 0,
                $stats['interceptions'] ?? 0,
                $stats['blocked_shots'] ?? 0,
                $stats['forward_heading'] ?? 0,
                $stats['stamina'] ?? 0
            ]);
        }
    }
}

