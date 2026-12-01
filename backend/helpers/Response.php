<?php
# Updated Author: Simon Gawar
# Updated Date: 2026-11-28

class Response
{
    public static function success(
        string $message,
        mixed $data = null,
        int $status = 200
    ): never {

        self::send(
            $status,
            [
                'success' => true,
                'message' => $message,
                'data' => $data
            ]
        );
    }

    public static function error(
        string $message = 'Request failed',
        int $status = 400,
        array $errors = []
    ): never {

        $body = [
            'success' => false,
            'message' => $message
        ];

        if (!empty($errors)) {

            $body['errors'] =
                $errors;
        }

        self::send(
            $status,
            $body
        );
    }

    private static function send(
        int $status,
        array $body
    ): never {

        if (!headers_sent()) {

            http_response_code(
                $status
            );

            header(
                'Content-Type: application/json; charset=utf-8'
            );
        }

        try {

            echo json_encode(
                $body,
                JSON_UNESCAPED_SLASHES |
                JSON_PRESERVE_ZERO_FRACTION |
                JSON_THROW_ON_ERROR
            );

        } catch (
            JsonException
        ) {

            echo '{"success":false,"message":"Response encoding failed"}';
        }

        exit;
    }
}
