<?php

namespace App\Models;

use App\Config\Database;
use PDO;

class Injury {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /**
     * Get all injuries for a player
     */
    public function getByPlayerId($playerId) {
        $stmt = $this->pdo->prepare(
            "SELECT 
                i.injury_id,
                i.injury_name,
                i.min_recovery_days,
                pi.id as player_injury_id,
                pi.player_id,
                pi.date_injured,
                pi.date_recovered,
                p.player_id as player_db_id,
                p.position,
                pers.person_id,
                pers.first_name,
                pers.last_name
             FROM player_injuries pi
             INNER JOIN injuries i ON pi.injury_id = i.injury_id
             INNER JOIN players p ON pi.player_id = p.player_id
             INNER JOIN persons pers ON p.person_id = pers.person_id
             WHERE pi.player_id = ?
             ORDER BY pi.date_injured DESC"
        );
        $stmt->execute([$playerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get injury by ID
     */
    public function getById($injuryId) {
        $stmt = $this->pdo->prepare(
            "SELECT 
                i.*,
                pi.player_id,
                pi.date_injured,
                pi.date_recovered
             FROM injuries i
             LEFT JOIN player_injuries pi ON i.injury_id = pi.injury_id
             WHERE i.injury_id = ?"
        );
        $stmt->execute([$injuryId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get all injury types (справочник травм)
     */
    public function getAllInjuryTypes() {
        $stmt = $this->pdo->prepare("SELECT * FROM injuries ORDER BY injury_name");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Add injury to player
     */
    public function addToPlayer($playerId, $injuryId, $dateInjured, $dateRecovered = null) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO player_injuries 
                (player_id, injury_id, date_injured, date_recovered)
             VALUES (?, ?, ?, ?)"
        );
        return $stmt->execute([$playerId, $injuryId, $dateInjured, $dateRecovered]);
    }

    /**
     * Create new injury type (в справочник)
     */
    public function createInjuryType($injuryName, $minRecoveryDays, $description = null) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO injuries 
                (injury_name, min_recovery_days, description)
             VALUES (?, ?, ?)"
        );
        return $stmt->execute([$injuryName, $minRecoveryDays, $description]);
    }

    /**
     * Update player injury record
     */
    public function updatePlayerInjury($playerInjuryId, $dateRecovered) {
        $stmt = $this->pdo->prepare(
            "UPDATE player_injuries 
             SET date_recovered = ?
             WHERE id = ?"
        );
        return $stmt->execute([$dateRecovered, $playerInjuryId]);
    }

    /**
     * Delete injury from player
     */
    public function deleteFromPlayer($playerInjuryId) {
        $stmt = $this->pdo->prepare(
            "DELETE FROM player_injuries WHERE id = ?"
        );
        return $stmt->execute([$playerInjuryId]);
    }

    /**
     * Delete injury type (только если не используется)
     */
    public function deleteInjuryType($injuryId) {
        // Проверяем, используется ли травма
        $checkStmt = $this->pdo->prepare(
            "SELECT COUNT(*) as count FROM player_injuries WHERE injury_id = ?"
        );
        $checkStmt->execute([$injuryId]);
        $result = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            throw new \Exception("Cannot delete injury type - it is used by players");
        }
        
        $stmt = $this->pdo->prepare("DELETE FROM injuries WHERE injury_id = ?");
        return $stmt->execute([$injuryId]);
    }

    /**
     * Get players currently injured
     */
    public function getCurrentlyInjuredPlayers() {
        $stmt = $this->pdo->prepare(
            "SELECT 
                pi.player_id,
                p.position,
                p.jersey_number,
                pers.first_name,
                pers.last_name,
                i.injury_name,
                pi.date_injured,
                DATEDIFF(CURDATE(), pi.date_injured) as days_injured,
                i.min_recovery_days
             FROM player_injuries pi
             INNER JOIN injuries i ON pi.injury_id = i.injury_id
             INNER JOIN players p ON pi.player_id = p.player_id
             INNER JOIN persons pers ON p.person_id = pers.person_id
             WHERE pi.date_recovered IS NULL OR pi.date_recovered > CURDATE()
             ORDER BY pi.date_injured DESC"
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}