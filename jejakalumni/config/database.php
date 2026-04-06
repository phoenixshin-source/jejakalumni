<?php
require_once __DIR__ . '/config.default.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$dbHost = getenv('JA_DB_HOST') ?: '127.0.0.1';
$dbName = getenv('JA_DB_NAME') ?: 'db_ja';
$dbUser = getenv('JA_DB_USER') ?: 'root';
$dbPass = getenv('JA_DB_PASS') ?: '';
$dbPort = (int) (getenv('JA_DB_PORT') ?: 3306);

$conn = mysqli_init();
mysqli_options($conn, MYSQLI_OPT_INT_AND_FLOAT_NATIVE, 1);

if (!@mysqli_real_connect($conn, $dbHost, $dbUser, $dbPass, $dbName, $dbPort)) {
    http_response_code(500);
    die('Koneksi database gagal. Silakan cek config/database.php atau environment JA_DB_* terlebih dahulu.');
}

mysqli_set_charset($conn, 'utf8mb4');
