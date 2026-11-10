<?php

abstract class BaseModel
{
    protected PDO $conn;
    protected string $table;
    protected string $primaryKey;

    public function __construct(PDO $db)
    {
        $this->conn = $db;
    }

    public function getAll(): array
    {
        $stmt = $this->conn->query(
            "SELECT * FROM {$this->table}"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM {$this->table}
             WHERE {$this->primaryKey} = :id"
        );

        $stmt->execute([
            ':id' => $id
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC)
            ?: null;
    }

    public function create(array $data): int
    {
        $columns = implode(
            ",",
            array_keys($data)
        );

        $placeholders = ":" .
            implode(",:", array_keys($data));

        $sql = "
        INSERT INTO {$this->table}
        ({$columns})
        VALUES
        ({$placeholders})
        ";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute($data);

        return (int)$this->conn->lastInsertId();
    }

    public function update(
        int $id,
        array $data
    ): bool {

        $fields = [];

        foreach ($data as $key => $value) {
            $fields[] = "{$key}=:{$key}";
        }

        $sql = "
        UPDATE {$this->table}
        SET " . implode(",", $fields) . "
        WHERE {$this->primaryKey}=:id
        ";

        $data['id'] = $id;

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute($data);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->conn->prepare(
            "DELETE FROM {$this->table}
             WHERE {$this->primaryKey}=:id"
        );

        return $stmt->execute([
            ':id' => $id
        ]);
    }

    public function count(): int
    {
        return (int)$this->conn
            ->query("SELECT COUNT(*) FROM {$this->table}")
            ->fetchColumn();
    }
}
