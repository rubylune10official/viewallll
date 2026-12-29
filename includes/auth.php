<?php
// includes/auth.php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api.php';

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? null) == 443);

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => BASE_URL !== '' ? BASE_URL : '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        ini_set('session.use_strict_mode', '1');
        session_start();
    }
}

function is_admin_logged_in(): bool
{
    start_secure_session();
    return !empty($_SESSION['admin_token']) && !empty($_SESSION['admin_user']);
}

function require_admin(): string
{
    start_secure_session();
    if (empty($_SESSION['admin_token'])) {
        flash_set('error', 'Please log in to access the admin panel.');
        redirect('admin/login.php');
    }
    return (string)$_SESSION['admin_token'];
}

function admin_api(
    string $method,
    string $endpoint,
    ?array $data = null,
    bool $isMultipart = false
): array {
    $token = require_admin();
    $res = api_request($method, $endpoint, $data, $token, $isMultipart);

    // If JWT expired or invalid on Node.js side, force re-login
    if ($res['status'] === 401) {
        admin_logout(false);
        flash_set('error', 'Your session has expired. Please log in again.');
        redirect('admin/login.php');
    }

    return $res;
}

function admin_logout(bool $redirectNow = true): void
{
    start_secure_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
    if ($redirectNow) {
        redirect('admin/login.php');
    }
}

function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    start_secure_session();
    $submitted = $_POST['csrf_token'] ?? '';
    $stored = $_SESSION['csrf_token'] ?? '';
    if (!$submitted || !$stored || !hash_equals($stored, $submitted)) {
        http_response_code(403);
        die('Invalid CSRF security token. Please go back, refresh the page, and try again.');
    }
}