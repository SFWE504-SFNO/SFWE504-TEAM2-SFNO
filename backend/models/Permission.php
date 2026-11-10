<?php

require_once 'BaseModel.php';

class Permission extends BaseModel
{
    protected string $table = "permissions";
    protected string $primaryKey = "permission_id";
}
