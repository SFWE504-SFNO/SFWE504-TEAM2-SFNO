<?php

# Author:Simon Gawar

/*
| Writes one row to audit_logs for every create, update, delete, login,
| export and similar user action. Logging must never break the request,
| so failures are written to the PHP error log instead.
*/
class AuditHelper
{
    public static function log(
        ?int $userId,
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        ?string $details = null
    ): void {

        try {

            $conn = (new Database())->connect();

            $stmt = $conn->prepare("
                INSERT INTO audit_logs
                (
                    user_id,
                    action,
                    entity_type,
                    entity_id,
                    details,
                    ip_address
                )
                VALUES
                (
                    :user_id,
                    :action,
                    :entity_type,
                    :entity_id,
                    :details,
                    :ip_address
                )
            ");

            $stmt->execute([
                ':user_id' => $userId,
                ':action' => $action,
                ':entity_type' => $entityType,
                ':entity_id' => $entityId,
                ':details' => $details,
                ':ip_address' => Request::ip()
            ]);

        } catch (Throwable $e) {

            error_log('[SFNO] Audit log failed: ' . $e->getMessage());
        }
    }
}
