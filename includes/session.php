<?php
/**
 * Session Management
 * Joetech Business System
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

/**
 * Check if user is admin
 * @return bool
 */
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'Admin';
}

/**
 * Check if user is cashier
 * @return bool
 */
function isCashier() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'Cashier';
}

/**
 * Check if current user has developer privileges
 * @return bool
 */
function isDeveloper() {
    $username = $_SESSION['username'] ?? null;
    return $username !== null && in_array($username, DEVELOPER_USERNAMES, true);
}

/**
 * Check if a username belongs to the protected developer list
 * @param string|null $username
 * @return bool
 */
function isDeveloperUsername($username) {
    return $username !== null && in_array($username, DEVELOPER_USERNAMES, true);
}

/**
 * Get current user ID
 * @return int|null
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current username
 * @return string|null
 */
function getCurrentUsername() {
    return $_SESSION['username'] ?? null;
}

/**
 * Get current user role
 * @return string|null
 */
function getCurrentUserRole() {
    return $_SESSION['role'] ?? null;
}

/**
 * Require login - redirect if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'index.php?error=Please login first');
        exit();
    }
}

/**
 * Require admin role
 */
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ' . BASE_URL . 'index.php?error=Access denied');
        exit();
    }
}

/**
 * Require developer privileges
 */
function requireDeveloper() {
    requireAdmin();
    if (!isDeveloper()) {
        header('Location: ' . BASE_URL . 'admin/dashboard.php?error=Developer access required');
        exit();
    }
}

/**
 * Set session data after successful login
 * @param array $user
 */
function setUserSession($user) {
    regenerateSession();
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['name'] = $user['name'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['login_time'] = time();
    $_SESSION['last_activity'] = time();
}

/**
 * Destroy user session
 */
function destroyUserSession() {
    session_unset();
    session_destroy();
}

/**
 * Check session timeout
 * @return bool
 */
function checkSessionTimeout() {
    if (isset($_SESSION['last_activity'])) {
        $elapsed = time() - $_SESSION['last_activity'];
        if ($elapsed > SESSION_TIMEOUT) {
            destroyUserSession();
            return true;
        }
    }
    $_SESSION['last_activity'] = time();
    return false;
}

/**
 * Regenerate session ID for security
 */
function regenerateSession() {
    session_regenerate_id(true);
}

// Auto-check session timeout
if (isLoggedIn()) {
    if (checkSessionTimeout()) {
        header('Location: ' . BASE_URL . 'index.php?error=Session expired');
        exit();
    }
}
?>
