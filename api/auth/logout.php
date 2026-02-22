<?php
/**
 * Logout API
 */

// 1. Load CONFIG first so SESSION_TIMEOUT is defined
require_once '../../config/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

// 2. Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 3. Clear all session data
$_SESSION = array();

// 4. Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 42000, '/');
}

// 5. Destroy the session
session_destroy();

// 6. REDIRECT to login page (don't just show JSON)
header("Location: ../../index.php?success=You have been logged out");
exit();