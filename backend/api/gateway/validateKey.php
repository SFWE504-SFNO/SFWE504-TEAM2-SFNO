<?php
# Author:Simon Gawar
# Date: 2026-11-03

/*
| POST /api/gateway/validateKey.php
| Header: X-API-KEY: <key>
| 200 with the client details when the key is valid and active, 401 otherwise.
*/

require_once dirname(__DIR__, 2) . '/autoload.php';

Request::allow('POST', 'GET');

$client = ApiKeyMiddleware::verify();

Response::success(
    "API Key Valid",
    $client
);
