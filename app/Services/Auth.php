<?php
declare(strict_types=1);

namespace SIS\Services;

/** Session-based authentication and role checks. */
final class Auth
{
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
    }

    public static function requireLogin(): array
    {
        $user = self::user();
        if (!$user) {
            header('Location: login.php');
            exit;
        }
        return $user;
    }

    public static function requireRole(array $roles): array
    {
        $user = self::requireLogin();
        if (!in_array($user['role'], $roles, true)) {
            http_response_code(403);
            exit('403 - You do not have permission to access this page.');
        }
        return $user;
    }
}
