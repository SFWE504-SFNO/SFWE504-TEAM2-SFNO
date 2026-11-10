<?php

require_once __DIR__ .
'/../helpers/JwtHelper.php';

class AuthMiddleware
{
    public static function verify(): array
    {
        $headers = getallheaders();

        if (
            !isset(
                $headers['Authorization']
            )
        ) {

            http_response_code(401);

            echo json_encode([
                "success" => false,
                "message" => "Missing token"
            ]);

            exit;
        }

        $token = str_replace(
            'Bearer ',
            '',
            $headers['Authorization']
        );

        return JwtHelper::verifyToken(
            $token
        );
    }
}
