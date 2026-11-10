<?php

require_once dirname(__DIR__, 2) . '/autoload.php';

$conn =
(new Database())->connect();

$model =
new Report($conn);

$id = $model->create(
    json_decode(
        file_get_contents(
            "php://input"
        ),
        true
    )
);

Response::success(
    "Report Generated",
    ["id"=>$id]
);
