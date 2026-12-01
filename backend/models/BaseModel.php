<?php

/*
| Base model. Each model lists its $fillable columns: create() and
| update() only ever write those columns, so request keys can never
| become SQL (no injection through column names) and callers can't set
| fields they shouldn't (for example password_hash or role_id).
*/
abstract class BaseModel
{
    protected PDO $conn;
    protected string $table;
    protected string $primaryKey;
    protected array $fillable = [];

    public function __construct(PDO $db)
    {
        $this->conn = $db;
    }

    public function getAll(): array
    {
        $stmt = $this->conn->query(
            "SELECT * FROM `{$this->table}` ORDER BY `{$this->primaryKey}` DESC"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM `{$this->table}`
             WHERE `{$this->primaryKey}` = :id"
        );

        $stmt->execute([
            ':id' => $id
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC)
            ?: null;
    }

    public function exists(int $id): bool
    {
        $stmt = $this->conn->prepare(
            "SELECT 1 FROM `{$this->table}` WHERE `{$this->primaryKey}` = :id"
        );

        $stmt->execute([':id' => $id]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Keeps only the fillable columns of $data.
     */
    public function only(array $data): array
    {
        return array_intersect_key($data, array_flip($this->fillable));
    }

    public function create(array $data): int
    {
        $data = $this->only($data);

        if (!$data) {
            throw new InvalidArgumentException('No valid fields to insert');
        }

        $columns = array_keys($data);

        $sql = sprintf(
            'INSERT INTO `%s` (%s) VALUES (%s)',
            $this->table,
            implode(', ', array_map(fn ($c) => "`{$c}`", $columns)),
            implode(', ', array_map(fn ($c) => ":{$c}", $columns))
        );

        $stmt = $this->conn->prepare($sql);

        $stmt->execute($this->bind($data));

        return (int) $this->conn->lastInsertId();
    }

    public function update(
        int $id,
        array $data
    ): bool {

        $data = $this->only($data);

        if (!$data) {
            return false;
        }

        $fields = [];

        foreach (array_keys($data) as $key) {
            $fields[] = "`{$key}` = :{$key}";
        }

        $sql = sprintf(
            'UPDATE `%s` SET %s WHERE `%s` = :__id',
            $this->table,
            implode(', ', $fields),
            $this->primaryKey
        );

        $params = $this->bind($data);
        $params[':__id'] = $id;

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute($params);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->conn->prepare(
            "DELETE FROM `{$this->table}`
             WHERE `{$this->primaryKey}` = :id"
        );

        $stmt->execute([
            ':id' => $id
        ]);

        return $stmt->rowCount() > 0;
    }

    public function count(): int
    {
        return (int) $this->conn
            ->query("SELECT COUNT(*) FROM `{$this->table}`")
            ->fetchColumn();
    }

    private function bind(array $data): array
    {
        $params = [];

        foreach ($data as $key => $value) {
            if (is_bool($value)) {
                $value = (int) $value;
            } elseif (is_array($value)) {
                $value = json_encode($value);
            }

            $params[":{$key}"] = $value;
        }

        return $params;
    }
}
