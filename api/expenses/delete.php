<?php
/**
 * Delete Expense API
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: DELETE");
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

    // Get expense ID from query parameter
    if (!isset($_GET['id'])) {
        jsonResponse(false, null, 'Expense ID is required', HTTP_BAD_REQUEST);
    }

    $expense_id = (int)$_GET['id'];

    // Initialize expense object
    $expense = new Expense($db);
    $expense->expense_id = $expense_id;

    // Check if expense exists
    if (!$expense->readOne()) {
        jsonResponse(false, null, 'Expense not found', HTTP_NOT_FOUND);
    }

    // Delete expense
    if ($expense->delete()) {
        logActivity("Expense deleted: ID " . $expense_id, 'info');
        jsonResponse(true, null, 'Expense deleted successfully', HTTP_OK);
    } else {
        jsonResponse(false, null, 'Failed to delete expense', HTTP_SERVER_ERROR);
    }

} catch (Exception $e) {
    error_log("Delete expense API error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred while deleting expense', HTTP_SERVER_ERROR);
}
?>