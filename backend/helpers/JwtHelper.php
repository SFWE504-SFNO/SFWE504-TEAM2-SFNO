<?php

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtHelper
{
    /**
     * $user must include user_id, email and role_name
     * (User::findByEmail() returns all three).
     */
    public static function generateToken(
        array $user
    ): string {

        $payload = [

            'user_id' =>
                (int) $user['user_id'],

            'username' =>
                $user['username'],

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

    /**
     * Returns the decoded payload, or stops with 401 when the token is
     * missing a part, has a bad signature, or has expired.
     */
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

        } catch (Throwable $e) {

            Response::error(
                'Invalid or expired token',
                401
            );
        }
    }
}
