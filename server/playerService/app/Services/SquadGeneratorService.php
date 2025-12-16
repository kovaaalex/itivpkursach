<?php

namespace App\Services;

use App\Models\PlayerWithStats;

class SquadGeneratorService {
    private $playerModel;

    public function __construct() {
        $this->playerModel = new PlayerWithStats();
    }

    /**
     * Generate optimal starting lineup based on ratings
     */
    public function generateSquad() {
        $allPlayers = $this->playerModel->getAll();
        
        // Filter players by position and calculate ratings
        $goalkeepers = [];
        $leftBacks = [];
        $rightBacks = [];
        $centerBacks = [];
        $defensiveMidfielders = [];
        $attackingMidfielders = [];
        $strikers = [];
        $leftWingers = [];
        $rightWingers = [];

        foreach ($allPlayers as $player) {
            if (!$player['player_info'] || $player['player_info']['is_injured']) {
                continue; // Skip injured players
            }

            $position = $player['player_info']['position'] ?? '';
            $detailedPositions = $player['player_info']['detailed_positions'] ?? '';
            
            $rating = $this->calculateRating($player);

            $playerData = [
                'player' => $player,
                'rating' => $rating
            ];

            // Categorize by position based on detailed_positions
            $detailedLower = strtolower($detailedPositions);
            
            if ($position === 'Goalkeeper') {
                $goalkeepers[] = $playerData;
            } elseif ($position === 'Defender') {
                // Check for specific positions
                if (stripos($detailedLower, 'left-back') !== false || 
                    stripos($detailedLower, 'left back') !== false ||
                    stripos($detailedLower, 'lb') !== false) {
                    $leftBacks[] = $playerData;
                } elseif (stripos($detailedLower, 'right-back') !== false || 
                          stripos($detailedLower, 'right back') !== false ||
                          stripos($detailedLower, 'rb') !== false) {
                    $rightBacks[] = $playerData;
                } elseif (stripos($detailedLower, 'center-back') !== false || 
                          stripos($detailedLower, 'centre-back') !== false ||
                          stripos($detailedLower, 'center back') !== false ||
                          stripos($detailedLower, 'cb') !== false ||
                          stripos($detailedLower, 'central defender') !== false) {
                    $centerBacks[] = $playerData;
                } else {
                    // Default to center back if unclear
                    $centerBacks[] = $playerData;
                }
            } elseif ($position === 'Midfielder') {
                if (stripos($detailedLower, 'defensive') !== false || 
                    stripos($detailedLower, 'dm') !== false ||
                    stripos($detailedLower, 'cdm') !== false ||
                    stripos($detailedLower, 'defensive midfielder') !== false) {
                    $defensiveMidfielders[] = $playerData;
                } elseif (stripos($detailedLower, 'attacking') !== false ||
                          stripos($detailedLower, 'cam') !== false ||
                          stripos($detailedLower, 'attacking midfielder') !== false) {
                    $attackingMidfielders[] = $playerData;
                } else {
                    // Default to defensive midfielder if unclear
                    $defensiveMidfielders[] = $playerData;
                }
            } elseif ($position === 'Forward') {
                if (stripos($detailedLower, 'striker') !== false || 
                    stripos($detailedLower, 'st') !== false ||
                    stripos($detailedLower, 'cf') !== false ||
                    stripos($detailedLower, 'centre forward') !== false ||
                    stripos($detailedLower, 'center forward') !== false) {
                    $strikers[] = $playerData;
                } elseif (stripos($detailedLower, 'left winger') !== false || 
                          stripos($detailedLower, 'left wing') !== false ||
                          stripos($detailedLower, 'lw') !== false ||
                          stripos($detailedLower, 'left forward') !== false) {
                    $leftWingers[] = $playerData;
                } elseif (stripos($detailedLower, 'right winger') !== false || 
                          stripos($detailedLower, 'right wing') !== false ||
                          stripos($detailedLower, 'rw') !== false ||
                          stripos($detailedLower, 'right forward') !== false) {
                    $rightWingers[] = $playerData;
                } else {
                    // Default to striker if unclear
                    $strikers[] = $playerData;
                }
            }
        }

        // Sort by rating (descending)
        usort($goalkeepers, fn($a, $b) => $b['rating'] <=> $a['rating']);
        usort($leftBacks, fn($a, $b) => $b['rating'] <=> $a['rating']);
        usort($rightBacks, fn($a, $b) => $b['rating'] <=> $a['rating']);
        usort($centerBacks, fn($a, $b) => $b['rating'] <=> $a['rating']);
        usort($defensiveMidfielders, fn($a, $b) => $b['rating'] <=> $a['rating']);
        usort($attackingMidfielders, fn($a, $b) => $b['rating'] <=> $a['rating']);
        usort($strikers, fn($a, $b) => $b['rating'] <=> $a['rating']);
        usort($leftWingers, fn($a, $b) => $b['rating'] <=> $a['rating']);
        usort($rightWingers, fn($a, $b) => $b['rating'] <=> $a['rating']);

        // Select best players for each position
        $squad = [
            'goalkeeper' => !empty($goalkeepers) ? $goalkeepers[0]['player'] : null,
            'left_back' => !empty($leftBacks) ? $leftBacks[0]['player'] : null,
            'right_back' => !empty($rightBacks) ? $rightBacks[0]['player'] : null,
            'center_backs' => array_slice(array_column($centerBacks, 'player'), 0, 2),
            'defensive_midfielders' => array_slice(array_column($defensiveMidfielders, 'player'), 0, 2),
            'attacking_midfielder' => !empty($attackingMidfielders) ? $attackingMidfielders[0]['player'] : null,
            'striker' => !empty($strikers) ? $strikers[0]['player'] : null,
            'left_winger' => !empty($leftWingers) ? $leftWingers[0]['player'] : null,
            'right_winger' => !empty($rightWingers) ? $rightWingers[0]['player'] : null,
        ];

        return $squad;
    }

    /**
     * Calculate overall rating for a player
     */
    private function calculateRating($player) {
        if ($player['player_info']['position'] === 'Goalkeeper' && $player['goalkeeper_stats']) {
            $stats = $player['goalkeeper_stats'];
            return (int)(($stats['diving'] + $stats['handling'] + $stats['kicking'] + 
                         $stats['reflexes'] + $stats['positioning']) / 5);
        } elseif ($player['stats']) {
            $stats = $player['stats'];
            return (int)(($stats['pace'] + $stats['shooting'] + $stats['finishing'] +
                         $stats['passing'] + $stats['dribbling'] + $stats['strength'] +
                         $stats['tackling'] + $stats['stamina']) / 8);
        }
        return 0;
    }
}

