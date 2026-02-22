<?php
/**
 * Create Service Order API
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Include required files
require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../classes/ServiceOrder.php';
require_once '../../classes/Product.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

// Check if user is logged in
requireLogin();

try {
    // Get database connection
    $database = new Database();
    $db = $database->getConnection();

    if (!$db) {
        jsonResponse(false, null, 'Database connection failed', HTTP_SERVER_ERROR);
    }

    // Get posted data
    $data = json_decode(file_get_contents("php://input"));

    // Validate required fields
    $required = ['product_id', 'client_name', 'client_phone', 'order_details', 'total_amount'];
    $missing = validateRequired((array)$data, $required);

    if (!empty($missing)) {
        jsonResponse(false, null, 'Missing required fields: ' . implode(', ', $missing), HTTP_BAD_REQUEST);
    }

    // Get product/service details to get cost price
    $product = new Product($db);
    $product->product_id = intval($data->product_id);
    
    if (!$product->readOne()) {
        jsonResponse(false, null, 'Service not found', HTTP_NOT_FOUND);
    }

    // Initialize service order object
    $serviceOrder = new ServiceOrder($db);

    // Set service order properties
    $serviceOrder->product_id = intval($data->product_id);
    $serviceOrder->client_name = sanitize($data->client_name);
    $serviceOrder->client_phone = sanitize($data->client_phone);
    $serviceOrder->client_email = isset($data->client_email) ? sanitize($data->client_email) : null;
    $serviceOrder->order_details = sanitize($data->order_details);
    $serviceOrder->total_amount = floatval($data->total_amount);
    $serviceOrder->deposit_amount = isset($data->deposit_amount) ? floatval($data->deposit_amount) : 0;
    $serviceOrder->cost_price = floatval($product->cost_price);
    $serviceOrder->profit = $serviceOrder->total_amount - $serviceOrder->cost_price;
    $serviceOrder->assigned_to = isset($data->assigned_to) ? intval($data->assigned_to) : null;
    $serviceOrder->start_date = isset($data->start_date) ? $data->start_date : null;
    $serviceOrder->due_date = isset($data->due_date) ? $data->due_date : null;
    $serviceOrder->created_by = getCurrentUserId();

    // Validate total amount
    if ($serviceOrder->total_amount <= 0) {
        jsonResponse(false, null, 'Total amount must be greater than zero', HTTP_BAD_REQUEST);
    }

    // Validate deposit amount
    if ($serviceOrder->deposit_amount < 0) {
        jsonResponse(false, null, 'Deposit amount cannot be negative', HTTP_BAD_REQUEST);
    }

    if ($serviceOrder->deposit_amount > $serviceOrder->total_amount) {
        jsonResponse(false, null, 'Deposit amount cannot exceed total amount', HTTP_BAD_REQUEST);
    }

    // Create service order
    if ($serviceOrder->create()) {
        logActivity("Service order created: Order #" . $serviceOrder->service_order_id . " for " . $serviceOrder->client_name, 'info');
        jsonResponse(true, [
            'service_order_id' => $serviceOrder->service_order_id,
            'balance_due' => $serviceOrder->total_amount - $serviceOrder->deposit_amount
        ], 'Service order created successfully', HTTP_CREATED);
    } else {
        jsonResponse(false, null, 'Failed to create service order', HTTP_SERVER_ERROR);
    }

} catch (Exception $e) {
    error_log("Create service order API error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred while creating service order', HTTP_SERVER_ERROR);
}
?>