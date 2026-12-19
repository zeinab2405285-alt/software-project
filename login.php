<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

if (\SIS\Services\Auth::user()) {
    go('app.php');
}
$notice = $_SESSION['flash']['message'] ?? '';
unset($_SESSION['flash']);

verify_csrf();
$state = (new \SIS\Controllers\AuthController($pdo))->login();
view('auth/login', $state + ['notice' => $notice]);
