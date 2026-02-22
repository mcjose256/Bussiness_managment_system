<?php
/**
 * Read Service Orders API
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

    // Get parameters
    $status = isset($_GET['status']) ? sanitize($_GET['status']) : null;

    // Initialize service order object
    $serviceOrder = new ServiceOrder($db);

    // Get service orders
    if ($status && $status !== 'all') {
        $stmt = $serviceOrder->getByStatus($status);
    } else {
        $stmt = $serviceOrder->read();
    }

    $orders = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $orders[] = $row;
    }

    jsonResponse(true, $orders, 'Service orders retrieved successfully', HTTP_OK);

} catch (Exception $e) {
    error_log("Read service orders API error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred while retrieving service orders', HTTP_SERVER_ERROR);
}
?>