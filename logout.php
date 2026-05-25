<?php
require_once __DIR__ . '/inc/config.php';

// Ensure session started
if (session_status() == PHP_SESSION_NONE) session_start();

// Clear all session variables
$_SESSION = [];

// If session uses cookies, clear the cookie
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}

// Destroy the session
session_destroy();

// Redirect to login with message
redirect('login.php?msg=' . urlencode('Berhasil logout'));

?>
