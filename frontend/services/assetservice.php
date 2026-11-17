<?php

require_once 'ApiClient.php';

class AssetService
{
    private ApiClient $api;

    public function __construct()
    {
        $this->api = new ApiClient();
    }

    public function getAll()
    {
        return $this->api->request(
            'GET',
            '/api/assets/list.php'
        );
    }

    public function getById(int $id)
    {
        return $this->api->request(
            'GET',
            '/api/assets/view.php?id=' . $id
        );
    }

    public function create(array $asset)
    {
        return $this->api->request(
            'POST',
            '/api/assets/create.php',
            $asset
        );
    }

    public function update(array $asset)
    {
        return $this->api->request(
            'PUT',
            '/api/assets/update.php',
            $asset
        );
    }

    public function delete(int $assetId)
    {
        return $this->api->request(
            'DELETE',
            '/api/assets/delete.php',
            [
                'asset_id' => $assetId
            ]
        );
    }
}

