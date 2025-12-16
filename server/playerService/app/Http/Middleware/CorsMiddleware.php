<?php

namespace App\Http\Middleware;

class CorsMiddleware {
    public static function handle() {
        header("Access-Control-Allow-Origin: *");
        header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
        header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
        header("Access-Control-Max-Age: 3600");
        header("Content-Type: application/json; charset=UTF-8");
    }
}

