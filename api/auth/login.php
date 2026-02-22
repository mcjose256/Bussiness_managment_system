<?php
/**
 * Login API
 * Authenticates user and creates session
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

// Get posted data
$data = json_decode(file_get_contents("php://input"));

// Check if data is valid
if (!isset($data->username) || !isset($data->password)) {
    jsonResponse(false, null, 'Username and password are required', HTTP_BAD_REQUEST);
}

// Validate required fields
$username = sanitize($data->username);
$password = $data->password;

if (empty($username) || empty($password)) {
    jsonResponse(false, null, 'Username and password cannot be empty', HTTP_BAD_REQUEST);
}

try {
    // Get database connection
    $database = new Database();
    $db = $database->getConnection();

    if (!$db) {
        jsonResponse(false, null, 'Database connection failed', HTTP_SERVER_ERROR);
    }

    // Initialize user object
    $user = new User($db);

    // Attempt login
    $result = $user->login($username, $password);

    if ($result) {
        // Set session data
        setUserSession($result);

        // Log activity
        logActivity("User logged in: " . $username, 'info');

        // Return success response
        jsonResponse(true, [
            'user_id' => $result['user_id'],
            'name' => $result['name'],
            'username' => $result['username'],
            'role' => $result['role']
        ], 'Login successful', HTTP_OK);
    } else {
        // Log failed attempt
        logActivity("Failed login attempt for username: " . $username, 'warning');

        jsonResponse(false, null, 'Invalid username or password', HTTP_UNAUTHORIZED);
    }

} catch (Exception $e) {
    error_log("Login error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred during login', HTTP_SERVER_ERROR);
}
?>