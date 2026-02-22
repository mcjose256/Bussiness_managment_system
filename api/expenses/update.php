<?php
/**
 * Update Expense API
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: PUT");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Include required files
require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../classes/Expense.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

// Check if user is logged in and is admin
requireAdmin();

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
    if (!isset($data->expense_id)) {
        jsonResponse(false, null, 'Expense ID is required', HTTP_BAD_REQUEST);
    }

    // Initialize expense object
    $expense = new Expense($db);
    $expense->expense_id = (int)$data->expense_id;

    // Check if expense exists
    if (!$expense->readOne()) {
        jsonResponse(false, null, 'Expense not found', HTTP_NOT_FOUND);
    }

    // Update properties if provided
    if (isset($data->description)) {
        $expense->description = sanitize($data->description);
    }
    if (isset($data->amount)) {
        $expense->amount = floatval($data->amount);
    }
    if (isset($data->category)) {
        $expense->category = sanitize($data->category);
    }
    if (isset($data->expense_date)) {
        $expense->expense_date = sanitize($data->expense_date);
    }

    // Update expense
    if ($expense->update()) {
        logActivity("Expense updated: ID " . $expense->expense_id, 'info');
        jsonResponse(true, null, 'Expense updated successfully', HTTP_OK);
    } else {
        jsonResponse(false, null, 'Failed to update expense', HTTP_SERVER_ERROR);
    }

} catch (Exception $e) {
    error_log("Update expense API error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred while updating expense', HTTP_SERVER_ERROR);
}
?>