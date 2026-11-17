<?php

require_once 'ApiClient.php';

class AuthService
{
    private ApiClient $api;

    public function __construct()
    {
        $this->api =
            new ApiClient();
    }

    public function login(
        string $email,
        string $password
    ): array {

        return $this->api->request(
            'POST',
            '/api/auth/login.php',
            [
                'email' => $email,
                'password' => $password
            ]
        );
    }

    public function register(
        array $data
    ): array {

        return $this->api->request(
            'POST',
            '/api/auth/register.php',
            $data
        );
    }

    public function profile()
    {
        return $this->api->request(
            'GET',
            '/api/auth/profile.php'
        );
    }
}
