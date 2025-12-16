<?php

namespace App\Models;

use App\Config\Database;
use PDO;

class Player {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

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
                pl.count_matches
             FROM persons p
             INNER JOIN players pl ON p.person_id = pl.person_id
             WHERE p.role_category = 'player'
             ORDER BY pl.jersey_number, p.person_id"
        );
        $stmt->execute();
        $results = $stmt->fetchAll();
        
        // Format results
        $formatted = [];
        foreach ($results as $row) {
            $formatted[] = $this->formatPlayer($row);
        }
        
        return $formatted;
    }

    public function getById($id) {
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
                pl.count_matches
             FROM persons p
             INNER JOIN players pl ON p.person_id = pl.person_id
             WHERE p.person_id = ? AND p.role_category = 'player'"
        );
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        
        if ($result) {
            return $this->formatPlayer($result);
        }
        
        return null;
    }

    private function formatPlayer($row) {
        return [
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
    }
}

