<?php
/**
 * Create User API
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
    $required = ['name', 'username', 'password', 'role'];
    $missing = validateRequired((array)$data, $required);

    if (!empty($missing)) {
        jsonResponse(false, null, 'Missing required fields: ' . implode(', ', $missing), HTTP_BAD_REQUEST);
    }

    // Validate password length
    if (strlen($data->password) < 6) {
        jsonResponse(false, null, 'Password must be at least 6 characters long', HTTP_BAD_REQUEST);
    }

    // Initialize user object
    $user = new User($db);

    // Check if username already exists
    if ($user->usernameExists($data->username)) {
        jsonResponse(false, null, 'Username already exists', HTTP_BAD_REQUEST);
    }

    if (isDeveloperUsername($data->username ?? null) && !isDeveloper()) {
        jsonResponse(false, null, 'That username is reserved', HTTP_FORBIDDEN);
    }

    // Set user properties
    $user->name = sanitize($data->name);
    $user->username = sanitize($data->username);
    $user->password = $data->password; // Will be hashed in the class
    $user->role = sanitize($data->role);

    // Validate role
    if (!in_array($user->role, ['Admin', 'Cashier'])) {
        jsonResponse(false, null, 'Invalid role. Must be Admin or Cashier', HTTP_BAD_REQUEST);
    }

    // Create user
    if ($user->create()) {
        logActivity("User created: " . $user->username . " (ID: " . $user->user_id . ")", 'info');
        jsonResponse(true, ['user_id' => $user->user_id], 'User created successfully', HTTP_CREATED);
    } else {
        jsonResponse(false, null, 'Failed to create user', HTTP_SERVER_ERROR);
    }

} catch (Exception $e) {
    error_log("Create user API error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred while creating user', HTTP_SERVER_ERROR);
}
?>
