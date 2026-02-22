<?php
/**
 * Read Sales API
 * Returns list of sales with pagination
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

    // Get parameters
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
    $date = isset($_GET['date']) ? sanitize($_GET['date']) : null;

    // Initialize sale object
    $sale = new Sale($db);

    // Get sales based on parameters
    if ($date) {
        $stmt = $sale->getByDateRange($date, $date);
    } else {
        $stmt = $sale->read($limit, $offset);
    }

    $sales = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $sales[] = $row;
    }

    if (count($sales) > 0) {
        jsonResponse(true, $sales, 'Sales retrieved successfully', HTTP_OK);
    } else {
        jsonResponse(true, [], 'No sales found', HTTP_OK);
    }

} catch (Exception $e) {
    error_log("Read sales API error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred while retrieving sales', HTTP_SERVER_ERROR);
}
?>