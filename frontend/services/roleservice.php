<?php

require_once 'ApiClient.php';

class RoleService
{
    private ApiClient $api;

    public function __construct()
    {
        $this->api = new ApiClient();
    }

    public function getRoles()
    {
        return $this->api->request(
            'GET',
            '/api/auth/roles.php'
        );
    }

    public function create(array $data)
    {
        return $this->api->request(
            'POST',
            '/api/auth/roles.php',
            $data
        );
    }

    public function update(array $data)
    {
        return $this->api->request(
            'PUT',
            '/api/auth/roles.php',
            $data
        );
    }

    public function delete(int $roleId)
    {
        return $this->api->request(
            'DELETE',
            '/api/auth/roles.php',
            [
                'role_id' => $roleId
            ]
        );
    }
}
