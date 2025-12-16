<?php

namespace App\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\SignatureInvalidException;
use Exception;

class TokenService {
    private $secret;
    private $expiration;

    public function __construct() {
        require_once __DIR__ . '/../../config/env.php';
        \Env::load();
        
        $this->secret = \Env::get('JWT_SECRET', 'your_secret_key');
        $this->expiration = (int)\Env::get('JWT_EXPIRATION', 3600);
    }

    public function generateToken($payload) {
        $payload['iat'] = time();
        $payload['exp'] = time() + $this->expiration;
        
        return JWT::encode($payload, $this->secret, 'HS256');
    }

    public function verifyToken($token) {
        try {
            $decoded = JWT::decode($token, new Key($this->secret, 'HS256'));
            return (array)$decoded;
        } catch (ExpiredException $e) {
            throw new Exception("Token has expired", 401);
        } catch (SignatureInvalidException $e) {
            throw new Exception("Invalid token signature", 401);
        } catch (Exception $e) {
            throw new Exception("Invalid token: " . $e->getMessage(), 401);
        }
    }
}

