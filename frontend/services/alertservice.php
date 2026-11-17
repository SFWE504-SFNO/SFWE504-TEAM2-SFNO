<?php

require_once 'ApiClient.php';

class AlertService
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
            '/api/alerts/list.php'
        );
    }

    public function acknowledge(
        int $alertId
    ) {

        return $this->api->request(
            'PUT',
            '/api/alerts/acknowledge.php',
            [
                'alert_id' => $alertId
            ]
        );
    }

    public function close(
        int $alertId
    ) {

        return $this->api->request(
            'PUT',
            '/api/alerts/close.php',
            [
                'alert_id' => $alertId
            ]
        );
    }

    public function escalate(
        int $alertId
    ) {

        return $this->api->request(
            'PUT',
            '/api/alerts/escalate.php',
            [
                'alert_id' => $alertId
            ]
        );
    }
}
