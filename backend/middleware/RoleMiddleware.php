<?php

class RoleMiddleware
{
    public static function check(
        string $userRole,
        array $allowedRoles
    ): void {

        if (
            !in_array(
                $userRole,
                $allowedRoles
            )
        ) {

            http_response_code(403);

            echo json_encode([
                "success" => false,
                "message" => "Access Denied"
            ]);

            exit;
        }
    }
}
