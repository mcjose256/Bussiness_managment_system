<?php
/**
 * Record Payment for Service Order API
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
    $required = ['service_order_id', 'amount', 'payment_method'];
    $missing = validateRequired((array)$data, $required);

    if (!empty($missing)) {
        jsonResponse(false, null, 'Missing required fields: ' . implode(', ', $missing), HTTP_BAD_REQUEST);
    }

    $order_id = intval($data->service_order_id);
    $amount = floatval($data->amount);
    $payment_method = sanitize($data->payment_method);
    $notes = isset($data->notes) ? sanitize($data->notes) : '';

    // Validate amount
    if ($amount <= 0) {
        jsonResponse(false, null, 'Payment amount must be greater than zero', HTTP_BAD_REQUEST);
    }

    // Validate payment method
    $valid_methods = ['Cash', 'Mobile Money', 'Card'];
    if (!in_array($payment_method, $valid_methods)) {
        jsonResponse(false, null, 'Invalid payment method', HTTP_BAD_REQUEST);
    }

    // Initialize service order object
    $serviceOrder = new ServiceOrder($db);
    $serviceOrder->service_order_id = $order_id;

    // Check if service order exists
    if (!$serviceOrder->readOne()) {
        jsonResponse(false, null, 'Service order not found', HTTP_NOT_FOUND);
    }

    // Check if payment amount exceeds balance due
    if ($amount > $serviceOrder->balance_due) {
        jsonResponse(false, null, 'Payment amount exceeds balance due (' . CURRENCY_SYMBOL . ' ' . number_format($serviceOrder->balance_due, 2) . ')', HTTP_BAD_REQUEST);
    }

    // Record payment
    $result = $serviceOrder->recordPayment($amount, $payment_method, getCurrentUserId(), $notes);

    if ($result['success']) {
        logActivity("Payment recorded for Service Order #" . $order_id . ": " . CURRENCY_SYMBOL . " " . number_format($amount, 2), 'info');
        jsonResponse(true, [
            'balance_due' => $result['balance_due']
        ], $result['message'], HTTP_OK);
    } else {
        jsonResponse(false, null, $result['message'], HTTP_SERVER_ERROR);
    }

} catch (Exception $e) {
    error_log("Record payment API error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred while recording payment', HTTP_SERVER_ERROR);
}
?>