<?php
/**
 * Create Expense API
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Include required files
require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../classes/Expense.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

// Check if user is logged in and is admin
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
    $required = ['description', 'amount', 'expense_date'];
    $missing = validateRequired((array)$data, $required);

    if (!empty($missing)) {
        jsonResponse(false, null, 'Missing required fields: ' . implode(', ', $missing), HTTP_BAD_REQUEST);
    }

    // Initialize expense object
    $expense = new Expense($db);

    // Set expense properties
    $expense->description = sanitize($data->description);
    $expense->amount = floatval($data->amount);
    $expense->category = isset($data->category) ? sanitize($data->category) : null;
    $expense->expense_date = sanitize($data->expense_date);
    $expense->recorded_by = getCurrentUserId();

    // Create expense
    if ($expense->create()) {
        logActivity("Expense created: " . $expense->description, 'info');
        jsonResponse(true, ['expense_id' => $expense->expense_id], 'Expense created successfully', HTTP_CREATED);
    } else {
        jsonResponse(false, null, 'Failed to create expense', HTTP_SERVER_ERROR);
    }

} catch (Exception $e) {
    error_log("Create expense API error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred while creating expense', HTTP_SERVER_ERROR);
}
?>