<?php
require_once __DIR__ . '/../config/database.php';
if (session_status() === PHP_SESSION_ACTIVE) {
    $_SESSION = [];
    session_unset();
    session_destroy();
}
redirect('index.php');
exit();
