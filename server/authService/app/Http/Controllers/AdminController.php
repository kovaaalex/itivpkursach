<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Http\Middleware\CorsMiddleware;
use App\Http\Middleware\ErrorHandler;
use Exception;

class AdminController {
    private $personModel;

    public function __construct() {
        $this->personModel = new Person();
        CorsMiddleware::handle();
    }

    /**
     * Get all persons (except admin)
     */
    public function getAll() {
        try {
            $persons = $this->personModel->getAll('admin');
            
            http_response_code(200);
            echo json_encode([
                "success" => true,
                "count" => count($persons),
                "data" => $persons
            ]);
        } catch (Exception $e) {
            ErrorHandler::handle($e);
        }
    }

    /**
     * Get person by ID
     */
    public function getById($id) {
        try {
            if (empty($id)) {
                throw new Exception("Person ID is required", 400);
            }

            $person = $this->personModel->getById($id);
            
            if (!$person) {
                throw new Exception("Person not found", 404);
            }

            if ($person['role_category'] === 'admin') {
                throw new Exception("Cannot access admin user", 403);
            }

            http_response_code(200);
            echo json_encode([
                "success" => true,
                "data" => $person
            ]);
        } catch (Exception $e) {
            ErrorHandler::handle($e);
        }
    }

    /**
     * Create new person
     */
    public function create() {
        try {
            $data = json_decode(file_get_contents("php://input"), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception("Invalid JSON", 400);
            }

            // Prevent creating admin
            if (isset($data['role_category']) && $data['role_category'] === 'admin') {
                throw new Exception("Cannot create admin user", 403);
            }

            $id = $this->personModel->create($data);

            if ($id) {
                $person = $this->personModel->getById($id);
                
                http_response_code(201);
                echo json_encode([
                    "success" => true,
                    "message" => "Person created successfully",
                    "data" => $person
                ]);
            } else {
                throw new Exception("Failed to create person", 500);
            }
        } catch (Exception $e) {
            ErrorHandler::handle($e);
        }
    }

    /**
     * Update person
     */
    public function update($id) {
        try {
            if (empty($id)) {
                throw new Exception("Person ID is required", 400);
            }

            $data = json_decode(file_get_contents("php://input"), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception("Invalid JSON", 400);
            }

            // Check if person exists and is not admin
            $person = $this->personModel->getById($id);
            if (!$person) {
                throw new Exception("Person not found", 404);
            }

            if ($person['role_category'] === 'admin') {
                throw new Exception("Cannot update admin user", 403);
            }

            // Prevent changing role to admin
            if (isset($data['role_category']) && $data['role_category'] === 'admin') {
                throw new Exception("Cannot change role to admin", 403);
            }

            $result = $this->personModel->update($id, $data);

            if ($result) {
                $updated = $this->personModel->getById($id);
                
                http_response_code(200);
                echo json_encode([
                    "success" => true,
                    "message" => "Person updated successfully",
                    "data" => $updated
                ]);
            } else {
                throw new Exception("Failed to update person", 500);
            }
        } catch (Exception $e) {
            ErrorHandler::handle($e);
        }
    }

    /**
     * Delete person
     */
    public function delete($id) {
        try {
            if (empty($id)) {
                throw new Exception("Person ID is required", 400);
            }

            $result = $this->personModel->delete($id);

            if ($result) {
                http_response_code(200);
                echo json_encode([
                    "success" => true,
                    "message" => "Person deleted successfully"
                ]);
            } else {
                throw new Exception("Failed to delete person", 500);
            }
        } catch (Exception $e) {
            ErrorHandler::handle($e);
        }
    }
}
