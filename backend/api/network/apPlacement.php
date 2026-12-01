<?php

/*
| GET /api/network/apPlacement.php   (AG_NETWORK_OPERATOR, FIELD_TECHNICIAN)
| Locations whose average received power is below the threshold, weakest
| first: candidates for a new access point. Optional: ?threshold=-95
*/

require_once dirname(__DIR__, 2)
. '/autoload.php';

Request::allow('GET');

RateLimitMiddleware::check();

$user =
    AuthMiddleware::verify();

RoleMiddleware::check(
    $user['role'],
    [
        ROLE_AG_NETWORK_OPERATOR,
        ROLE_FIELD_TECHNICIAN
    ]
);

$threshold =
    $_GET['threshold']
    ?? -95;

if (
    !Validator::numeric(
        $threshold
    )
) {

    Response::error(
        'threshold must be a number',
        400
    );

    exit;
}

$conn =
    (new Database())
    ->connect();

$model =
    new NetworkAnalytics($conn);

Response::success( 'AP Placement Recommendations', $model->getApRecommendations(
        (float) $threshold
    )
);

