<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use App\Http\Middleware\CorsMiddleware;
use App\Http\Middleware\ErrorHandler;
use Exception;

class AuthController {
    private $authService;

    public function __construct() {
        $this->authService = new AuthService();
        CorsMiddleware::handle();
    }

    public function login() {
        try {
            $data = json_decode(file_get_contents("php://input"), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception("Invalid JSON", 400);
            }

            $email = $data["email"] ?? null;
            $password = $data["password"] ?? null;

            $result = $this->authService->login($email, $password);
            
            http_response_code(200);
            echo json_encode($result);
        } catch (Exception $e) {
            ErrorHandler::handle($e);
        }
    }

    public function register() {
        try {
            $data = json_decode(file_get_contents("php://input"), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception("Invalid JSON", 400);
            }

            $email = $data["email"] ?? null;
            $password = $data["password"] ?? null;
            $role = $data["role_category"] ?? null;

            $result = $this->authService->register($email, $password, $role);
            
            http_response_code(200);
            echo json_encode($result);
        } catch (Exception $e) {
            ErrorHandler::handle($e);
        }
    }

    public function verify() {
        try {
            $jwt = null;
            
            // Try to get token from query parameter first (for easier testing)
            if (isset($_GET['token'])) {
                $jwt = $_GET['token'];
            } elseif (isset($_GET['Authorization']) || isset($_GET['authorization'])) {
                $authHeader = $_GET['Authorization'] ?? $_GET['authorization'];
                $jwt = preg_replace('/^Bearer\s+/i', '', $authHeader);
            } else {
                // Try to get from HTTP header
                $headers = getallheaders();
                if ($headers === false) {
                    // Fallback for servers where getallheaders() doesn't work
                    $headers = [];
                    foreach ($_SERVER as $key => $value) {
                        if (strpos($key, 'HTTP_') === 0) {
                            $header = str_replace('_', '-', substr($key, 5));
                            $header = str_replace(' ', '-', ucwords(str_replace('-', ' ', strtolower($header))));
                            $headers[$header] = $value;
                        }
                    }
                }
                
                if (isset($headers["Authorization"])) {
                    $jwt = str_replace("Bearer ", "", $headers["Authorization"]);
                } elseif (isset($headers["authorization"])) {
                    $jwt = str_replace("Bearer ", "", $headers["authorization"]);
                }
            }
            
            if (empty($jwt)) {
                throw new Exception("Token required. Provide token via: Authorization header, ?token=... or ?Authorization=Bearer ...", 401);
            }

            $decoded = $this->authService->verifyToken($jwt);
            
            http_response_code(200);
            echo json_encode([
                "valid" => true,
                "data" => $decoded
            ]);
        } catch (Exception $e) {
            ErrorHandler::handle($e);
        }
    }
}

