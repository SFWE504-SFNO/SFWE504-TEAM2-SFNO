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

$data = json_decode(
    file_get_contents(INPUT_STREAM),
    true
);

if (
    !$data ||
    !isset($data['first_name']) ||
    !isset($data['last_name']) ||
    !isset($data['email']) ||
    !isset($data['password']) ||
    !isset($data['role_id'])
) {

    Response::error(
        'Required registration fields are missing',
        400
    );

    exit;
}

$db = new Database();

$conn = $db->connect();

$user = new User($conn);

$id = $user->create([
    'first_name' => trim($data['first_name']),
    'last_name' => trim($data['last_name']),
    'email' => trim($data['email']),
    'password_hash' => password_hash(
        $data['password'],
        PASSWORD_DEFAULT
    ),
    'role_id' => (int)$data['role_id']
]);

Response::success(
    'User Registered Successfully',
    [
        'user_id' => $id
    ]
);
