<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, DELETE, POST"); // Added GET/POST for compatibility

require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../classes/Product.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

requireAdmin();

try {
    $database = new Database();
    $db = $database->getConnection();

    // Support both ?id=X and the DELETE method
    $product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

    if ($product_id <= 0) {
        jsonResponse(false, null, 'Valid Product ID is required', 400);
    }

    $product = new Product($db);
    $product->product_id = $product_id;

    // Check if it exists before deleting
    if (!$product->readOne()) {
        jsonResponse(false, null, 'Product not found', 404);
    }

    $name = $product->product_name;

    if ($product->delete()) {
        logActivity("Soft-deleted product: $name (ID: $product_id)");
        jsonResponse(true, null, 'Product removed successfully');
    } else {
        jsonResponse(false, null, 'Database error during deletion');
    }

} catch (Exception $e) {
    jsonResponse(false, null, 'System Error: ' . $e->getMessage(), 500);
}