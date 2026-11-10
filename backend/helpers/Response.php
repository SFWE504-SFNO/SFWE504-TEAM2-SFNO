<?php

class Response
{
    public static function success(
        string $message,
        $data = null
    ): void {

        header(
            'Content-Type: application/json'
        );

        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data
        ]);
    }

    public static function error(
        string $message,
        int $status = 400
    ): void {

        http_response_code($status);

        echo json_encode([
            'success' => false,
            'message' => $message
        ]);
    }
}
