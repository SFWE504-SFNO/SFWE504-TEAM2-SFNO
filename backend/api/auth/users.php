<?php

# Author:Simon Gawar
# Date: 2026-11-03

/*
| User management (AG_NETWORK_OPERATOR only)
|
| GET    /api/auth/users.php            list users
| GET    /api/auth/users.php?id=2       one user
| POST   /api/auth/users.php            {"username","email","password","role_id"}
| PUT    /api/auth/users.php            {"user_id", any of "username","email","password","role_id","is_active"}
| DELETE /api/auth/users.php            {"user_id"}
|
| Operators cannot change their own role, deactivate or delete themselves.
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

$method = Request::allow('GET', 'POST', 'PUT', 'DELETE');

$current = AuthMiddleware::requireRole([ROLE_AG_NETWORK_OPERATOR]);

$conn = (new Database())->connect();
$model = new User($conn);
$roles = new Role($conn);

switch ($method) {

    case 'GET':

        if (isset($_GET['id'])) {

            $user = $model->findPublic(Request::id($_GET, 'id'));

            if (!$user) {
                Response::error('User not found', 404);
            }

            Response::success('User', $user);
        }

        Response::success('Users', $model->listPublic());

    case 'POST':

        $data = Request::json();
        Request::requireFields($data, ['username', 'email', 'password', 'role_id']);

        if (!Validator::email((string) $data['email'])) {
            Response::error('email is not a valid email address', 400);
        }

        if (strlen((string) $data['password']) < 8) {
            Response::error('password must be at least 8 characters', 400);
        }

        $roleId = Request::id($data, 'role_id');

        if (!$roles->exists($roleId)) {
            Response::error('role_id does not exist', 400);
        }

        if ($model->findByEmail(trim($data['email']))) {
            Response::error('Email already exists', 409);
        }

        if ($model->findByUsername(trim($data['username']))) {
            Response::error('Username already exists', 409);
        }

        $id = $model->create([
            'username' => trim($data['username']),
            'email' => trim($data['email']),
            'password_hash' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
            'role_id' => $roleId,
            'is_active' => 1
        ]);

        AuditHelper::log($current['user_id'], 'CREATE', 'USER', $id, 'Created user ' . trim($data['username']));

        Response::success('User Created', $model->findPublic($id), 201);

    case 'PUT':

        $data = Request::json();
        $id = Request::id($data, 'user_id');

        if (!$model->exists($id)) {
            Response::error('User not found', 404);
        }

        $changes = [];

        if (isset($data['username'])) {
            $changes['username'] = trim((string) $data['username']);
        }

        if (isset($data['email'])) {
            if (!Validator::email((string) $data['email'])) {
                Response::error('email is not a valid email address', 400);
            }
            $changes['email'] = trim($data['email']);
        }

        if (isset($data['password'])) {
            if (strlen((string) $data['password']) < 8) {
                Response::error('password must be at least 8 characters', 400);
            }
            $changes['password_hash'] = password_hash((string) $data['password'], PASSWORD_DEFAULT);
        }

        if (isset($data['role_id'])) {
            $roleId = Request::id($data, 'role_id');

            if (!$roles->exists($roleId)) {
                Response::error('role_id does not exist', 400);
            }

            if ($id === $current['user_id']) {
                Response::error('You cannot change your own role', 403);
            }

            $changes['role_id'] = $roleId;
        }

        if (array_key_exists('is_active', $data)) {
            $active = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

            if ($active === null) {
                Response::error('is_active must be true or false', 400);
            }

            if ($id === $current['user_id'] && !$active) {
                Response::error('You cannot deactivate your own account', 403);
            }

            $changes['is_active'] = $active ? 1 : 0;
        }

        if (!$changes) {
            Response::error('Nothing to update', 400);
        }

        $model->update($id, $changes);

        $fields = implode(', ', array_map(fn ($k) => $k === 'password_hash' ? 'password' : $k, array_keys($changes)));
        AuditHelper::log($current['user_id'], 'UPDATE', 'USER', $id, "Updated {$fields}");

        Response::success('User Updated', $model->findPublic($id));

    case 'DELETE':

        $data = Request::json();
        $id = Request::id($data, 'user_id');

        if ($id === $current['user_id']) {
            Response::error('You cannot delete your own account', 403);
        }

        if (!$model->delete($id)) {
            Response::error('User not found', 404);
        }

        AuditHelper::log($current['user_id'], 'DELETE', 'USER', $id, 'Deleted user');

        Response::success('User Deleted');
}
