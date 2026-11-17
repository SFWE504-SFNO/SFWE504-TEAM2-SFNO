<?php

require_once 'ApiClient.php';

class TelemetryService
{
    private ApiClient $api;

    public function __construct()
    {
        $this->api =
            new ApiClient();
    }

    public function list()
    {
        return $this->api->request(
            'GET',
            '/api/telemetry/list.php'
        );
    }

    public function history()
    {
        return $this->api->request(
            'GET',
            '/api/telemetry/history.php'
        );
    }

    public function byAsset(
        int $assetId
    ) {

        return $this->api->request(
            'GET',
            '/api/telemetry/byAsset.php?asset_id='
            . $assetId
        );
    }

    public function byMetric(
        int $metricId
    ) {

        return $this->api->request(
            'GET',
            '/api/telemetry/byMetric.php?metric_id='
            . $metricId
        );
    }
}
