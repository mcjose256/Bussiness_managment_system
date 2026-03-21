<?php
/**
 * Low Stock Products API
 * Returns products with stock below threshold
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");

// Include required files
require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../classes/Product.php';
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

    // Get threshold parameter (default from config)
    $threshold = isset($_GET['threshold']) ? (int) $_GET['threshold'] : getLowStockThreshold();

    // Initialize product object
    $product = new Product($db);

    // Get low stock products
    $stmt = $product->getLowStock($threshold);

    $products = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $products[] = $row;
    }

    jsonResponse(true, $products, 'Low stock products retrieved successfully', HTTP_OK);

} catch (Exception $e) {
    error_log("Low stock API error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred while retrieving low stock products', HTTP_SERVER_ERROR);
}
?>
