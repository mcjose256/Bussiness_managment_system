<?php
/**
 * Update Service Order API
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: PUT");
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
    if (!isset($data->service_order_id)) {
        jsonResponse(false, null, 'Service order ID is required', HTTP_BAD_REQUEST);
    }

    // Initialize service order object
    $serviceOrder = new ServiceOrder($db);
    $serviceOrder->service_order_id = intval($data->service_order_id);

    // Check if service order exists
    if (!$serviceOrder->readOne()) {
        jsonResponse(false, null, 'Service order not found', HTTP_NOT_FOUND);
    }

    // Update properties if provided
    if (isset($data->product_id)) {
        $serviceOrder->product_id = intval($data->product_id);
    }
    if (isset($data->client_name)) {
        $serviceOrder->client_name = sanitize($data->client_name);
    }
    if (isset($data->client_phone)) {
        $serviceOrder->client_phone = sanitize($data->client_phone);
    }
    if (isset($data->client_email)) {
        $serviceOrder->client_email = sanitize($data->client_email);
    }
    if (isset($data->order_details)) {
        $serviceOrder->order_details = sanitize($data->order_details);
    }
    if (isset($data->order_status)) {
        $serviceOrder->order_status = sanitize($data->order_status);
    }
    if (isset($data->total_amount)) {
        $serviceOrder->total_amount = floatval($data->total_amount);
    }
    if (isset($data->cost_price)) {
        $serviceOrder->cost_price = floatval($data->cost_price);
    }
    if (isset($data->profit)) {
        $serviceOrder->profit = floatval($data->profit);
    }
    if (isset($data->assigned_to)) {
        $serviceOrder->assigned_to = $data->assigned_to ? intval($data->assigned_to) : null;
    }
    if (isset($data->start_date)) {
        $serviceOrder->start_date = $data->start_date;
    }
    if (isset($data->due_date)) {
        $serviceOrder->due_date = $data->due_date;
    }
    if (isset($data->completion_date)) {
        $serviceOrder->completion_date = $data->completion_date;
    }

    // Update service order
    if ($serviceOrder->update()) {
        logActivity("Service order updated: Order #" . $serviceOrder->service_order_id, 'info');
        jsonResponse(true, null, 'Service order updated successfully', HTTP_OK);
    } else {
        jsonResponse(false, null, 'Failed to update service order', HTTP_SERVER_ERROR);
    }

} catch (Exception $e) {
    error_log("Update service order API error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred while updating service order', HTTP_SERVER_ERROR);
}
?>