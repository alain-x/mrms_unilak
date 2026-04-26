<?php

declare(strict_types=1);

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/../config/db_connect.php';

function current_user(): ?array
{
    ensure_session_started();
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!current_user()) {
        redirect(base_url('/auth/login.php'));
    }
}

function require_role(array $roles): void
{
    $user = current_user();
    if (!$user || !in_array($user['role'], $roles, true)) {
        http_response_code(403);
        echo 'Forbidden';
        exit;
    }
}

function login_user(array $userRow): void
{
    ensure_session_started();
    session_regenerate_safe();

    $_SESSION['user'] = [
        'id' => (int)$userRow['id'],
        'identifier' => (string)$userRow['identifier'],
        'email' => (string)($userRow['email'] ?? ''),
        'full_name' => (string)$userRow['full_name'],
        'role' => (string)$userRow['role'],
    ];
}

function logout_user(): void
{
    ensure_session_started();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool)$params['secure'], (bool)$params['httponly']);
    }
    session_destroy();
}

function base_url(string $path = ''): string
{
    $config = require __DIR__ . '/../config/config.php';
    $base = rtrim($config['app']['base_url'], '/');
    $path = '/' . ltrim($path, '/');
    return $base . $path;
}
