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
$matchedRoute = null;
$routeParams = [];

// First, try exact match
if (isset($routes[$routeKey])) {
    $matchedRoute = $routes[$routeKey];
} else {
    // Try to match with parameters (e.g., /players/3)
    foreach ($routes as $pattern => $handler) {
        // Extract method and route path from pattern
        if (preg_match('/^(\w+)\s+(.+)$/', $pattern, $patternParts)) {
            $patternMethod = $patternParts[1];
            $patternPath = $patternParts[2];
            
            // Check if method matches
            if ($patternMethod !== $requestMethod) {
                continue;
            }
            
            // Convert pattern path to regex
            $patternRegex = preg_quote($patternPath, '/');
            $patternRegex = preg_replace('/\\\{(\w+)\\\}/', '([^\/]+)', $patternRegex);
            $patternRegex = '/^' . $patternRegex . '$/';
            
            if (preg_match($patternRegex, $path, $pathMatches)) {
                $matchedRoute = $handler;
                // Extract parameter names from pattern
                preg_match_all('/\{(\w+)\}/', $patternPath, $paramNames);
                // Extract values from matches (skip first match which is full string)
                if (!empty($paramNames[1])) {
                    for ($i = 0; $i < count($paramNames[1]); $i++) {
                        $routeParams[$paramNames[1][$i]] = $pathMatches[$i + 1] ?? null;
                    }
                }
                break;
            }
        }
    }
}

if ($matchedRoute) {
    list($controllerClass, $method) = $matchedRoute;
    $controller = new $controllerClass();
    
    // Pass route parameters to method
    if (!empty($routeParams)) {
        // For methods that need id parameter
        if (isset($routeParams['id'])) {
            $controller->$method($routeParams['id']);
        } else {
            $controller->$method();
        }
    } else {
        $controller->$method();
    }
} else {
    http_response_code(404);
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode(["error" => "Route not found", "path" => $path, "method" => $requestMethod]);
}

