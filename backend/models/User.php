<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once 'BaseModel.php';

class User extends BaseModel
{
    protected string $table = "users";
    protected string $primaryKey = "user_id";

    public function findByEmail(
        string $email
    ): ?array {

        $stmt = $this->conn->prepare(
            "SELECT *
             FROM users
             WHERE email=:email"
        );

        $stmt->execute([
            ':email'=>$email
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC)
            ?: null;
    }

    public function getActiveUsers(): array
    {
        $stmt = $this->conn->query(
            "SELECT *
             FROM users
             WHERE is_active=1"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
