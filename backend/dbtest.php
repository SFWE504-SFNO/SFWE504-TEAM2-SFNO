<?php

require_once __DIR__ . '/autoload.php';

(new Database())->connect()->query('SELECT 1');

header('Content-Type: text/plain');

echo "Database OK";
