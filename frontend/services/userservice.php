<?php

require_once 'ApiClient.php';

class UserService
{
    private ApiClient $api;

    public function __construct()
    {
        $this->api = new ApiClient();
    }

    public function getUsers()
    {
        return $this->api->request(
            'GET',
            '/api/auth/users.php'
        );
    }

    public function getUser(int $userId)
    {
        return $this->api->request(
            'GET',
            '/api/auth/users.php?id=' . $userId
        );
    }

    public function create(array $data)
    {
        return $this->api->request(
            'POST',
            '/api/auth/users.php',
            $data
        );
    }

    public function update(array $data)
    {
        return $this->api->request(
            'PUT',
            '/api/auth/users.php',
            $data
        );
    }

    public function delete(int $userId)
    {
        return $this->api->request(
            'DELETE',
            '/api/auth/users.php',
            [
                'user_id' => $userId
            ]
        );
    }
}
