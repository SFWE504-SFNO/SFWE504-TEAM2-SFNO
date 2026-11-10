<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once 'BaseModel.php';

class Role extends BaseModel
{
    protected string $table = "roles";
    protected string $primaryKey = "role_id";
}
