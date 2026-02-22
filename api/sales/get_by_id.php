<?php
/**
 * Get Sale by ID API
 * Returns detailed sale information including items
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

    // Validate required parameter
    if (!isset($_GET['id'])) {
        jsonResponse(false, null, 'Sale ID is required', HTTP_BAD_REQUEST);
    }

    $sale_id = (int)$_GET['id'];

    // Initialize sale object
    $sale = new Sale($db);
    $sale->sale_id = $sale_id;

    // Get sale details
    $sale_data = $sale->readOne();

    if ($sale_data) {
        jsonResponse(true, $sale_data, 'Sale retrieved successfully', HTTP_OK);
    } else {
        jsonResponse(false, null, 'Sale not found', HTTP_NOT_FOUND);
    }

} catch (Exception $e) {
    error_log("Get sale by ID API error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred', HTTP_SERVER_ERROR);
}
?>