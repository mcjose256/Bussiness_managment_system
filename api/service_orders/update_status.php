<?php
/**
 * Update Service Order Status API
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
    if (!isset($data->service_order_id) || !isset($data->status)) {
        jsonResponse(false, null, 'Service order ID and status are required', HTTP_BAD_REQUEST);
    }

    $order_id = intval($data->service_order_id);
    $status = sanitize($data->status);

    // Validate status
    $valid_statuses = ['Pending', 'In Progress', 'Review', 'Completed', 'Cancelled'];
    if (!in_array($status, $valid_statuses)) {
        jsonResponse(false, null, 'Invalid status', HTTP_BAD_REQUEST);
    }

    // Initialize service order object
    $serviceOrder = new ServiceOrder($db);
    $serviceOrder->service_order_id = $order_id;

    // Check if service order exists
    if (!$serviceOrder->readOne()) {
        jsonResponse(false, null, 'Service order not found', HTTP_NOT_FOUND);
    }

    // Update status
    if ($serviceOrder->updateStatus($status)) {
        logActivity("Service order status updated: Order #" . $order_id . " -> " . $status, 'info');
        jsonResponse(true, null, 'Status updated successfully', HTTP_OK);
    } else {
        jsonResponse(false, null, 'Failed to update status', HTTP_SERVER_ERROR);
    }

} catch (Exception $e) {
    error_log("Update status API error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred', HTTP_SERVER_ERROR);
}
?>