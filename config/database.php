<?php
declare(strict_types=1);
return [
    'host' => getenv('SIS_DB_HOST') ?: '127.0.0.1',
    'database' => getenv('SIS_DB_NAME') ?: 'sis_db',
    'username' => getenv('SIS_DB_USER') ?: 'root',
    'password' => getenv('SIS_DB_PASS') ?: '',
    'charset' => 'utf8mb4',
];
