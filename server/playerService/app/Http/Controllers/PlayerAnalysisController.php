<?php

namespace App\Http\Controllers;

use App\Models\PlayerWithStats;
use App\Models\Injury;
use App\Http\Middleware\CorsMiddleware;
use App\Http\Middleware\ErrorHandler;
use Exception;
use PDOException;
class PlayerAnalysisController {
    private $playerWithStatsModel;
    private $injuryModel;

    public function __construct() {
        $this->playerWithStatsModel = new PlayerWithStats();
        $this->injuryModel = new Injury();
        CorsMiddleware::handle();
    }

    /**
     * Get player analysis with strengths, weaknesses, and injury history
     */
    public function getAnalysis($playerId) {
    try {
        if (empty($playerId) || !is_numeric($playerId)) {
            throw new Exception("Player ID is required and must be a number", 400);
        }

        $playerId = (int)$playerId;
        
        $player = null;
        
        try {
            $player = $this->playerWithStatsModel->getById($playerId);
        } catch (PDOException $e) {
            // ВЫВОДИМ ПОЛНУЮ ОШИБКУ В КОНСОЛЬ
            error_log("================ SQL ERROR ================");
            error_log("Time: " . date('Y-m-d H:i:s'));
            error_log("Player ID: " . $playerId);
            error_log("Error Message: " . $e->getMessage());
            error_log("Error Code: " . $e->getCode());
            error_log("File: " . $e->getFile());
            error_log("Line: " . $e->getLine());
            error_log("Trace: " . $e->getTraceAsString());
            error_log("==========================================");
            
            // И в ответ для отладки
            header('Content-Type: application/json');
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "debug" => [
                    "sql_error" => $e->getMessage(),
                    "sql_code" => $e->getCode(),
                    "player_id" => $playerId,
                    "file" => $e->getFile(),
                    "line" => $e->getLine()
                ],
                "error" => "Database error. Check console for details."
            ], JSON_PRETTY_PRINT);
            exit;
        }
        
        if (!$player) {
            throw new Exception("Player not found", 404);
        }

        $playerDbId = $player['player_info']['player_id'] ?? $playerId;
        
        // Get injury history
        $injuries = [];
        try {
            $injuries = $this->injuryModel->getByPlayerId($playerDbId);
        } catch (Exception $e) {
            error_log("Injury fetch error: " . $e->getMessage());
            $injuries = [];
        }
        
        // Analyze strengths and weaknesses
        $analysis = $this->analyzePlayerStats($player);
        
        header('Content-Type: application/json');
        http_response_code(200);
        echo json_encode([
            "success" => true,
            "data" => [
                "player_info" => $player,
                "analysis" => $analysis,
                "injuries" => $injuries
            ]
        ], JSON_PRETTY_PRINT);
        
    } catch (Exception $e) {
        ErrorHandler::handle($e);
    }
}

    /**
     * Analyze player statistics to find strengths and weaknesses
     */
    private function analyzePlayerStats($player) {
        $isGoalkeeper = $player['player_info']['position'] === 'Goalkeeper';
        
        if ($isGoalkeeper && isset($player['goalkeeper_stats'])) {
            return $this->analyzeGoalkeeperStats($player['goalkeeper_stats']);
        } elseif (isset($player['stats'])) {
            return $this->analyzeFieldPlayerStats($player['stats'], $player['player_info']['position']);
        }
        
        return [
            "strengths" => [],
            "weaknesses" => [],
            "overall_rating" => 0
        ];
    }

    /**
     * Analyze goalkeeper statistics
     */
    private function analyzeGoalkeeperStats($stats) {
        $statNames = [
            'diving' => 'Ныряние',
            'handling' => 'Игра руками',
            'kicking' => 'Удары ногой',
            'reflexes' => 'Рефлексы',
            'positioning' => 'Позиционирование'
        ];
        
        $strengths = [];
        $weaknesses = [];
        $total = 0;
        $count = 0;
        
        foreach ($statNames as $key => $name) {
            $value = $stats[$key] ?? 0;
            $total += $value;
            $count++;
            
            if ($value >= 80) {
                $strengths[] = [
                    "stat" => $name,
                    "value" => $value,
                    "category" => "excellent"
                ];
            } elseif ($value < 50) {
                $weaknesses[] = [
                    "stat" => $name,
                    "value" => $value,
                    "category" => "needs_improvement"
                ];
            }
        }
        
        $overallRating = $count > 0 ? round($total / $count) : 0;
        
        return [
            "strengths" => $strengths,
            "weaknesses" => $weaknesses,
            "overall_rating" => $overallRating,
            "stats_breakdown" => array_map(function($key, $name) use ($stats) {
                return [
                    "name" => $name,
                    "value" => $stats[$key] ?? 0
                ];
            }, array_keys($statNames), $statNames)
        ];
    }

    /**
     * Analyze field player statistics
     */
    private function analyzeFieldPlayerStats($stats, $position) {
        $statNames = [
            'pace' => 'Скорость',
            'crossing' => 'Навесы',
            'shooting' => 'Удар',
            'finishing' => 'Завершение',
            'shot_accuracy' => 'Точность ударов',
            'passing' => 'Передачи',
            'creativity' => 'Креативность',
            'teamwork' => 'Командная игра',
            'dribbling' => 'Дриблинг',
            'strength' => 'Сила',
            'tackling' => 'Отбор',
            'interceptions' => 'Перехваты',
            'blocked_shots' => 'Блокировка ударов',
            'forward_heading' => 'Игра головой в атаке',
            'stamina' => 'Выносливость'
        ];
        
        // Position-specific important stats
        $positionPriorities = [
            'Defender' => ['tackling', 'interceptions', 'blocked_shots', 'strength', 'forward_heading'],
            'Midfielder' => ['passing', 'creativity', 'teamwork', 'stamina', 'dribbling'],
            'Forward' => ['shooting', 'finishing', 'shot_accuracy', 'pace', 'dribbling']
        ];
        
        $importantStats = $positionPriorities[$position] ?? [];
        
        $strengths = [];
        $weaknesses = [];
        $total = 0;
        $count = 0;
        
        foreach ($statNames as $key => $name) {
            $value = $stats[$key] ?? 0;
            $total += $value;
            $count++;
            
            $isImportant = in_array($key, $importantStats);
            
            if ($value >= 80) {
                $strengths[] = [
                    "stat" => $name,
                    "value" => $value,
                    "category" => $isImportant ? "excellent" : "good",
                    "is_important" => $isImportant
                ];
            } elseif ($value < 50) {
                $weaknesses[] = [
                    "stat" => $name,
                    "value" => $value,
                    "category" => $isImportant ? "critical" : "needs_improvement",
                    "is_important" => $isImportant
                ];
            }
        }
        
        // Sort strengths and weaknesses by importance
        usort($strengths, function($a, $b) {
            if ($a['is_important'] === $b['is_important']) {
                return $b['value'] - $a['value'];
            }
            return $b['is_important'] - $a['is_important'];
        });
        
        usort($weaknesses, function($a, $b) {
            if ($a['is_important'] === $b['is_important']) {
                return $a['value'] - $b['value'];
            }
            return $b['is_important'] - $a['is_important'];
        });
        
        $overallRating = $count > 0 ? round($total / $count) : 0;
        
        return [
            "strengths" => $strengths,
            "weaknesses" => $weaknesses,
            "overall_rating" => $overallRating,
            "position" => $position,
            "stats_breakdown" => array_map(function($key, $name) use ($stats, $importantStats) {
                return [
                    "name" => $name,
                    "value" => $stats[$key] ?? 0,
                    "is_important" => in_array($key, $importantStats)
                ];
            }, array_keys($statNames), $statNames)
        ];
    }
}
