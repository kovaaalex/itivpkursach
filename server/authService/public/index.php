<?php

// Load environment variables
require_once __DIR__ . '/../config/env.php';
\Env::load();

// Load Composer autoloader
require_once __DIR__ . '/../vendor/autoload.php';

// Set error reporting based on environment
if (\Env::get('APP_ENV') === 'production') {
    error_reporting(0);
    ini_set('display_errors', 0);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

date_default_timezone_set('UTC');

// CORS headers - must be set before any output
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Max-Age: 3600");

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Router
$requestUri = $_SERVER['REQUEST_URI'];
$requestMethod = $_SERVER['REQUEST_METHOD'];

// Parse path
$path = parse_url($requestUri, PHP_URL_PATH);
// Remove base path (adjust according to your setup)
$basePath = dirname($_SERVER['SCRIPT_NAME']);
if ($basePath !== '/' && strpos($path, $basePath) === 0) {
    $path = substr($path, strlen($basePath));
}
$path = rtrim($path, '/') ?: '/';

// Load routes
$routes = require __DIR__ . '/../routes/api.php';

$routeKey = "$requestMethod $path";

// First, try exact match
if (isset($routes[$routeKey])) {
    list($controllerClass, $method) = $routes[$routeKey];
    $controller = new $controllerClass();
    $controller->$method();
    exit();
}

// If no exact match, try to match dynamic routes with parameters
foreach ($routes as $routePattern => $handler) {
    list($routeMethod, $routePath) = explode(' ', $routePattern, 2);
    
    // Skip if HTTP method doesn't match
    if ($routeMethod !== $requestMethod) {
        continue;
    }
    
    // Convert route pattern to regex
    $regex = preg_replace('/\{[^}]+\}/', '([^/]+)', $routePath);
    $regex = '#^' . $regex . '$#';
    
    if (preg_match($regex, $path, $matches)) {
        list($controllerClass, $method) = $handler;
        
        // Remove the full match (first element)
        array_shift($matches);
        
        // Create controller instance
        $controller = new $controllerClass();
        
        // Extract parameters from route
        preg_match_all('/\{([^}]+)\}/', $routePath, $paramNames);
        $params = [];
        
        foreach ($paramNames[1] as $index => $paramName) {
            if (isset($matches[$index])) {
                $params[$paramName] = $matches[$index];
            }
        }
        
        // Pass parameters to controller method
        // You'll need to adjust your controllers to accept parameters
        // For example, in AdminController::update($id)
        call_user_func_array([$controller, $method], array_values($params));
        exit();
    }
}

// No route found
http_response_code(404);
header("Content-Type: application/json; charset=UTF-8");
echo json_encode(["error" => "Route not found", "path" => $path, "method" => $requestMethod]);