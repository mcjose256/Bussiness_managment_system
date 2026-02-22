<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: PUT, POST"); // Added POST for compatibility

require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../classes/Product.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

requireAdmin();

try {
    $database = new Database();
    $db = $database->getConnection();
    if (!$db) { jsonResponse(false, null, 'Database connection failed', 500); }

    // Get posted data
    $data = json_decode(file_get_contents("php://input"));

    if (!isset($data->product_id)) {
        jsonResponse(false, null, 'Product ID is required', 400);
    }

    $product = new Product($db);
    $product->product_id = intval($data->product_id);

    // Load existing data first
    if (!$product->readOne()) {
        jsonResponse(false, null, 'Product not found', 404);
    }

    // Update properties with new data from the form
    if (isset($data->product_name)) $product->product_name = sanitize($data->product_name);
    if (isset($data->product_type)) $product->product_type = sanitize($data->product_type);
    if (isset($data->category))     $product->category = sanitize($data->category);
    if (isset($data->cost_price))   $product->cost_price = floatval($data->cost_price);
    if (isset($data->selling_price))$product->selling_price = floatval($data->selling_price);
    if (isset($data->stock_quantity)) $product->stock_quantity = intval($data->stock_quantity);
    if (isset($data->description))  $product->description = sanitize($data->description);

    // Handle barcode uniqueness
    if (isset($data->barcode) && !empty($data->barcode)) {
        $clean_barcode = sanitize($data->barcode);
        if ($product->barcodeExists($clean_barcode, $product->product_id)) {
            jsonResponse(false, null, 'Error: This barcode is already assigned to another product', 400);
        }
        $product->barcode = $clean_barcode;
    }

    // Business Logic: Prevent selling for less than cost (unless it's a service with 0 cost)
    if ($product->product_type === 'Product' && $product->selling_price < $product->cost_price) {
        jsonResponse(false, null, 'Selling price cannot be lower than cost price', 400);
    }

    // Save to Database
    if ($product->update()) {
        logActivity("Updated Item: " . $product->product_name);
        jsonResponse(true, null, 'Product updated successfully');
    } else {
        jsonResponse(false, null, 'Database update failed');
    }

} catch (Exception $e) {
    jsonResponse(false, null, 'System Error: ' . $e->getMessage(), 500);
}