<?php
declare(strict_types=1);

use SIS\Services\Database;

require_once __DIR__ . '/../app/autoload.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    // Session cookie without an expiry: the session ends when the browser is closed (NFR-S4).
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
    session_start();
}

date_default_timezone_set('Africa/Cairo');
$pdo = Database::connection();

function e(mixed $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function app_config(string $key): mixed
{
    static $config = null;
    $config ??= require __DIR__ . '/../config/app.php';
    return $config[$key] ?? null;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        exit('Form expired. Please go back and try again.');
    }
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function go(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/** Renders views/<name>.php with the given variables in scope. */
function view(string $name, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    require __DIR__ . '/../views/' . $name . '.php';
}

function initials(string $name): string
{
    $out = '';
    foreach (array_slice(preg_split('/\s+/', trim($name)) ?: [], 0, 2) as $part) {
        $out .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    return $out ?: '?';
}

/** Label + password input with a show/hide button (FR-A4). */
function password_field(string $name, string $label, string $error = '', string $autocomplete = 'current-password'): string
{
    $id = 'pw_' . $name;
    return '<label for="' . $id . '">' . e($label)
        . '<span class="password-wrap"><input type="password" id="' . $id . '" name="' . e($name) . '" autocomplete="' . e($autocomplete) . '"'
        . ($error ? ' class="invalid"' : '') . '>'
        . '<button type="button" class="password-toggle" data-toggle-password="' . $id . '" aria-label="Show or hide password">Show</button></span>'
        . '<span class="field-error">' . e($error) . '</span></label>';
}

/** Empty list placeholder with a suggested next step (NFR-U4). */
function empty_state(string $title, string $hint, string $link = '', string $linkLabel = ''): void
{
    echo '<div class="empty-state"><strong>' . e($title) . '</strong>' . e($hint);
    if ($link !== '') {
        echo '<div style="margin-top:12px"><a class="btn btn-primary btn-small" href="' . e($link) . '">' . e($linkLabel) . '</a></div>';
    }
    echo '</div>';
}
