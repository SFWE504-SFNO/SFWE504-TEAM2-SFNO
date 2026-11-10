
# Author:Simon Gawar
# Date: 2026-11-03

require_once dirname(__DIR__, 2) . '/autoload.php';

switch ($case) {

    case 'GET':

        if (isset($_GET['id'])) {

            Response::success(
                'User',
                $model->getById(
                    (int)$_GET['id']
                )
            );

        } else {

            Response::success(
                'Users',
                $model->getAll()
            );
        }

        break;

    case 'POST':

        $data = json_decode(
            file_get_contents("php://input"),
            true
        );

        $data['password_hash'] =
            password_hash(
                $data['password'],
                PASSWORD_DEFAULT
            );

        unset($data['password']);

        $id = $model->create($data);

        Response::success(
            'User Created',
            ['user_id' => $id]
        );

        break;

    case 'PUT':

        $data = json_decode(
            file_get_contents("php://input"),
            true
        );

        $model->update(
            $data['user_id'],
            $data
        );

        Response::success(
            'User Updated'
        );

        break;

    case 'DELETE':

        $data = json_decode(
            file_get_contents("php://input"),
            true
        );

        $model->delete(
            $data['user_id']
        );

        Response::success(
            'User Deleted'
        );

        break;

    default:

        Response::error(
            'Method Not Allowed',
            405
        );

        break;
}
