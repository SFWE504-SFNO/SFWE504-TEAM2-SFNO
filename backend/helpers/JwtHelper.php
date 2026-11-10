<?php

require_once __DIR__ .'/../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtHelper
{
    public static function generateToken(
        array $user
    ): string {

        $payload = [

            'user_id' =>
                $user['user_id'],

            'email' =>
                $user['email'],

            'role' =>
                $user['role_name'],

            'iat' => time(),

            'exp' =>
                time() +
                JWT_EXPIRATION
        ];

        return JWT::encode(
            $payload,
            JWT_SECRET,
            'HS256'
        );
    }

    public static function verifyToken(
        string $token
    ): array {

        try {

            $decoded =
                JWT::decode(
                    $token,
                    new Key(
                        JWT_SECRET,
                        'HS256'
                    )
                );

            return (array) $decoded;

        } catch(Exception $e) {

            http_response_code(401);

            echo json_encode([
                'success' => false,
                'message' => 'Invalid token'
            ]);

            exit;
        }
    }
}

