<?php
/**
 * Manual Stock Adjustment API
 */
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../classes/Product.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

requireAdmin();

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get posted data
    $data = json_decode(file_get_contents("php://input"));

    if (!isset($data->product_id) || !isset($data->quantity) || !isset($data->operation)) {
        jsonResponse(false, null, 'Incomplete data', 400);
    }

    $product = new Product($db);
    $product->product_id = intval($data->product_id);

    // Check if product exists
    if (!$product->readOne()) {
        jsonResponse(false, null, 'Product not found', 404);
    }

    $qty = intval($data->quantity);
    $operation = $data->operation; // 'add' or 'subtract'
    $notes = isset($data->notes) ? sanitize($data->notes) : 'Manual Adjustment';
    $user_id = $_SESSION['user_id'];

    // This calls the specific method in the class to handle the math and history
    if ($product->updateStock($qty, $operation, $notes, $user_id)) {
        jsonResponse(true, null, 'Stock adjusted successfully');
    } else {
        jsonResponse(false, null, 'Failed to update stock');
    }

} catch (Exception $e) {
    jsonResponse(false, null, 'System Error: ' . $e->getMessage(), 500);
}