<?php
/**
 * Read Products API
 * Returns list of all products/services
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

    // Initialize product object
    $product = new Product($db);

    // Get all products
    $stmt = $product->read();

    $products = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $products[] = $row;
    }

    jsonResponse(true, $products, 'Products retrieved successfully', HTTP_OK);

} catch (Exception $e) {
    error_log("Read products API error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred while retrieving products', HTTP_SERVER_ERROR);
}
?>