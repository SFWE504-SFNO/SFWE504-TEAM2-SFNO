<?php

require_once 'ApiClient.php';

class PermissionService
{
    private ApiClient $api;

    public function __construct()
    {
        $this->api = new ApiClient();
    }

    public function getPermissions()
    {
        return $this->api->request(
            'GET',
            '/api/auth/permissions.php'
        );
    }

    public function create(array $data)
    {
        return $this->api->request(
            'POST',
            '/api/auth/permissions.php',
            $data
        );
    }

    public function update(array $data)
    {
        return $this->api->request(
            'PUT',
            '/api/auth/permissions.php',
            $data
        );
    }

    public function delete(int $permissionId)
    {
        return $this->api->request(
            'DELETE',
            '/api/auth/permissions.php',
            [
                'permission_id' => $permissionId
            ]
        );
    }
}
