<?php

# Author: Simon Gawar
# updated Date: 2026-11-28

require_once dirname(__DIR__, 2)
. '/autoload.php';

Request::allow('POST');

RateLimitMiddleware::check(
    30,
    'login'
);

$data = Request::json();

if (
    Validator::missing(
        $data,
        [
            'email',
            'password'
        ]
    )
) {

    Response::error(
        'Email and password are required',
        400
    );

    exit;
}

$conn =
    (new Database())
    ->connect();

$userModel =
    new User($conn);

$user =
    $userModel->findByEmail(
        trim(
            (string) $data['email']
        )
    );

if (
    !$user ||
    !password_verify(
        (string) $data['password'],
        $user['password_hash']
    )
) {

    AuditHelper::log(
        $user['user_id'] ?? null,
        'LOGIN_FAILED',
        'USER',
        isset($user['user_id'])
            ? (int) $user['user_id']
            : null,
        'Failed login for ' .
        trim(
            (string) $data['email']
        )
    );

    Response::error(
        'Invalid credentials',
        401
    );

    exit;
}

if (
    (int) $user['is_active']
    !== 1
) {

    Response::error(
        'This account is deactivated. Please contact an administrator.',
        403
    );

    exit;
}

$token =
    JwtHelper::generateToken(
        $user
    );

ApiLogger::setUser(
    (int) $user['user_id']
);

AuditHelper::log(
    (int) $user['user_id'],
    'LOGIN',
    'USER',
    (int) $user['user_id'],
    'Signed in successfully'
);

Response::success(
    'Login successful',
    [
        'token' => $token,

        'expires_in' =>
            JWT_EXPIRATION,

        'user' => [

            'user_id' =>
                (int) $user['user_id'],

            'username' =>
                $user['username'],

            'email' =>
                $user['email'],

            'role_id' =>
                (int) $user['role_id'],

            'role' =>
                $user['role_name']
        ]
    ]
);
