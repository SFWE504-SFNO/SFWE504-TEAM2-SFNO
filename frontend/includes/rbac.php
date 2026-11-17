<?php

require_once 'session.php';

function getUserRole(): ?string
{
    return $_SESSION['user']['role']
        ?? null;
}

function hasRole(
    string $role
): bool {

    return getUserRole() === $role;
}

function hasAnyRole(
    array $roles
): bool {

    return in_array(
        getUserRole(),
        $roles,
        true
    );
}

function requireRole(
    string $role
): void {

    if (!hasRole($role)) {

        http_response_code(403);

        die(
            'Access Denied'
        );
    }
}

function requireAnyRole(
    array $roles
): void {

    if (!hasAnyRole($roles)) {

        http_response_code(403);

        die(
            'Access Denied'
        );
    }
}
