<?php

namespace App\Models;

use App\Config\Database;
use PDO;

class MedicalClearance {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /**
     * Получить статус "медицинского допуска" всех игроков
     * Здесь "медицинский допуск" определяется по полю is_injured и последним травмам
     */
    public function getAllPlayersWithClearanceStatus() {
        $stmt = $this->pdo->prepare(
            "SELECT 
                p.person_id,
                p.first_name,
                p.last_name,
                p.date_of_birth,
                p.nationality,
                pl.player_id,
                pl.position,
                pl.jersey_number,
                pl.is_injured,
                pl.height,
                pl.weight,
                -- Получаем последнюю травму (если есть)
                (
                    SELECT pi.date_injured 
                    FROM player_injuries pi 
                    WHERE pi.player_id = pl.player_id 
                    AND pi.date_recovered IS NULL 
                    ORDER BY pi.date_injured DESC 
                    LIMIT 1
                ) as last_injury_date,
                -- Получаем дату последнего восстановления
                (
                    SELECT MAX(pi.date_recovered) 
                    FROM player_injuries pi 
                    WHERE pi.player_id = pl.player_id 
                    AND pi.date_recovered IS NOT NULL
                ) as last_recovery_date
             FROM persons p
             INNER JOIN players pl ON p.person_id = pl.player_id  -- Обратите внимание: pl.player_id = p.person_id
             WHERE p.role_category = 'player'
             ORDER BY pl.jersey_number ASC, p.last_name ASC"
        );
        $stmt->execute();
        $players = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Обрабатываем данные для создания статуса "допуска"
        foreach ($players as &$player) {
            $player['medical_status'] = $this->calculateMedicalStatus($player);
            $player['is_cleared_to_play'] = !$player['is_injured'];
            $player['clearance_reason'] = $player['is_injured'] ? 
                'Травмирован' : 'Здоров и допущен к игре';
        }
        
        return $players;
    }

    /**
     * Получить детальную медицинскую информацию по игроку
     */
    public function getPlayerMedicalInfo($playerId) {
        $stmt = $this->pdo->prepare(
            "SELECT 
                p.person_id,
                p.first_name,
                p.last_name,
                p.date_of_birth,
                p.nationality,
                pl.player_id,
                pl.position,
                pl.jersey_number,
                pl.is_injured,
                pl.height,
                pl.weight,
                pl.goals_scored,
                pl.assists,
                pl.count_matches,
                -- История травм
                (
                    SELECT JSON_ARRAYAGG(
                        JSON_OBJECT(
                            'injury_date', pi.date_injured,
                            'recovery_date', pi.date_recovered,
                            'days_injured', 
                            CASE 
                                WHEN pi.date_recovered IS NOT NULL THEN 
                                    DATEDIFF(pi.date_recovered, pi.date_injured)
                                ELSE 
                                    DATEDIFF(CURDATE(), pi.date_injured)
                            END
                        )
                    )
                    FROM player_injuries pi
                    WHERE pi.player_id = pl.player_id
                ) as injury_history
             FROM persons p
             INNER JOIN players pl ON p.person_id = pl.player_id
             WHERE pl.player_id = ?"
        );
        $stmt->execute([$playerId]);
        $player = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($player) {
            $player['medical_status'] = $this->calculateMedicalStatus($player);
            $player['is_cleared_to_play'] = !$player['is_injured'];
            
            // Дополнительная аналитика
            $player['medical_analysis'] = $this->getMedicalAnalysis($playerId);
        }
        
        return $player;
    }

    /**
     * Обновить медицинский статус игрока (травмирован/здоров)
     */
    public function updatePlayerInjuryStatus($playerId, $isInjured, $injuryNotes = null) {
        $stmt = $this->pdo->prepare(
            "UPDATE players 
             SET is_injured = ?, 
                 updated_at = CURRENT_TIMESTAMP 
             WHERE player_id = ?"
        );
        
        $success = $stmt->execute([$isInjured ? 1 : 0, $playerId]);
        
        // Если игрок травмирован, можно создать запись в таблице травм
        if ($success && $isInjured) {
            $this->createInjuryRecord($playerId, $injuryNotes);
        }
        
        return $success;
    }

    /**
     * Получить список травмированных игроков
     */
    public function getInjuredPlayers() {
        $stmt = $this->pdo->prepare(
            "SELECT 
                p.person_id,
                p.first_name,
                p.last_name,
                pl.player_id,
                pl.position,
                pl.jersey_number,
                pl.is_injured,
                (
                    SELECT pi.date_injured 
                    FROM player_injuries pi 
                    WHERE pi.player_id = pl.player_id 
                    AND pi.date_recovered IS NULL 
                    ORDER BY pi.date_injured DESC 
                    LIMIT 1
                ) as injury_date,
                (
                    SELECT i.injury_name 
                    FROM player_injuries pi 
                    INNER JOIN injuries i ON pi.injury_id = i.injury_id 
                    WHERE pi.player_id = pl.player_id 
                    AND pi.date_recovered IS NULL 
                    ORDER BY pi.date_injured DESC 
                    LIMIT 1
                ) as injury_type
             FROM persons p
             INNER JOIN players pl ON p.person_id = pl.player_id
             WHERE pl.is_injured = 1
             ORDER BY injury_date ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Получить список здоровых игроков (допущенных к игре)
     */
    public function getClearedPlayers() {
        $stmt = $this->pdo->prepare(
            "SELECT 
                p.person_id,
                p.first_name,
                p.last_name,
                pl.player_id,
                pl.position,
                pl.jersey_number,
                pl.is_injured,
                'Допущен к игре' as clearance_status
             FROM persons p
             INNER JOIN players pl ON p.person_id = pl.player_id
             WHERE pl.is_injured = 0
             ORDER BY pl.position, pl.jersey_number"
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Создать запись о травме
     */
    private function createInjuryRecord($playerId, $notes = null) {
        // Если нужно, можно создать запись в player_injuries
        // Пока просто заглушка
        return true;
    }

    /**
     * Рассчитать медицинский статус на основе данных
     */
    private function calculateMedicalStatus($playerData) {
        if ($playerData['is_injured']) {
            if ($playerData['last_injury_date']) {
                $injuryDate = new \DateTime($playerData['last_injury_date']);
                $today = new \DateTime();
                $daysInjured = $today->diff($injuryDate)->days;
                
                if ($daysInjured < 7) {
                    return 'Острая травма (до 7 дней)';
                } elseif ($daysInjured < 30) {
                    return 'Среднесрочная травма (7-30 дней)';
                } else {
                    return 'Долгосрочная травма (более 30 дней)';
                }
            }
            return 'Травмирован';
        }
        
        if ($playerData['last_recovery_date']) {
            $recoveryDate = new \DateTime($playerData['last_recovery_date']);
            $today = new \DateTime();
            $daysSinceRecovery = $today->diff($recoveryDate)->days;
            
            if ($daysSinceRecovery < 14) {
                return 'Недавно восстановившийся (менее 14 дней)';
            }
        }
        
        return 'Здоров';
    }

    /**
     * Получить медицинскую аналитику по игроку
     */
    private function getMedicalAnalysis($playerId) {
        $stmt = $this->pdo->prepare(
            "SELECT 
                COUNT(*) as total_injuries,
                SUM(CASE WHEN date_recovered IS NULL THEN 1 ELSE 0 END) as active_injuries,
                AVG(DATEDIFF(
                    COALESCE(date_recovered, CURDATE()), 
                    date_injured
                )) as avg_recovery_days,
                MIN(date_injured) as first_injury,
                MAX(date_injured) as last_injury
             FROM player_injuries 
             WHERE player_id = ?"
        );
        $stmt->execute([$playerId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Получить статистику по травмам для всех игроков
     */
    public function getInjuryStatistics() {
        $stmt = $this->pdo->prepare(
            "SELECT 
                pl.position,
                COUNT(DISTINCT pl.player_id) as total_players,
                SUM(pl.is_injured) as currently_injured,
                (
                    SELECT COUNT(DISTINCT pi.player_id)
                    FROM player_injuries pi
                    WHERE pi.player_id = pl.player_id
                    AND pi.date_recovered IS NULL
                ) as players_with_active_injuries,
                (
                    SELECT AVG(DATEDIFF(
                        COALESCE(pi.date_recovered, CURDATE()), 
                        pi.date_injured
                    ))
                    FROM player_injuries pi
                    WHERE pi.player_id = pl.player_id
                ) as avg_recovery_days_by_position
             FROM players pl
             GROUP BY pl.position
             ORDER BY currently_injured DESC"
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}