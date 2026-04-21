<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/bootstrap.php';
}

// Generate CSRF token if it doesn't exist
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function verify_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || !is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        die("CSRF validation failed.");
    }
}
?>
