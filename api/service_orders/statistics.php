<?php
/**
 * Service Orders Statistics API
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");

// Include required files
require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../classes/ServiceOrder.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

// Check if user is logged in
if (!isLoggedIn()) {
    jsonResponse(false, null, 'Unauthorized access', HTTP_UNAUTHORIZED);
}

try {
    // Get database connection
    $database = new Database();
    $db = $database->getConnection();

    if (!$db) {
        jsonResponse(false, null, 'Database connection failed', HTTP_SERVER_ERROR);
    }

    // Get date range (default to all time)
    $start_date = isset($_GET['start_date']) ? sanitize($_GET['start_date']) : '2000-01-01';
    $end_date = isset($_GET['end_date']) ? sanitize($_GET['end_date']) : date('Y-m-d');

    // Initialize service order object
    $serviceOrder = new ServiceOrder($db);

    // Get statistics
    $stats = $serviceOrder->getStatistics($start_date, $end_date);

    jsonResponse(true, $stats, 'Statistics retrieved successfully', HTTP_OK);

} catch (Exception $e) {
    error_log("Service order statistics API error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred', HTTP_SERVER_ERROR);
}
?>