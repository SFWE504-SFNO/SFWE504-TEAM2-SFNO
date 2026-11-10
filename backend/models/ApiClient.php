<?php

# Author:Simon Gawar
# Date: 2026-11-03

require_once 'BaseModel.php';

class ApiClient extends BaseModel
{
    protected string $table = "api_clients";
    protected string $primaryKey = "client_id";
}
