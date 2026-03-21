<?php
/**
 * Delete User API (Soft Delete)
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Include required files
require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../classes/User.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

// Check if user is logged in and is admin
requireAdmin();

try {
    // Get database connection
    $database = new Database();
    $db = $database->getConnection();

    if (!$db) {
        jsonResponse(false, null, 'Database connection failed', HTTP_SERVER_ERROR);
    }

    // Get user ID from query parameter
    if (!isset($_GET['id'])) {
        jsonResponse(false, null, 'User ID is required', HTTP_BAD_REQUEST);
    }

    $user_id = intval($_GET['id']);

    // Prevent deleting yourself
    if ($user_id == getCurrentUserId()) {
        jsonResponse(false, null, 'You cannot delete your own account', HTTP_BAD_REQUEST);
    }

    // Initialize user object
    $user = new User($db);
    $user->user_id = $user_id;

    // Check if user exists
    if (!$user->readOne()) {
        jsonResponse(false, null, 'User not found', HTTP_NOT_FOUND);
    }

    if ($user->isProtectedDeveloper()) {
        jsonResponse(false, null, 'Protected system account cannot be deleted', HTTP_FORBIDDEN);
    }

    $username = $user->username;

    // Delete user (soft delete)
    if ($user->delete()) {
        logActivity("User deleted: " . $username . " (ID: " . $user_id . ")", 'warning');
        jsonResponse(true, null, 'User deleted successfully', HTTP_OK);
    } else {
        jsonResponse(false, null, 'Failed to delete user', HTTP_SERVER_ERROR);
    }

} catch (Exception $e) {
    error_log("Delete user API error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred while deleting user', HTTP_SERVER_ERROR);
}
?>
