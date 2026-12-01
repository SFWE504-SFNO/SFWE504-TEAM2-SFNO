<?php

/*
| Database connection (XAMPP defaults: root with no password).
| Environment variables SFNO_DB_HOST, SFNO_DB_NAME, SFNO_DB_USER and
| SFNO_DB_PASS override the defaults without editing this file.
*/
class Database
{
    private static ?PDO $shared = null;

    private string $host;
    private string $dbname;
    private string $username;
    private string $password;

    public function __construct()
    {
        $this->host = getenv('SFNO_DB_HOST') ?: 'localhost';
        $this->dbname = getenv('SFNO_DB_NAME') ?: 'SFNO';
        $this->username = getenv('SFNO_DB_USER') ?: 'root';
        $this->password = getenv('SFNO_DB_PASS') ?: '';
    }

    /**
     * Returns one shared PDO connection per request.
     * Throws PDOException on failure; the global error handler turns it
     * into a JSON 500 response.
     */
    public function connect(): PDO
    {
        if (self::$shared instanceof PDO) {
            return self::$shared;
        }

        $pdo = new PDO(
            "mysql:host={$this->host};dbname={$this->dbname};charset=utf8mb4",
            $this->username,
            $this->password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false
            ]
        );

        /* Use the same clock as PHP, so NOW() matches date() */
        $pdo->exec("SET time_zone = '" . date('P') . "'");

        self::$shared = $pdo;

        return $pdo;
    }
}
