
# Author:Simon Gawar
# Date: 2026-11-04

require_once dirname(__DIR__, 2) . '/autoload.php';

switch ($method) {

    case 'GET':

        Response::success(
            'Permissions',
            $model->getAll()
        );

        break;

    case 'POST':

        $data = json_decode(
            file_get_contents("php://input"),
            true
        );

        $id = $model->create($data);

        Response::success(
            'Permission Created',
            ['permission_id' => $id]
        );

        break;

    case 'PUT':

        $data = json_decode(
            file_get_contents("php://input"),
            true
        );

        $model->update(
            $data['permission_id'],
            $data
        );

        Response::success(
            'Permission Updated'
        );

        break;

    case 'DELETE':

        $data = json_decode(
            file_get_contents("php://input"),
            true
        );

        $model->delete(
            $data['permission_id']
        );

        Response::success(
            'Permission Deleted'
        );

        break;

    default:

        Response::error(
            'Method Not Allowed',
            405
        );

        break;
}
