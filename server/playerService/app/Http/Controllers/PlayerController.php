<?php

namespace App\Http\Controllers;

use App\Models\Player;
use App\Models\PlayerWithStats;
use App\Models\PlayerStats;
use App\Models\GoalkeeperStats;
use App\Services\SquadGeneratorService;
use App\Http\Middleware\CorsMiddleware;
use App\Http\Middleware\ErrorHandler;
use Exception;

class PlayerController {
    private $playerModel;
    private $playerWithStatsModel;

    public function __construct() {
        $this->playerModel = new Player();
        $this->playerWithStatsModel = new PlayerWithStats();
        CorsMiddleware::handle();
    }

    public function getAll() {
        try {
            // Check if id parameter is provided via query string (alternative way)
            if (isset($_GET['id']) && !empty($_GET['id'])) {
                return $this->getById($_GET['id']);
            }
            
            $players = $this->playerModel->getAll();
            
            http_response_code(200);
            echo json_encode([
                "success" => true,
                "count" => count($players),
                "data" => $players
            ]);
        } catch (Exception $e) {
            ErrorHandler::handle($e);
        }
    }

    public function getById($id) {
        try {
            if (empty($id)) {
                throw new Exception("Player ID is required", 400);
            }

            $player = $this->playerModel->getById($id);
            
            if (!$player) {
                throw new Exception("Player not found", 404);
            }

            http_response_code(200);
            echo json_encode([
                "success" => true,
                "data" => $player
            ]);
        } catch (Exception $e) {
            ErrorHandler::handle($e);
        }
    }

    /**
     * Get all players with their statistics
     */
    public function getAllWithStats() {
        try {
            $players = $this->playerWithStatsModel->getAll();
            
            http_response_code(200);
            echo json_encode([
                "success" => true,
                "count" => count($players),
                "data" => $players
            ]);
        } catch (Exception $e) {
            ErrorHandler::handle($e);
        }
    }

    /**
     * Get player by ID with statistics
     */
    public function getByIdWithStats($id) {
        try {
            if (empty($id)) {
                throw new Exception("Player ID is required", 400);
            }

            $player = $this->playerWithStatsModel->getById($id);
            
            if (!$player) {
                throw new Exception("Player not found", 404);
            }

            http_response_code(200);
            echo json_encode([
                "success" => true,
                "data" => $player
            ]);
        } catch (Exception $e) {
            ErrorHandler::handle($e);
        }
    }

    /**
     * Update player statistics
     */
    public function updateStats($playerId) {
        try {
            if (empty($playerId)) {
                throw new Exception("Player ID is required", 400);
            }

            $data = json_decode(file_get_contents("php://input"), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception("Invalid JSON", 400);
            }

            // Get player to check position
            $player = $this->playerWithStatsModel->getById($playerId);
            if (!$player) {
                throw new Exception("Player not found", 404);
            }

            $isGoalkeeper = $player['player_info']['position'] === 'Goalkeeper';
            $playerDbId = $player['player_info']['player_id'];

            if ($isGoalkeeper && isset($data['goalkeeper_stats'])) {
                // Update goalkeeper stats
                $goalkeeperStatsModel = new GoalkeeperStats();
                $goalkeeperStatsModel->update($playerDbId, $data['goalkeeper_stats']);
            } elseif (isset($data['stats'])) {
                // Update regular player stats
                $playerStatsModel = new PlayerStats();
                $playerStatsModel->update($playerDbId, $data['stats']);
            } else {
                throw new Exception("Stats data is required", 400);
            }

            // Return updated player data
            $updatedPlayer = $this->playerWithStatsModel->getById($playerId);

            http_response_code(200);
            echo json_encode([
                "success" => true,
                "message" => "Statistics updated successfully",
                "data" => $updatedPlayer
            ]);
        } catch (Exception $e) {
            ErrorHandler::handle($e);
        }
    }

    /**
     * Generate optimal starting lineup
     */
    public function generateSquad() {
        try {
            $squadService = new SquadGeneratorService();
            $squad = $squadService->generateSquad();

            http_response_code(200);
            echo json_encode([
                "success" => true,
                "data" => $squad
            ]);
        } catch (Exception $e) {
            ErrorHandler::handle($e);
        }
    }

}

