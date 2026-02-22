<?php
/**
 * Get Sales by Date Range API
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");

// Include required files
require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../classes/Sale.php';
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

    // Validate required parameters
    if (!isset($_GET['start_date']) || !isset($_GET['end_date'])) {
        jsonResponse(false, null, 'Start date and end date are required', HTTP_BAD_REQUEST);
    }

    $start_date = sanitize($_GET['start_date']);
    $end_date = sanitize($_GET['end_date']);

    // Initialize sale object
    $sale = new Sale($db);

    // Get sales by date range
    $stmt = $sale->getByDateRange($start_date, $end_date);

    $sales = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $sales[] = $row;
    }

    jsonResponse(true, $sales, 'Sales retrieved successfully', HTTP_OK);

} catch (Exception $e) {
    error_log("Get sales by date API error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred', HTTP_SERVER_ERROR);
}
?>