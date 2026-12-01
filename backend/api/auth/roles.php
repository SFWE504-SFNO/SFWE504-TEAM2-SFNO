<?php

# Author: Simon Gawar
# Date: 2026-11-03

/*
| Role management (AG_NETWORK_OPERATOR only)
|
| GET    /api/auth/roles.php
| POST   /api/auth/roles.php   {"name", "description"}
| PUT    /api/auth/roles.php   {"role_id", "name"?, "description"?}
| DELETE /api/auth/roles.php   {"role_id"}   (only when no user has the role)
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

$method = Request::allow('GET', 'POST', 'PUT', 'DELETE');

$user = AuthMiddleware::requireRole([ROLE_AG_NETWORK_OPERATOR]);

$conn = (new Database())->connect();

$model = new Role($conn);

switch ($method) {

    case 'GET':

        Response::success(
            'Roles',
            $conn->query("SELECT * FROM roles ORDER BY role_id")->fetchAll(PDO::FETCH_ASSOC)
        );

    case 'POST':

        $data = Request::json();
        Request::requireFields($data, ['name']);

        $name = strtoupper(trim((string) $data['name']));

        if (!preg_match('/^[A-Z][A-Z0-9_]{2,49}$/', $name)) {
            Response::error('name must be 3-50 upper-case letters, digits or underscores', 400);
        }

        if ($model->findByName($name)) {
            Response::error('Role already exists', 409);
        }

        $id = $model->create([
            'name' => $name,
            'description' => $data['description'] ?? null
        ]);

        AuditHelper::log($user['user_id'], 'CREATE', 'ROLE', $id, "Created role {$name}");

        Response::success('Role Created', ['role_id' => $id], 201);

    case 'PUT':

        $data = Request::json();
        $id = Request::id($data, 'role_id');

        if (!$model->exists($id)) {
            Response::error('Role not found', 404);
        }

        if (!$model->update($id, $data)) {
            Response::error('Nothing to update', 400);
        }

        AuditHelper::log($user['user_id'], 'UPDATE', 'ROLE', $id, 'Updated role');

        Response::success('Role Updated');

    case 'DELETE':

        $data = Request::json();
        $id = Request::id($data, 'role_id');

        if (!$model->exists($id)) {
            Response::error('Role not found', 404);
        }

        if ($model->userCount($id) > 0) {
            Response::error('Role is assigned to users and cannot be deleted', 409);
        }

        $model->delete($id);

        AuditHelper::log($user['user_id'], 'DELETE', 'ROLE', $id, 'Deleted role');

        Response::success('Role Deleted');
}
