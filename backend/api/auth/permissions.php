<?php

# Author:Simon Gawar
# Date: 2026-11-04

/*
| Permission management (AG_NETWORK_OPERATOR only)
|
| GET    /api/auth/permissions.php                     permissions with their roles
| POST   /api/auth/permissions.php   {"name", "slug", "description"?, "role_ids"?: [1,2]}
| PUT    /api/auth/permissions.php   {"permission_id", "name"?, "slug"?, "description"?, "role_ids"?}
| DELETE /api/auth/permissions.php   {"permission_id"}
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

$method = Request::allow('GET', 'POST', 'PUT', 'DELETE');

$user = AuthMiddleware::requireRole([ROLE_AG_NETWORK_OPERATOR]);

$model = new Permission((new Database())->connect());

switch ($method) {

    case 'GET':

        Response::success(
            'Permissions',
            $model->listWithRoles()
        );

    case 'POST':

        $data = Request::json();
        Request::requireFields($data, ['name', 'slug']);

        if (!preg_match('/^[a-z0-9_.]{3,100}$/', (string) $data['slug'])) {
            Response::error('slug must be 3-100 lower-case letters, digits, dots or underscores', 400);
        }

        try {
            $id = $model->create($data);
        } catch (PDOException $e) {
            Response::error('A permission with this name or slug already exists', 409);
        }

        if (isset($data['role_ids']) && is_array($data['role_ids'])) {
            $model->setRoles($id, $data['role_ids']);
        }

        AuditHelper::log($user['user_id'], 'CREATE', 'PERMISSION', $id, 'Created permission ' . $data['slug']);

        Response::success('Permission Created', ['permission_id' => $id], 201);

    case 'PUT':

        $data = Request::json();
        $id = Request::id($data, 'permission_id');

        if (!$model->exists($id)) {
            Response::error('Permission not found', 404);
        }

        $model->update($id, $data);

        if (isset($data['role_ids']) && is_array($data['role_ids'])) {
            $model->setRoles($id, $data['role_ids']);
        }

        AuditHelper::log($user['user_id'], 'UPDATE', 'PERMISSION', $id, 'Updated permission');

        Response::success('Permission Updated');

    case 'DELETE':

        $data = Request::json();
        $id = Request::id($data, 'permission_id');

        if (!$model->delete($id)) {
            Response::error('Permission not found', 404);
        }

        AuditHelper::log($user['user_id'], 'DELETE', 'PERMISSION', $id, 'Deleted permission');

        Response::success('Permission Deleted');
}
