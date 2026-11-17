<?php

require_once __DIR__ . '/../includes/session.php';

class ApiClient
{
    private string $baseUrl =
        'http://localhost/SFNO/backend';

    public function request(
        string $method,
        string $endpoint,
        array $data = []
    ): array {

        $url =
            $this->baseUrl . $endpoint;

        $headers = [
            'Content-Type: application/json'
        ];

        if (
            isset($_SESSION['token'])
        ) {

            $headers[] =
                'Authorization: Bearer ' .
                $_SESSION['token'];
        }

        /*
        |--------------------------------------------------------------------------
        | Use cURL if available
        |--------------------------------------------------------------------------
        */

        if (
            function_exists(
                'curl_init'
            )
        ) {

            $ch = curl_init();

            curl_setopt_array(
                $ch,
                [
                    CURLOPT_URL =>
                        $url,

                    CURLOPT_RETURNTRANSFER =>
                        true,

                    CURLOPT_CUSTOMREQUEST =>
                        $method,

                    CURLOPT_HTTPHEADER =>
                        $headers
                ]
            );

            if (!empty($data)) {

                curl_setopt(
                    $ch,
                    CURLOPT_POSTFIELDS,
                    json_encode($data)
                );
            }

            $response =
                curl_exec($ch);

            $error =
                curl_error($ch);

            /*
            |--------------------------------------------------------------------------
            | Save Raw Response
            |--------------------------------------------------------------------------
            */

            file_put_contents(
                __DIR__ . '/debug_response.txt',
                $response ?: $error
            );

            curl_close($ch);

            if ($response === false) {

                return [
                    'success' => false,
                    'message' =>
                        $error
                        ?: 'API request failed'
                ];
            }

            $result = json_decode(
                $response,
                true
            );

            if (
                json_last_error() !== JSON_ERROR_NONE
            ) {

                return [
                    'success' => false,
                    'message' => $response,
                    'json_error' =>
                        json_last_error_msg()
                ];
            }

            return $result;
        }

        /*
        |--------------------------------------------------------------------------
        | Fallback if cURL is disabled
        |--------------------------------------------------------------------------
        */

        $context =
            stream_context_create([
                'http' => [

                    'method' =>
                        $method,

                    'header' =>
                        implode(
                            "\r\n",
                            $headers
                        ),

                    'content' =>
                        json_encode($data),

                    'ignore_errors' =>
                        true
                ]
            ]);

        $response =
            file_get_contents(
                $url,
                false,
                $context
            );

        file_put_contents(
            __DIR__ . '/debug_response.txt',
            $response ?: 'No Response'
        );

        if ($response === false) {

            return [
                'success' => false,
                'message' =>
                    'Unable to connect to backend API'
            ];
        }

        $result = json_decode(
            $response,
            true
        );

        if (
            json_last_error() !== JSON_ERROR_NONE
        ) {

            return [
                'success' => false,
                'message' => $response,
                'json_error' =>
                    json_last_error_msg()
            ];
        }

        return $result;
    }
}
