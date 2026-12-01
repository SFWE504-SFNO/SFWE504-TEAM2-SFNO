<?php

/*
| Checks the "X-API-KEY" header sent by devices and external systems.
| Used by every /api/ingest/ endpoint and by /api/gateway/validateKey.php.
| Returns the api_clients row (without the secret hash).
*/
class ApiKeyMiddleware
{
    public static function verify(): array
    {
        $apiKey =
            $_SERVER['HTTP_X_API_KEY']
            ?? '';

        if (trim($apiKey) === '') {
            Response::error('API Key required', 401);
        }

        $client = (new ApiClient((new Database())->connect()))
            ->validateKey(trim($apiKey));

        if (!$client) {
            Response::error('Invalid API Key', 401);
        }

        ApiLogger::setClient((int) $client['client_id']);

        return $client;
    }
}
