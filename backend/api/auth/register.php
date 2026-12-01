<?php

/**
 * Author: Simon Gawar
 * Date: 2026-11-03
 *
 * POST /api/auth/register.php
 * Body: {"username": "jdoe", "email": "jdoe@sfno.com", "password": "Secret123", "role_id": 2}
 *
 * Anyone may self-register, but always as AG_RESEARCHER (read-only role).
 * Only an AG_NETWORK_OPERATOR (Bearer token) may choose another role_id.
 */

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('POST');

RateLimitMiddleware::check(30, 'login');

$data = Request::json();

Request::requireFields($data, ['username', 'email', 'password']);

$username = trim((string) $data['username']);
$email = trim((string) $data['email']);
$password = (string) $data['password'];

if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
    Response::error('username must be 3-50 letters, digits, dots, dashes or underscores', 400);
}

if (!Validator::email($email) || strlen($email) > 100) {
    Response::error('email is not a valid email address', 400);
}

if (strlen($password) < 8) {
    Response::error('password must be at least 8 characters', 400);
}

$conn = (new Database())->connect();
$roles = new Role($conn);

/* Role: researcher by default; a different role needs an operator token */
$caller = AuthMiddleware::hasToken() ? AuthMiddleware::verify() : null;

$roleId = (int) $roles->findByName(ROLE_AG_RESEARCHER)['role_id'];

if (isset($data['role_id']) && (int) $data['role_id'] !== $roleId) {

    if (!$caller || $caller['role'] !== ROLE_AG_NETWORK_OPERATOR) {
        Response::error('Only an AG_NETWORK_OPERATOR can register users with this role', 403);
    }

    $roleId = Request::id($data, 'role_id');

    if (!$roles->exists($roleId)) {
        Response::error('role_id does not exist', 400);
    }
}

$user = new User($conn);

if ($user->findByEmail($email)) {
    Response::error('Email already exists', 409);
}

if ($user->findByUsername($username)) {
    Response::error('Username already exists', 409);
}

$id = $user->create([
    'username' => $username,
    'email' => $email,
    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    'role_id' => $roleId
]);

AuditHelper::log($caller['user_id'] ?? $id, 'REGISTER', 'USER', $id, "Registered {$username} with role_id {$roleId}");

Response::success(
    'User Registered Successfully',
    $user->findPublic($id),
    201
);
