<?php

require_once __DIR__ . '/middleware/ApiKeyMiddleware.php';

class ApiKeyMiddleware
{
    public static function verify(): array
    {
        $apiKey =
            $_SERVER['HTTP_X_API_KEY']
            ?? '';

        if (empty($apiKey)) {

            Response::error(
                'API Key required',
                401
            );

            exit;
        }

        $client =
            ApiClient::validateKey(
                $apiKey
            );

        if (!$client) {

            Response::error(
                'Invalid API Key',
                401
            );

            exit;
        }

        return $client;
    }
}
