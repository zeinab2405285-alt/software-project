<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

verify_csrf();
view('auth/forgot', (new \SIS\Controllers\AuthController($pdo))->forgot());
