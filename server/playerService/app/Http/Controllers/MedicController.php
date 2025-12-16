<?php

namespace App\Http\Controllers;

use Exception;

class MedicController {
    
    public function __construct() {
        // Устанавливаем заголовки CORS
        header("Access-Control-Allow-Origin: *");
        header("Content-Type: application/json; charset=UTF-8");
        header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
        header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
    }

    /**
     * Получить всех игроков с их статусом травм - РАБОТАЕТ!
     */
    public function getPlayersWithClearance() {
        try {
            $db = $this->getConnection();
            
            $stmt = $db->prepare("
                SELECT 
                    p.person_id,
                    p.first_name,
                    p.last_name,
                    pl.player_id,
                    pl.position,
                    pl.jersey_number,
                    pl.is_injured,
                    CASE 
                        WHEN pl.is_injured = 1 THEN 'Запрещено'
                        ELSE 'Разрешено'
                    END as clearance_status
                FROM persons p
                JOIN players pl ON p.person_id = pl.player_id
                WHERE p.role_category = 'player'
                ORDER BY pl.jersey_number
            ");
            
            $stmt->execute();
            $players = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            
            echo json_encode([
                "success" => true,
                "count" => count($players),
                "data" => $players
            ]);
            
        } catch (Exception $e) {
            $this->sendError($e->getMessage());
        }
    }

    /**
     * Обновить статус травмы игрока - НОВЫЙ МЕТОД
     */
    public function updateClearance($playerId) {
        try {
            // Получаем данные из PUT запроса
            $input = file_get_contents("php://input");
            $data = json_decode($input, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception("Invalid JSON: " . json_last_error_msg(), 400);
            }
            
            if (!isset($data['is_injured'])) {
                throw new Exception("Missing required field: is_injured", 400);
            }
            
            $isInjured = (bool)$data['is_injured'];
            $notes = $data['notes'] ?? '';
            
            $db = $this->getConnection();
            
            // Простой UPDATE запрос для изменения is_injured
            $stmt = $db->prepare("
                UPDATE players 
                SET is_injured = ?, updated_at = CURRENT_TIMESTAMP
                WHERE player_id = ?
            ");
            
            $success = $stmt->execute([$isInjured ? 1 : 0, $playerId]);
            
            if ($success) {
                // Получаем обновленные данные
                $stmt = $db->prepare("
                    SELECT 
                        p.person_id,
                        p.first_name,
                        p.last_name,
                        pl.player_id,
                        pl.position,
                        pl.jersey_number,
                        pl.is_injured,
                        CASE 
                            WHEN pl.is_injured = 1 THEN 'Запрещено'
                            ELSE 'Разрешено'
                        END as clearance_status
                    FROM persons p
                    JOIN players pl ON p.person_id = pl.player_id
                    WHERE pl.player_id = ?
                ");
                
                $stmt->execute([$playerId]);
                $player = $stmt->fetch(\PDO::FETCH_ASSOC);
                
                echo json_encode([
                    "success" => true,
                    "message" => $isInjured ? 
                        "Игрок отмечен как травмированный" : 
                        "Игрок отмечен как здоровый",
                    "data" => $player
                ]);
            } else {
                throw new Exception("Failed to update player status", 500);
            }
            
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), $e->getCode() ?: 500);
        }
    }

    /**
     * Получить статус конкретного игрока
     */
    public function getPlayerStatus($playerId) {
        try {
            $db = $this->getConnection();
            
            $stmt = $db->prepare("
                SELECT 
                    p.person_id,
                    p.first_name,
                    p.last_name,
                    pl.player_id,
                    pl.position,
                    pl.jersey_number,
                    pl.is_injured,
                    CASE 
                        WHEN pl.is_injured = 1 THEN 'Запрещено'
                        ELSE 'Разрешено'
                    END as clearance_status
                FROM persons p
                JOIN players pl ON p.person_id = pl.player_id
                WHERE pl.player_id = ?
            ");
            
            $stmt->execute([$playerId]);
            $player = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            if ($player) {
                echo json_encode([
                    "success" => true,
                    "data" => $player
                ]);
            } else {
                throw new Exception("Player not found", 404);
            }
            
        } catch (Exception $e) {
            $this->sendError($e->getMessage(), $e->getCode() ?: 500);
        }
    }

    /**
     * Получить подключение к базе данных
     */
    private function getConnection() {
        try {
            $host = 'localhost';
            $dbname = 'fcb'; // ваша база данных
            $username = 'root';
            $password = 'root'; // пароль (обычно пустой)
            
            return new \PDO(
                "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
                $username,
                $password,
                [
                    \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                    \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC
                ]
            );
        } catch (\PDOException $e) {
            throw new Exception("Database connection failed: " . $e->getMessage(), 500);
        }
    }

    /**
     * Отправить ошибку в формате JSON
     */
    private function sendError($message, $code = 500) {
        http_response_code($code);
        echo json_encode([
            "success" => false,
            "error" => $message
        ]);
        exit();
    }
}