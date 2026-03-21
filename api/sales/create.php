<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../classes/Sale.php';
require_once '../../classes/Product.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

requireLogin();

try {
    $database = new Database();
    $db = $database->getConnection();

    if (!$db) { jsonResponse(false, null, 'Database connection failed', HTTP_SERVER_ERROR); }

    $data = json_decode(file_get_contents("php://input"));

    if (empty($data->items)) {
        jsonResponse(false, null, 'Sale must contain at least one item', HTTP_BAD_REQUEST);
    }

    $product = new Product($db);
    $preparedItems = [];
    $calculatedTotalAmount = 0;
    $calculatedTotalProfit = 0;

    foreach ($data->items as $item) {
        $product->product_id = intval($item->product_id);
        if (!$product->readOne()) {
            jsonResponse(false, null, 'Product ID ' . $item->product_id . ' not found', HTTP_NOT_FOUND);
        }

        // 1. RELAXED STOCK CHECK: Only check stock for physical products
        if ($product->product_type !== 'Service') {
            if ($product->stock_quantity < intval($item->quantity)) {
                jsonResponse(false, null, 'Insufficient stock for ' . $product->product_name, HTTP_BAD_REQUEST);
            }
        }

        // 2. BARGAINING LOGIC: Use the price sent from POS
        $actual_selling_price = floatval($item->selling_price);
        $cost_price = floatval($product->cost_price);
        $qty = intval($item->quantity);

        $item_total = $actual_selling_price * $qty;
        $item_profit = ($actual_selling_price - $cost_price) * $qty;

        $calculatedTotalAmount += $item_total;
        $calculatedTotalProfit += $item_profit;

        $preparedItems[] = [
            'product_id' => $product->product_id,
            'quantity' => $qty,
            'selling_price' => $actual_selling_price,
            'cost_price' => $cost_price,
            'profit_per_item' => ($actual_selling_price - $cost_price)
        ];
    }

    $sale = new Sale($db);
    $sale->cashier_id = getCurrentUserId();
    $sale->total_amount = $calculatedTotalAmount;
    $sale->total_profit = $calculatedTotalProfit;
    $sale->payment_method = sanitize($data->payment_method);
    $sale->customer_name = !empty($data->customer_name) ? sanitize($data->customer_name) : null;
    
    // Only admins can backdate or override sale timestamps.
    if (!empty($data->sale_date) && isAdmin()) {
        // Remove the 'T' from "2026-02-25T21:30"
        $cleanDate = str_replace('T', ' ', $data->sale_date);
        // Ensure seconds are included if missing
        if (strlen($cleanDate) <= 16) { $cleanDate .= ':00'; }
        $sale->sale_date = $cleanDate;
    } else {
        $sale->sale_date = date('Y-m-d H:i:s');
    }

    $sale->items = $preparedItems;

    // Create sale
    $result = $sale->create();

    if ($result['success']) {
        logActivity("Sale #" . $result['sale_id'] . " processed by User #" . $sale->cashier_id, 'info');
        jsonResponse(true, ['sale_id' => $result['sale_id']], 'Sale completed successfully', HTTP_CREATED);
    } else {
        jsonResponse(false, null, $result['message'], HTTP_SERVER_ERROR);
    }

} catch (Exception $e) {
    jsonResponse(false, null, 'Error: ' . $e->getMessage(), HTTP_SERVER_ERROR);
}
