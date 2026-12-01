<?php

class RoleMiddleware
{
    public static function check(
        ?string $userRole,
        array $allowedRoles
    ): void {

        if (
            $userRole === null ||
            !in_array(
                $userRole,
                $allowedRoles,
                true
            )
        ) {

            Response::error('Access Denied', 403);
        }
    }
}
