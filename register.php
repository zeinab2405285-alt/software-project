<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

if (\SIS\Services\Auth::user()) {
    go('app.php');
}
verify_csrf();
view('auth/register', (new \SIS\Controllers\AuthController($pdo))->register());
