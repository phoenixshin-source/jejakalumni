<?php
if (!defined('JA_BASE_URL')) {
    $envBaseUrl = getenv('JA_BASE_URL');
    define('JA_BASE_URL', $envBaseUrl !== false && trim($envBaseUrl) !== '' ? rtrim(trim($envBaseUrl), '/') . '/' : '/');
}

function base_url($path = '')
{
    $base = 'http://localhost/jejakalumni/';
    return $base . ltrim($path, '/');
}

function redirect(string $path): void
{
    $target = preg_match('#^https?://#i', $path) ? $path : base_url($path);
    header('Location: ' . $target);
}

function current_path(): string
{
    return trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/');
}
