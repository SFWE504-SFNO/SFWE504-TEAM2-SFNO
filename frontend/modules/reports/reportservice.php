<?php

require_once 'ApiClient.php';

class ReportService
{
    private ApiClient $api;

    public function __construct()
    {
        $this->api =
            new ApiClient();
    }

    public function getAll()
    {
        return $this->api->request(
            'GET',
            '/api/reports/list.php'
        );
    }

    public function create(
        array $data
    ) {

        return $this->api->request(
            'POST',
            '/api/reports/create.php',
            $data
        );
    }
}
