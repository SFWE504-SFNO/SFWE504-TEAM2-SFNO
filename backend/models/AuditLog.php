<?php


# Author:Simon Gawar
# Date: 2026-11-03

require_once 'BaseModel.php';

class AuditLog extends BaseModel
{
    protected string $table = "audit_logs";
    protected string $primaryKey = "audit_id";

    public function log(
        int $userId,
        string $action,
        string $details
    ): bool {

        return $this->create([
            'user_id'=>$userId,
            'action'=>$action,
            'details'=>$details,
            'created_at'=>date(
                'Y-m-d H:i:s'
            )
        ]) > 0;
    }
}
