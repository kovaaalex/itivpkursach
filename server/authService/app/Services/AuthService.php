<?php

namespace App\Services;

use App\Models\User;
use App\Services\TokenService;

class AuthService {
    private $userModel;
    private $tokenService;

    public function __construct() {
        $this->userModel = new User();
        $this->tokenService = new TokenService();
    }

    public function login($email, $password) {
        if (empty($email) || empty($password)) {
            throw new \Exception("Email and password are required", 400);
        }

        $user = $this->userModel->findByEmail($email);
        
        if (!$user) {
            throw new \Exception("Invalid credentials", 401);
        }

        // Проверяем, что у пользователя есть пароль
        if (empty($user["password"])) {
            throw new \Exception("Password not set. Please register first to set your password.", 401);
        }

        if (!password_verify($password, $user["password"])) {
            throw new \Exception("Invalid credentials", 401);
        }

        $token = $this->tokenService->generateToken([
            "person_id" => $user["person_id"],
            "email" => $user["email"],
            "role" => $user["role_category"] ?? "player"
        ]);

        return [
            "token" => $token,
            "user" => [
                "person_id" => $user["person_id"],
                "email" => $user["email"],
                "role" => $user["role_category"] ?? "player"
            ]
        ];
    }

    public function register($email, $password, $role = null) {
        if (empty($email) || empty($password)) {
            throw new \Exception("Email and password are required", 400);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \Exception("Invalid email format", 400);
        }

        if (strlen($password) < 6) {
            throw new \Exception("Password must be at least 6 characters", 400);
        }

        $existingUser = $this->userModel->findByEmail($email);
        
        if ($existingUser) {
            // Проверяем, есть ли уже пароль у пользователя
            if (!empty($existingUser["password"])) {
                throw new \Exception("User already has a password. Please use login instead.", 400);
            }
            
            // У пользователя нет пароля - создаем его
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            $this->userModel->updatePassword($email, $hashedPassword);
            return ["status" => "created", "message" => "Password created successfully"];
        }

        // Пользователя нет - создаем нового (если нужна такая функциональность)
        // Но по логике, регистрация только для существующих пользователей без пароля
        throw new \Exception("User not found. Registration is only for existing users without password.", 404);
    }

    public function verifyToken($token) {
        return $this->tokenService->verifyToken($token);
    }
}

