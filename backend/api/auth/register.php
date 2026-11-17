<?php

/**
 * Author: Simon Gawar
 * Date: 2026-11-03
 */

require_once dirname(__DIR__, 2) . '/autoload.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    Response::error(
        'POST request required',
        405
    );

    exit;
}

/*
|--------------------------------------------------------------------------
| Read JSON Request Body
|--------------------------------------------------------------------------
*/

$data = json_decode(
    file_get_contents('php://input'),
    true
);

/*
|--------------------------------------------------------------------------
| Validate Required Fields
|--------------------------------------------------------------------------
*/

if (
    !$data ||
    empty(trim($data['first_name'] ?? '')) ||
    empty(trim($data['last_name'] ?? '')) ||
    empty(trim($data['email'] ?? '')) ||
    empty($data['password']) ||
    empty($data['role_id'])
) {

    Response::error(
        'Required registration fields are missing',
        400
    );

    exit;
}

try {

    $db = new Database();

    $conn = $db->connect();

    $user = new User($conn);

    /*
    |--------------------------------------------------------------------------
    | Check Existing User
    |--------------------------------------------------------------------------
    */

    $existingUser = $user->findByEmail(
        trim($data['email'])
    );

    if ($existingUser) {

        Response::error(
            'Email already exists',
            409
        );

        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | Create User
    |--------------------------------------------------------------------------
    */

    $id = $user->create([

        'first_name' =>
            trim($data['first_name']),

        'last_name' =>
            trim($data['last_name']),

        'email' =>
            trim($data['email']),

        'password_hash' =>
            password_hash(
                $data['password'],
                PASSWORD_DEFAULT
            ),

        'role_id' =>
            (int) $data['role_id']
    ]);

    Response::success(
        'User Registered Successfully',
        [
            'user_id' => $id
        ]
    );

} catch (Throwable $e) {

    Response::error(
        $e->getMessage(),
        500
    );
}
