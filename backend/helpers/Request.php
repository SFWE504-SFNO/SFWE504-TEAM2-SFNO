<?php
# Updated Date: 2026-11-28
/*
|--------------------------------------------------------------------------
| Request Helper
|--------------------------------------------------------------------------
| Small helpers for reading and validating requests.
*/

class Request
{
    /**
     * Ensure the request method is allowed.
     */
    public static function allow(
        string ...$methods
    ): string {

        $method =
            $_SERVER['REQUEST_METHOD']
            ?? 'GET';

        if (
            !in_array(
                $method,
                $methods,
                true
            )
        ) {

            header(
                'Allow: ' .
                implode(
                    ', ',
                    $methods
                )
            );

            Response::error(
                implode(
                    ' or ',
                    $methods
                ) . ' request required',
                405
            );
        }

        return $method;
    }

    /**
     * Read JSON request body.
     */
    public static function json(): array
    {
        $raw =
            file_get_contents(
                INPUT_STREAM
            );

        if (
            $raw === false ||
            trim($raw) === ''
        ) {

            Response::error(
                'Request body must be a JSON object',
                400
            );
        }

        try {

            $data =
                json_decode(
                    $raw,
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );

        } catch (
            JsonException $e
        ) {

            Response::error(
                'Invalid JSON payload',
                400
            );
        }

        if (
            !is_array($data)
        ) {

            Response::error(
                'Request body must be a JSON object',
                400
            );
        }

        return $data;
    }

    /**
     * Validate required fields.
     */
    public static function requireFields(
        array $data,
        array $fields
    ): void {

        $missing =
            Validator::missing(
                $data,
                $fields
            );

        if (
            !empty($missing)
        ) {

            Response::error(
                'Missing required fields: ' .
                implode(
                    ', ',
                    $missing
                ),
                400
            );
        }
    }

    /**
     * Read numeric identifier.
     */
    public static function id(
        array $source,
        string $key,
        bool $required = true
    ): ?int {

        if (
            !isset($source[$key]) ||
            $source[$key] === ''
        ) {

            if ($required) {

                Response::error(
                    "{$key} is required",
                    400
                );
            }

            return null;
        }

        $value =
            filter_var(
                $source[$key],
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1
                    ]
                ]
            );

        if (
            $value === false
        ) {

            Response::error(
                "{$key} must be a positive integer",
                400
            );
        }

        return (int) $value;
    }

    /**
     * Read limit parameter.
     */
    public static function limit(
        int $default = 100,
        int $max = 1000
    ): int {

        $limit =
            filter_var(
                $_GET['limit']
                    ?? $default,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1
                    ]
                ]
            );

        if (
            $limit === false
        ) {

            Response::error(
                'limit must be a positive integer',
                400
            );
        }

        return min(
            (int) $limit,
            $max
        );
    }

    /**
     * Read page parameter.
     */
    public static function page(
        int $default = 1
    ): int {

        $page =
            filter_var(
                $_GET['page']
                    ?? $default,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1
                    ]
                ]
            );

        if (
            $page === false
        ) {

            Response::error(
                'page must be a positive integer',
                400
            );
        }

        return (int) $page;
    }

    /**
     * Read date parameter.
     */
    public static function dateParam(
        string $key
    ): ?string {

        if (
            !isset($_GET[$key]) ||
            $_GET[$key] === ''
        ) {

            return null;
        }

        $value =
            Validator::datetime(
                $_GET[$key]
            );

        if (
            $value === null
        ) {

            Response::error(
                "{$key} must be a valid date or date-time",
                400
            );
        }

        return $value;
    }

    /**
     * Client IP address.
     */
    public static function ip(): string
    {
        return
            $_SERVER['REMOTE_ADDR']
            ?? 'unknown';
    }

    /**
     * Authorization header.
     */
    public static function bearerToken(): ?string
    {
        $headers =
            getallheaders();

        $authorization =
            $headers['Authorization']
            ?? $headers['authorization']
            ?? '';

        if (
            empty($authorization)
        ) {

            return null;
        }

        return preg_replace(
            '/^Bearer\s+/i',
            '',
            trim($authorization)
        );
    }
}
