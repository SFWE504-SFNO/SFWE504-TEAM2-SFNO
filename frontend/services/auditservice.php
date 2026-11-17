<?php

require_once 'ApiClient.php';

class AuditService
{
    private ApiClient $api;

    public function __construct()
    {
        $this->api =
            new ApiClient();
    }

    public function getLogs()
    {
        return $this->api->request(
            'GET',
            '/api/audit/list.php'
        );
    }
}
