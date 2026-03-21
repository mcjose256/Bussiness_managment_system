<?php
/**
 * Update User API
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: PUT");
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

    // Get posted data
    $data = json_decode(file_get_contents("php://input"));

    // Validate required fields
    if (!isset($data->user_id)) {
        jsonResponse(false, null, 'User ID is required', HTTP_BAD_REQUEST);
    }

    // Initialize user object
    $user = new User($db);
    $user->user_id = intval($data->user_id);

    // Check if user exists
    if (!$user->readOne()) {
        jsonResponse(false, null, 'User not found', HTTP_NOT_FOUND);
    }

    if ($user->isProtectedDeveloper() && !isDeveloper()) {
        jsonResponse(false, null, 'Protected system account cannot be modified', HTTP_FORBIDDEN);
    }

    // Update properties if provided
    if (isset($data->name)) {
        $user->name = sanitize($data->name);
    }
    if (isset($data->username)) {
        if (isDeveloperUsername($data->username) && !isDeveloper()) {
            jsonResponse(false, null, 'That username is reserved', HTTP_FORBIDDEN);
        }
        // Check if new username already exists (excluding current user)
        if ($user->usernameExists($data->username, $user->user_id)) {
            jsonResponse(false, null, 'Username already exists', HTTP_BAD_REQUEST);
        }
        $user->username = sanitize($data->username);
    }
    if (isset($data->role)) {
        $role = sanitize($data->role);
        if (!in_array($role, ['Admin', 'Cashier'])) {
            jsonResponse(false, null, 'Invalid role. Must be Admin or Cashier', HTTP_BAD_REQUEST);
        }
        $user->role = $role;
    }
    if (isset($data->is_active)) {
        $user->is_active = intval($data->is_active);
    }

    // Update user
    if ($user->update()) {
        logActivity("User updated: " . $user->username . " (ID: " . $user->user_id . ")", 'info');
        jsonResponse(true, null, 'User updated successfully', HTTP_OK);
    } else {
        jsonResponse(false, null, 'Failed to update user', HTTP_SERVER_ERROR);
    }

} catch (Exception $e) {
    error_log("Update user API error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred while updating user', HTTP_SERVER_ERROR);
}
?>
