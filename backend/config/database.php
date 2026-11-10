<?php

use PDO;
use PDOException;

class Database
{
    private string $host = "localhost";
    private string $dbname = "SFNO";
    private string $username = "root";
    private string $password = "";

    public function connect(): PDO
    {
        try {

            $pdo = new PDO(
                "mysql:host={$this->host};dbname={$this->dbname};charset=utf8mb4",
                $this->username,
                $this->password
            );

            $pdo->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

            return $pdo;

        } catch (PDOException $e) {

            die(
                "Database Connection Failed: " .
                $e->getMessage()
            );
        }
    }
}
