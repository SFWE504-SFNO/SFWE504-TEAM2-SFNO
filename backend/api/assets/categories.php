<?php
# Author:Simon Gawar
# Date: 2026-11-03

/*
| GET    /api/assets/categories.php            list categories with asset counts (any signed-in user)
| POST   /api/assets/categories.php            {"name", "description"?}   (AG_NETWORK_OPERATOR)
| PUT    /api/assets/categories.php            {"category_id", "name"?, "description"?}   (AG_NETWORK_OPERATOR)
| DELETE /api/assets/categories.php            {"category_id"}   (AG_NETWORK_OPERATOR; only when empty)
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

$method = Request::allow('GET', 'POST', 'PUT', 'DELETE');

$user = $method === 'GET'
    ? AuthMiddleware::verify()
    : AuthMiddleware::requireRole([ROLE_AG_NETWORK_OPERATOR]);

$conn = (new Database())->connect();
$model = new AssetCategory($conn);

switch ($method) {

    case 'GET':
        Response::success("Asset Categories", $model->listWithCounts());

    case 'POST':
        $data = Request::json();
        Request::requireFields($data, ['name']);

        try {
            $id = $model->create($data);
        } catch (PDOException $e) {
            Response::error('Category already exists', 409);
        }

        AuditHelper::log($user['user_id'], 'CREATE', 'ASSET_CATEGORY', $id, 'Created category ' . $data['name']);
        Response::success('Category Created', $model->getById($id), 201);

    case 'PUT':
        $data = Request::json();
        $id = Request::id($data, 'category_id');

        if (!$model->exists($id)) {
            Response::error('Category not found', 404);
        }

        $model->update($id, $data);
        AuditHelper::log($user['user_id'], 'UPDATE', 'ASSET_CATEGORY', $id, 'Updated category');
        Response::success('Category Updated', $model->getById($id));

    case 'DELETE':
        $data = Request::json();
        $id = Request::id($data, 'category_id');

        if (!$model->exists($id)) {
            Response::error('Category not found', 404);
        }

        if ((new Asset($conn))->getByCategory($id)) {
            Response::error('Category still has assets', 409);
        }

        $model->delete($id);
        AuditHelper::log($user['user_id'], 'DELETE', 'ASSET_CATEGORY', $id, 'Deleted category');
        Response::success('Category Deleted');
}
