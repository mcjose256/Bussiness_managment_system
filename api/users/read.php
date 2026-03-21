<?php
/**
 * Read Users API
 * Returns list of all users
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");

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

    // Initialize user object
    $user = new User($db);

    // Get all users
    $stmt = $user->read(isDeveloper());

    $users = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $users[] = $row;
    }

    jsonResponse(true, $users, 'Users retrieved successfully', HTTP_OK);

} catch (Exception $e) {
    error_log("Read users API error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred while retrieving users', HTTP_SERVER_ERROR);
}
?>
