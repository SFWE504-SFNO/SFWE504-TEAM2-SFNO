<?php

require_once __DIR__ . '/config/database.php';

$db = new Database();

$conn = $db->connect();

echo "Database OK";
