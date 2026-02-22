<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

// 1. Include files (ORDER MATTERS)
require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../classes/Product.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

requireAdmin();

try {
    $database = new Database();
    $db = $database->getConnection();
    if (!$db) { jsonResponse(false, null, 'Database connection failed', 500); }

    $data = json_decode(file_get_contents("php://input"));

    if (empty($data->product_name) || empty($data->selling_price)) {
        jsonResponse(false, null, 'Product name and selling price are required', 400);
    }

    $product = new Product($db);

    // Set properties
    $product->product_name = sanitize($data->product_name);
    $product->product_type = sanitize($data->product_type ?? 'Product');
    $product->category     = sanitize($data->category ?? 'General');
    $product->cost_price   = floatval($data->cost_price ?? 0);
    $product->selling_price = floatval($data->selling_price ?? 0);
    $product->stock_quantity = intval($data->stock_quantity ?? 0);
    $product->description  = sanitize($data->description ?? '');
    
    // Handle Barcode - Convert empty string to NULL
$barcode = (!empty($data->barcode) && trim($data->barcode) !== "") ? sanitize($data->barcode) : null;

// Check for duplicates ONLY if a barcode was actually provided
if ($barcode !== null && $product->barcodeExists($barcode)) {
    jsonResponse(false, null, 'Error: This barcode is already assigned to another product', 400);
}

$product->barcode = $barcode;
    // Save to Database
    if ($product->create()) {
        logActivity("Created new item: " . $product->product_name);
        jsonResponse(true, ['product_id' => $product->product_id], 'Product created successfully');
    } else {
        jsonResponse(false, null, 'Failed to save product to database');
    }

} catch (Exception $e) {
    jsonResponse(false, null, 'System Error: ' . $e->getMessage(), 500);
}