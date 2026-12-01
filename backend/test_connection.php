<?php

/*
| GET /backend/test_connection.php  -> {"success": true, "message": "SFNO Database Connected"}
*/

require_once __DIR__ . '/autoload.php';

(new Database())->connect()->query('SELECT 1');

Response::success('SFNO Database Connected');
