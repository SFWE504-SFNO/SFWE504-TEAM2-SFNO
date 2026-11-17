<?php

require_once 'ApiClient.php';

class GatewayService
{
    private ApiClient $api;

    public function __construct()
    {
        $this->api = new ApiClient();
    }

    public function clients()
    {
        return $this->api->request(
            'GET',
            '/api/gateway/clients.php'
        );
    }

    public function logs()
    {
        return $this->api->request(
            'GET',
            '/api/gateway/logs.php'
        );
    }

    public function registerClient(array $data)
    {
        return $this->api->request(
            'POST',
            '/api/gateway/registerClient.php',
            $data
        );
    }

    public function validateKey(string $apiKey)
    {
        return $this->api->request(
            'POST',
            '/api/gateway/validateKey.php',
            [
                'api_key' => $apiKey
            ]
        );
    }
}
