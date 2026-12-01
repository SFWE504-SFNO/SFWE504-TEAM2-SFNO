<?php

# Author: Simon Gawar
# Updated Date: 2026-11-28

require_once __DIR__ . '/BaseModel.php';

class User extends BaseModel
{
    protected string $table = 'users';

    protected string $primaryKey = 'user_id';

    protected array $fillable = [
        'username',
        'email',
        'password_hash',
        'role_id',
        'is_active'
    ];

    private const PUBLIC_COLUMNS = "
        u.user_id,
        u.username,
        u.email,
        u.role_id,
        r.name AS role_name,
        u.is_active,
        u.created_at,
        u.updated_at
    ";

    /**
     * Used by login.
     * Returns password_hash and role_name.
     */
    public function findByEmail(
        string $email
    ): ?array {

        if (
            empty($email) ||
            !filter_var(
                $email,
                FILTER_VALIDATE_EMAIL
            )
        ) {
            return null;
        }

        $stmt = $this->conn->prepare(
            "
            SELECT
                u.*,
                r.name AS role_name
            FROM users u
            INNER JOIN roles r
                ON r.role_id = u.role_id
            WHERE u.email = :email
            LIMIT 1
            "
        );

        $stmt->execute([
            ':email' => trim($email)
        ]);

        return $stmt->fetch(
            PDO::FETCH_ASSOC
        ) ?: null;
    }

    public function findByUsername(
        string $username
    ): ?array {

        $stmt = $this->conn->prepare(
            "
            SELECT
                user_id
            FROM users
            WHERE username = :username
            LIMIT 1
            "
        );

        $stmt->execute([
            ':username' => trim($username)
        ]);

        return $stmt->fetch(
            PDO::FETCH_ASSOC
        ) ?: null;
    }

    /**
     * Single public user.
     */
    public function findPublic(
        int $id
    ): ?array {

        $stmt = $this->conn->prepare(
            "
            SELECT
                " . self::PUBLIC_COLUMNS . "
            FROM users u
            INNER JOIN roles r
                ON r.role_id = u.role_id
            WHERE u.user_id = :id
            "
        );

        $stmt->execute([
            ':id' => $id
        ]);

        return $stmt->fetch(
            PDO::FETCH_ASSOC
        ) ?: null;
    }

    /**
     * All users without password hashes.
     */
    public function listPublic(): array
    {
        return $this->conn
            ->query(
                "
                SELECT
                    " . self::PUBLIC_COLUMNS . "
                FROM users u
                INNER JOIN roles r
                    ON r.role_id = u.role_id
                ORDER BY u.user_id
                "
            )
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getActiveUsers(): array
    {
        return array_values(
            array_filter(
                $this->listPublic(),
                fn ($user) =>
                    (int) $user['is_active'] === 1
            )
        );
    }
}
