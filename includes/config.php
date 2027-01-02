<?php
// includes/config.php

define('API_BASE_URL', 'http://127.0.0.1:3001/api');
define('ROOT_DIR', dirname(__DIR__));

// Auto-detect BASE_URL relative to document root (works in subfolders like /view-hub or root /)
if (!defined('BASE_URL')) {
    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $appRoot = str_replace('\\', '/', realpath(ROOT_DIR));
    $basePath = '';
    if ($docRoot && $appRoot && strpos($appRoot, $docRoot) === 0) {
        $basePath = substr($appRoot, strlen($docRoot));
    }
    $basePath = '/' . trim($basePath, '/');
    if ($basePath === '/') {
        $basePath = '';
    }
    define('BASE_URL', $basePath);
}

/**
 * Escape output for HTML (XSS Protection)
 */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Build internal URL
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return BASE_URL . ($clean !== '' ? '/' . $clean : '/');
}

/**
 * Build public URL for uploaded media or external image URLs
 */
function media_url(?string $path): string
{
    if (!$path) {
        return url('assets/images/placeholder.svg');
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return url(ltrim($path, '/'));
}

/**
 * Redirect helper
 */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Flash message helpers
 */
function flash_set(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }
}

function flash_get(): ?array
{
    if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Format SQLite datetime nicely
 */
function format_date(?string $datetime): string
{
    if (!$datetime) return '';
    $ts = strtotime($datetime);
    return $ts ? date('M j, Y', $ts) : $datetime;
}

/**
 * Safe text truncation (works even if php-mbstring is not installed)
 */
function truncate_text(?string $text, int $limit = 155): string
{
    $text = trim((string)($text ?? ''));
    if ($text === '') return '';
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($text, 0, $limit, '...');
    }
    return strlen($text) > $limit ? substr($text, 0, $limit - 3) . '...' : $text;
}
