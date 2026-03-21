<?php
/**
 * Change Password API
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Include required files
require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../classes/User.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

// Check if user is logged in
requireLogin();

try {
    // Get database connection
    $database = new Database();
    $db = $database->getConnection();

    if (!$db) {
        jsonResponse(false, null, 'Database connection failed', HTTP_SERVER_ERROR);
    }

    // Get posted data
    $data = json_decode(file_get_contents("php://input"));

    // Validate required fields
    if (!isset($data->user_id) || !isset($data->new_password)) {
        jsonResponse(false, null, 'User ID and new password are required', HTTP_BAD_REQUEST);
    }

    $user_id = intval($data->user_id);
    $new_password = $data->new_password;

    // Validate password length
    if (strlen($new_password) < 6) {
        jsonResponse(false, null, 'Password must be at least 6 characters long', HTTP_BAD_REQUEST);
    }

    // Check permission: Admin can change any password, others only their own
    if (!isAdmin() && $user_id != getCurrentUserId()) {
        jsonResponse(false, null, 'You can only change your own password', HTTP_FORBIDDEN);
    }

    // Initialize user object
    $user = new User($db);
    $user->user_id = $user_id;

    // Check if user exists
    if (!$user->readOne()) {
        jsonResponse(false, null, 'User not found', HTTP_NOT_FOUND);
    }

    if ($user->isProtectedDeveloper() && !isDeveloper()) {
        jsonResponse(false, null, 'Protected system account cannot be modified', HTTP_FORBIDDEN);
    }

    // Change password
    if ($user->changePassword($new_password)) {
        logActivity("Password changed for user ID: " . $user_id, 'info');
        jsonResponse(true, null, 'Password changed successfully', HTTP_OK);
    } else {
        jsonResponse(false, null, 'Failed to change password', HTTP_SERVER_ERROR);
    }

} catch (Exception $e) {
    error_log("Change password API error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred while changing password', HTTP_SERVER_ERROR);
}
?>
