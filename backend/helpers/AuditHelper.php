<?php

# Author:Simon Gawar

require_once __DIR__ .'/../config/database.php';

class AuditHelper
{
    public static function log(
        int $userId,
        string $action,
        string $entityName,
        int $entityId,
        string $ipAddress
    ): void {

    $db = new Database();
    $conn = $db->connect();

    $stmt = $conn->prepare("
        INSERT INTO audit_logs
        (
            user_id,
            action,
            entity_name,
            entity_id,
            ip_address
        )
        VALUES
        (
            :user_id,
            :action,
            :entity_name,
            :entity_id,
            :ip_address
        )
    ");

    $stmt->execute([
        ':user_id' => $userId,
        ':action' => $action,
        ':entity_name' => $entityName,
        ':entity_id' => $entityId,
        ':ip_address' => $ipAddress
    ]);
}

}

