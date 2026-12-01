<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once __DIR__ . '/BaseModel.php';

class ApiClient extends BaseModel
{
    protected string $table = "api_clients";
    protected string $primaryKey = "client_id";
    protected array $fillable = ['client_name', 'source_type', 'api_key', 'secret_hash', 'is_active', 'last_used_at'];

    /** Clients without secret hashes; keys are masked */
    public function listPublic(): array
    {
        $rows = $this->conn->query(
            "SELECT client_id, client_name, source_type, api_key, is_active, last_used_at, created_at
             FROM api_clients ORDER BY client_id"
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['api_key'] = substr($row['api_key'], 0, 8) . str_repeat('*', 8);
        }

        return $rows;
    }

    /**
     * Returns the active client that owns $apiKey (without the secret hash),
     * or null. Updates last_used_at.
     */
    public function validateKey(string $apiKey): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT client_id, client_name, source_type, is_active, last_used_at, created_at
             FROM api_clients WHERE api_key = :k AND is_active = 1"
        );
        $stmt->execute([':k' => $apiKey]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$client) {
            return null;
        }

        $this->conn->prepare("UPDATE api_clients SET last_used_at = NOW() WHERE client_id = :id")
            ->execute([':id' => $client['client_id']]);

        return $client;
    }
}
