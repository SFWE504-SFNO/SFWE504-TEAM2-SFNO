<?php

/*
| Logs every /api/ request to api_logs: endpoint, method, response code,
| execution time, IP, and the user or API client that made it.
| autoload.php calls start(); the row is written when the script ends.
*/
class ApiLogger
{
    private static ?float $startedAt = null;
    private static ?int $userId = null;
    private static ?int $clientId = null;

    public static function start(): void
    {
        if (self::$startedAt !== null) {
            return;
        }

        self::$startedAt = microtime(true);

        register_shutdown_function([self::class, 'finish']);
    }

    public static function setUser(?int $userId): void
    {
        self::$userId = $userId;
    }

    public static function setClient(?int $clientId): void
    {
        self::$clientId = $clientId;
    }

    public static function finish(): void
    {
        try {

            $status = http_response_code() ?: 200;
            $error = error_get_last();

            if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                $status = 500;
            }

            $endpoint = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ($_SERVER['SCRIPT_NAME'] ?? '');

            $stmt = (new Database())->connect()->prepare("
                INSERT INTO api_logs
                (client_id, user_id, endpoint, method, response_code, execution_time_ms, ip_address)
                VALUES
                (:client_id, :user_id, :endpoint, :method, :response_code, :ms, :ip)
            ");

            $stmt->execute([
                ':client_id' => self::$clientId,
                ':user_id' => self::$userId,
                ':endpoint' => substr($endpoint, 0, 255),
                ':method' => substr($_SERVER['REQUEST_METHOD'] ?? 'GET', 0, 10),
                ':response_code' => $status,
                ':ms' => (int) round((microtime(true) - self::$startedAt) * 1000),
                ':ip' => Request::ip()
            ]);

        } catch (Throwable $e) {

            error_log('[SFNO] API log failed: ' . $e->getMessage());
        }
    }
}
