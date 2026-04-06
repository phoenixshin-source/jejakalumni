<?php
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('ja_set_flash')) {
    function ja_set_flash(string $key, $value): void {
        $_SESSION['_ja_flash'][$key] = $value;
    }
}

if (!function_exists('ja_get_flash')) {
    function ja_get_flash(string $key, $default = null) {
        if (!isset($_SESSION['_ja_flash'][$key])) {
            return $default;
        }
        $value = $_SESSION['_ja_flash'][$key];
        unset($_SESSION['_ja_flash'][$key]);
        if (empty($_SESSION['_ja_flash'])) {
            unset($_SESSION['_ja_flash']);
        }
        return $value;
    }
}

if (!function_exists('ja_table_exists')) {
    function ja_table_exists(mysqli $conn, string $table): bool {
        $table = mysqli_real_escape_string($conn, $table);
        $result = mysqli_query($conn, "SHOW TABLES LIKE '{$table}'");
        return $result instanceof mysqli_result && mysqli_num_rows($result) > 0;
    }
}

if (!function_exists('ja_get_table_columns')) {
    function ja_get_table_columns(mysqli $conn, string $table): array {
        static $cache = [];
        if (isset($cache[$table])) {
            return $cache[$table];
        }
        $columns = [];
        $table = mysqli_real_escape_string($conn, $table);
        $result = mysqli_query($conn, "SHOW COLUMNS FROM `{$table}`");
        if ($result instanceof mysqli_result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $columns[$row['Field']] = true;
            }
        }
        $cache[$table] = $columns;
        return $columns;
    }
}

if (!function_exists('ja_column_exists')) {
    function ja_column_exists(mysqli $conn, string $table, string $column): bool {
        $columns = ja_get_table_columns($conn, $table);
        return isset($columns[$column]);
    }
}

if (!function_exists('ja_identity_column')) {
    function ja_identity_column(mysqli $conn, string $table): string {
        if ($table === 'guru') {
            return ja_column_exists($conn, 'guru', 'id_guru') ? 'id_guru' : 'nik';
        }
        return ja_column_exists($conn, 'alumni', 'nis') ? 'nis' : 'nik';
    }
}

if (!function_exists('ja_visibility_public_clause')) {
    function ja_visibility_public_clause(mysqli $conn, string $alias = 'dp'): string {
        return ja_column_exists($conn, 'data_pribadi', 'visibility_public') ? " AND {$alias}.visibility_public = 1" : '';
    }
}

if (!function_exists('isLoggedIn')) {
    function isLoggedIn(): bool {
        return isset($_SESSION['user_id'], $_SESSION['user_type']);
    }
}

if (!function_exists('isGuru')) {
    function isGuru(): bool {
        return isLoggedIn() && $_SESSION['user_type'] === 'guru';
    }
}

if (!function_exists('isAlumni')) {
    function isAlumni(): bool {
        return isLoggedIn() && $_SESSION['user_type'] === 'alumni';
    }
}

if (!function_exists('requireLogin')) {
    function requireLogin(): void {
        if (!isLoggedIn()) {
            redirect('auth/login.php');
            exit();
        }
    }
}

if (!function_exists('requireGuru')) {
    function requireGuru(): void {
        requireLogin();
        if (!isGuru()) {
            redirect('index.php');
            exit();
        }
    }
}

if (!function_exists('requireAlumni')) {
    function requireAlumni(): void {
        requireLogin();
        if (!isAlumni()) {
            redirect('index.php');
            exit();
        }
    }
}

if (!function_exists('getCurrentUser')) {
    function getCurrentUser(mysqli $conn): ?array {
        if (!isLoggedIn()) {
            return null;
        }
        $userId = (int) $_SESSION['user_id'];
        $table = isGuru() ? 'guru' : 'alumni';
        $identityColumn = ja_identity_column($conn, $table);
        $query = "SELECT id, {$identityColumn} AS identity_code FROM {$table} WHERE id = ? LIMIT 1";
        $stmt = mysqli_prepare($conn, $query);
        if (!$stmt) {
            return null;
        }
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        return $result ? mysqli_fetch_assoc($result) : null;
    }
}
