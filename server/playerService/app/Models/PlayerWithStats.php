<?php

namespace App\Models;

use App\Config\Database;
use PDO;

class PlayerWithStats {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /**
     * Get all players with their statistics
     */
    public function getAll() {
        $stmt = $this->pdo->prepare(
            "SELECT 
                p.person_id,
                p.first_name,
                p.last_name,
                p.date_of_birth,
                p.nationality,
                p.role_category,
                p.contract_start_date,
                p.contract_end_date,
                p.image_url,
                p.salary,
                p.email,
                p.picture,
                pl.player_id,
                pl.position,
                pl.jersey_number,
                pl.detailed_positions,
                pl.height,
                pl.weight,
                pl.market_value_eur,
                pl.is_injured,
                pl.goals_scored,
                pl.assists,
                pl.goals_conceded,
                pl.clean_sheets,
                pl.count_matches,
                ps.id as stats_id,
                ps.pace,
                ps.crossing,
                ps.shooting,
                ps.finishing,
                ps.shot_accuracy,
                ps.passing,
                ps.creativity,
                ps.teamwork,
                ps.dribbling,
                ps.strength,
                ps.tackling,
                ps.interceptions,
                ps.blocked_shots,
                ps.forward_heading,
                ps.stamina,
                gs.id as goalkeeper_stats_id,
                gs.diving,
                gs.handling,
                gs.kicking,
                gs.reflexes,
                gs.positioning
             FROM persons p
             INNER JOIN players pl ON p.person_id = pl.person_id
             LEFT JOIN player_stats ps ON pl.player_id = ps.player_id
             LEFT JOIN goalkeeper_stats gs ON pl.player_id = gs.player_id
             WHERE p.role_category = 'player'
             ORDER BY pl.jersey_number, p.person_id"
        );
        $stmt->execute();
        $results = $stmt->fetchAll();
        
        // Format each result
        $formatted = [];
        foreach ($results as $row) {
            $formatted[] = $this->formatPlayerWithStats($row);
        }
        
        return $formatted;
    }

    /**
     * Get player by ID with statistics
     */
    public function getById($playerId) {
        $stmt = $this->pdo->prepare(
            "SELECT 
                p.person_id,
                p.first_name,
                p.last_name,
                p.date_of_birth,
                p.nationality,
                p.role_category,
                p.contract_start_date,
                p.contract_end_date,
                p.image_url,
                p.salary,
                p.email,
                p.picture,
                pl.player_id,
                pl.position,
                pl.jersey_number,
                pl.detailed_positions,
                pl.height,
                pl.weight,
                pl.market_value_eur,
                pl.is_injured,
                pl.goals_scored,
                pl.assists,
                pl.goals_conceded,
                pl.clean_sheets,
                pl.count_matches,
                ps.id as stats_id,
                ps.pace,
                ps.crossing,
                ps.shooting,
                ps.finishing,
                ps.shot_accuracy,
                ps.passing,
                ps.creativity,
                ps.teamwork,
                ps.dribbling,
                ps.strength,
                ps.tackling,
                ps.interceptions,
                ps.blocked_shots,
                ps.forward_heading,
                ps.stamina,
                gs.id as goalkeeper_stats_id,
                gs.diving,
                gs.handling,
                gs.kicking,
                gs.reflexes,
                gs.positioning
             FROM persons p
             INNER JOIN players pl ON p.person_id = pl.person_id
             LEFT JOIN player_stats ps ON pl.player_id = ps.player_id
             LEFT JOIN goalkeeper_stats gs ON pl.player_id = gs.player_id
             WHERE pl.player_id = ? AND p.role_category = 'player'"
        );
        $stmt->execute([$playerId]);
        $result = $stmt->fetch();
        
        if ($result) {
            return $this->formatPlayerWithStats($result);
        }
        
        return null;
    }

    /**
     * Format player data with stats into nested structure
     */
    private function formatPlayerWithStats($row) {
        $playerData = [
            'person_id' => $row['person_id'],
            'first_name' => $row['first_name'],
            'last_name' => $row['last_name'],
            'date_of_birth' => $row['date_of_birth'],
            'nationality' => $row['nationality'],
            'role_category' => $row['role_category'],
            'contract_start_date' => $row['contract_start_date'],
            'contract_end_date' => $row['contract_end_date'],
            'image_url' => $row['image_url'],
            'salary' => $row['salary'],
            'email' => $row['email'],
            'picture' => $row['picture'],
            'player_info' => [
                'player_id' => $row['player_id'],
                'position' => $row['position'],
                'jersey_number' => $row['jersey_number'],
                'detailed_positions' => $row['detailed_positions'],
                'height' => $row['height'] ? (int)$row['height'] : null,
                'weight' => $row['weight'] ? (int)$row['weight'] : null,
                'market_value_eur' => $row['market_value_eur'],
                'is_injured' => (bool)$row['is_injured'],
                'goals_scored' => (int)$row['goals_scored'],
                'assists' => (int)$row['assists'],
                'goals_conceded' => (int)$row['goals_conceded'],
                'clean_sheets' => (int)$row['clean_sheets'],
                'count_matches' => (int)$row['count_matches']
            ]
        ];

        // Если вратарь и есть статистика вратаря
        if ($row['position'] === 'Goalkeeper' && $row['goalkeeper_stats_id']) {
            $playerData['goalkeeper_stats'] = [
                'id' => $row['goalkeeper_stats_id'],
                'player_id' => $row['player_id'],
                'diving' => (int)$row['diving'],
                'handling' => (int)$row['handling'],
                'kicking' => (int)$row['kicking'],
                'reflexes' => (int)$row['reflexes'],
                'positioning' => (int)$row['positioning']
            ];
        }
        // Если полевой игрок и есть статистика
        elseif ($row['stats_id']) {
            $playerData['stats'] = [
                'id' => $row['stats_id'],
                'player_id' => $row['player_id'],
                'pace' => (int)$row['pace'],
                'crossing' => (int)$row['crossing'],
                'shooting' => (int)$row['shooting'],
                'finishing' => (int)$row['finishing'],
                'shot_accuracy' => (int)$row['shot_accuracy'],
                'passing' => (int)$row['passing'],
                'creativity' => (int)$row['creativity'],
                'teamwork' => (int)$row['teamwork'],
                'dribbling' => (int)$row['dribbling'],
                'strength' => (int)$row['strength'],
                'tackling' => (int)$row['tackling'],
                'interceptions' => (int)$row['interceptions'],
                'blocked_shots' => (int)$row['blocked_shots'],
                'forward_heading' => (int)$row['forward_heading'],
                'stamina' => (int)$row['stamina']
            ];
        }

        return $playerData;
    }
}