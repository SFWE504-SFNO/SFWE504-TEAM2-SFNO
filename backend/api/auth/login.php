<?php
# Author:Simon Gawar
# Date: 2026-11-03


require_once dirname(__DIR__, 2) . '/autoload.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    Response::error(
        'POST request required',
        405
    );

    exit;
}

$db = new Database();
$conn = $db->connect();

$data = json_decode(
    file_get_contents("php://input"),
    true
);

if (
    !$data ||
    !isset($data['email']) ||
    !isset($data['password'])
) {

    Response::error(
        'Email and password are required',
        400
    );

    exit;
}

$userModel = new User($conn);

$user = $userModel->findByEmail(
    trim($data['email'])
);

if (!$user) {

    Response::error(
        'Invalid credentials',
        401
    );

    exit;
}

if (
    !password_verify(
        $data['password'],
        $user['password_hash']
    )
) {

    Response::error(
        'Invalid credentials',
        401
    );

    exit;
}

$token = JwtHelper::generateToken(
    $user
);

Response::success(
    'Login successful',
    [
        'token' => $token,
        'user' => [
            'user_id' => $user['user_id'],
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'email' => $user['email'],
            'role_id' => $user['role_id']
        ]
    ]
);
