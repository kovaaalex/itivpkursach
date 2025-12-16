<?php

namespace App\Models;

use App\Config\Database;
use PDO;

class Person {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /**
     * Get all persons except admin
     */
    public function getAll($excludeRole = 'admin') {
        $stmt = $this->pdo->prepare(
            "SELECT 
                person_id,
                first_name,
                last_name,
                date_of_birth,
                nationality,
                role_category,
                contract_start_date,
                contract_end_date,
                image_url,
                salary,
                email,
                picture
             FROM persons
             WHERE role_category != ? OR role_category IS NULL
             ORDER BY role_category, first_name, last_name"
        );
        $stmt->execute([$excludeRole]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get person by ID
     */
    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM persons WHERE person_id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Create new person
     */
    public function create($data) {
        $fields = ['first_name', 'last_name', 'date_of_birth', 'nationality', 'role_category', 
                   'contract_start_date', 'contract_end_date', 'email', 'salary', 'image_url', 'picture'];
        $fieldList = [];
        $valueList = [];
        $values = [];
        
        foreach ($fields as $field) {
            if (isset($data[$field])) {
                $fieldList[] = $field;
                $valueList[] = '?';
                $values[] = $data[$field];
            }
        }
        
        if (empty($fieldList)) {
            return false;
        }
        
        $stmt = $this->pdo->prepare(
            "INSERT INTO persons (" . implode(', ', $fieldList) . ") 
             VALUES (" . implode(', ', $valueList) . ")"
        );
        
        if ($stmt->execute($values)) {
            return $this->pdo->lastInsertId();
        }
        return false;
    }

    /**
     * Update person
     */
    public function update($id, $data) {
        $fields = ['first_name', 'last_name', 'date_of_birth', 'nationality', 'role_category', 
                   'contract_start_date', 'contract_end_date', 'email', 'salary', 'image_url', 'picture'];
        $updates = [];
        $values = [];
        
        foreach ($fields as $field) {
            if (isset($data[$field])) {
                $updates[] = "$field = ?";
                $values[] = $data[$field];
            }
        }
        
        if (empty($updates)) {
            return false;
        }
        
        $values[] = $id;
        $stmt = $this->pdo->prepare(
            "UPDATE persons SET " . implode(', ', $updates) . " WHERE person_id = ?"
        );
        return $stmt->execute($values);
    }

    /**
     * Delete person
     */
    public function delete($id) {
        // First check if person is admin
        $person = $this->getById($id);
        if ($person && $person['role_category'] === 'admin') {
            throw new \Exception("Cannot delete admin user", 403);
        }
        
        $stmt = $this->pdo->prepare("DELETE FROM persons WHERE person_id = ?");
        return $stmt->execute([$id]);
    }
}
