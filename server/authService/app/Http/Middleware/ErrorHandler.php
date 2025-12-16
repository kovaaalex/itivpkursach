<?php

namespace App\Http\Middleware;

class ErrorHandler {
    public static function handle($exception) {
        // Ensure CORS headers are set even on errors
        header("Access-Control-Allow-Origin: *");
        header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
        header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
        header("Content-Type: application/json; charset=UTF-8");
        
        http_response_code($exception->getCode() >= 400 && $exception->getCode() < 600 
            ? $exception->getCode() 
            : 500);
        
        echo json_encode([
            "error" => $exception->getMessage(),
            "code" => $exception->getCode() ?: 500
        ]);
    }
}

