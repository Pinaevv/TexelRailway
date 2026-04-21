<?php
require_once __DIR__ . '/bootstrap.php';

// Open login modal on the main page (used as a safe fallback when JS is unavailable).
$_SESSION['open_auth_modal'] = 'login';
header('Location: index.php');
exit;

