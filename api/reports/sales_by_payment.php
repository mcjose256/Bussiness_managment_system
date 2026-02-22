<?php
/**
 * Sales by Payment Method Report API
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

    // Get date range (default to today)
    $start_date = isset($_GET['start_date']) ? sanitize($_GET['start_date']) : date('Y-m-d');
    $end_date = isset($_GET['end_date']) ? sanitize($_GET['end_date']) : date('Y-m-d');

    // Initialize sale object
    $sale = new Sale($db);

    // Get sales by payment method
    $stmt = $sale->getByPaymentMethod($start_date, $end_date);

    $report = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $report[] = $row;
    }

    jsonResponse(true, $report, 'Payment method report retrieved successfully', HTTP_OK);

} catch (Exception $e) {
    error_log("Sales by payment API error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred', HTTP_SERVER_ERROR);
}
?>