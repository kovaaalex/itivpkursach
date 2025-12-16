<?php

class Env {
    private static $vars = null;

    public static function load($path = null) {
        if (self::$vars !== null) {
            return;
        }

        if ($path === null) {
            $path = __DIR__ . '/../.env';
        }

        self::$vars = [];

        if (!file_exists($path)) {
            throw new Exception(".env file not found at: " . $path);
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        foreach ($lines as $line) {
            $line = trim($line);
            
            // Skip empty lines and comments
            if (empty($line) || strpos($line, '#') === 0) {
                continue;
            }

            // Check if line contains '='
            if (strpos($line, '=') === false) {
                continue;
            }

            // Split key and value
            $parts = explode('=', $line, 2);
            
            if (count($parts) < 2) {
                continue;
            }

            $key = trim($parts[0]);
            $value = isset($parts[1]) ? trim($parts[1]) : '';
            
            // Skip if key is empty
            if (empty($key)) {
                continue;
            }
            
            // Remove quotes if present
            $value = trim($value, '"\'');
            
            self::$vars[$key] = $value;
        }
    }

    public static function get($key, $default = null) {
        if (self::$vars === null) {
            self::load();
        }

        return isset(self::$vars[$key]) ? self::$vars[$key] : $default;
    }
}

