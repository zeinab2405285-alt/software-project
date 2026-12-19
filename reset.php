<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

verify_csrf();
$token = (string)($_GET['token'] ?? '');
view('auth/reset', (new \SIS\Controllers\AuthController($pdo))->reset($token));
