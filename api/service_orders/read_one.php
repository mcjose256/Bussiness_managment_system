<?php
/**
 * Read Single Service Order API
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");

// Include required files
require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../classes/ServiceOrder.php';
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

    // Validate required parameter
    if (!isset($_GET['id'])) {
        jsonResponse(false, null, 'Service order ID is required', HTTP_BAD_REQUEST);
    }

    $order_id = intval($_GET['id']);

    // Initialize service order object
    $serviceOrder = new ServiceOrder($db);
    $serviceOrder->service_order_id = $order_id;

    // Get service order details
    if ($serviceOrder->readOne()) {
        // Get payments
        $payments_stmt = $serviceOrder->getPayments();
        $payments = [];
        while ($row = $payments_stmt->fetch(PDO::FETCH_ASSOC)) {
            $payments[] = $row;
        }

        $order_data = [
            'service_order_id' => $serviceOrder->service_order_id,
            'product_id' => $serviceOrder->product_id,
            'client_name' => $serviceOrder->client_name,
            'client_phone' => $serviceOrder->client_phone,
            'client_email' => $serviceOrder->client_email,
            'order_details' => $serviceOrder->order_details,
            'order_status' => $serviceOrder->order_status,
            'deposit_amount' => $serviceOrder->deposit_amount,
            'total_amount' => $serviceOrder->total_amount,
            'balance_due' => $serviceOrder->balance_due,
            'cost_price' => $serviceOrder->cost_price,
            'profit' => $serviceOrder->profit,
            'assigned_to' => $serviceOrder->assigned_to,
            'start_date' => $serviceOrder->start_date,
            'due_date' => $serviceOrder->due_date,
            'completion_date' => $serviceOrder->completion_date,
            'payment_status' => $serviceOrder->payment_status,
            'created_by' => $serviceOrder->created_by,
            'created_at' => $serviceOrder->created_at,
            'updated_at' => $serviceOrder->updated_at,
            'payments' => $payments
        ];

        jsonResponse(true, $order_data, 'Service order retrieved successfully', HTTP_OK);
    } else {
        jsonResponse(false, null, 'Service order not found', HTTP_NOT_FOUND);
    }

} catch (Exception $e) {
    error_log("Read service order API error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred', HTTP_SERVER_ERROR);
}
?>