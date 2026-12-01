<?php

/*
| GET /api/network/surveyComparison.php   (any signed-in user)
| One row per RF survey import: measurement count, average/min power, average SNR, weak points.
*/

require_once dirname(__DIR__, 2)
. '/autoload.php';

Request::allow('GET');

RateLimitMiddleware::check();

$user =
    AuthMiddleware::verify();

$conn =
    (new Database())
    ->connect();

$model =
    new NetworkAnalytics($conn);

Response::success(
    'Survey Comparison',
    $model->compareSurveys()
);
