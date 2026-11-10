<?php


# Author:Simon Gawar
# Date: 2026-11-04

require_once dirname(__DIR__, 2) . '/autoload.php';

$apiKey = bin2hex(random_bytes(32));

Response::success(
    "Client Created",
    [
      "api_key" =>
      $apiKey
    ]
);
