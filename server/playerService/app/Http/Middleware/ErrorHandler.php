<?php

namespace App\Http\Middleware;

use Exception;
use PDOException;

class ErrorHandler {
    public static function handle(Exception $exception) {
        // Определяем код HTTP-ответа
        $code = $exception->getCode();
        
        // Проверяем, является ли код валидным HTTP-кодом
        if (!is_numeric($code) || $code < 100 || $code >= 600) {
            // Если это SQL ошибка (например, '42S22'), используем 500
            if ($exception instanceof PDOException) {
                $httpCode = 500;
            } 
            // Если это "не найден"
            elseif (stripos($exception->getMessage(), 'not found') !== false) {
                $httpCode = 404;
            }
            // Если это "required" или валидация
            elseif (stripos($exception->getMessage(), 'required') !== false || 
                    stripos($exception->getMessage(), 'must be') !== false) {
                $httpCode = 400;
            }
            // Все остальные ошибки
            else {
                $httpCode = 500;
            }
        } else {
            $httpCode = (int)$code;
        }
        
        // Устанавливаем HTTP код
        http_response_code($httpCode);
        
        // Устанавливаем заголовки
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Headers: *');
        
        // Формируем ответ
        echo json_encode([
            "success" => false,
            "error" => [
                "message" => $exception->getMessage(),
                "code" => $httpCode,
                "type" => get_class($exception)
            ]
        ], JSON_PRETTY_PRINT);
        
        exit;
    }
}