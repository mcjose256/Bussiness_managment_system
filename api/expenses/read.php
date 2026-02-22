<?php
/**
 * Read Expenses API
 * Returns list of expenses with optional date filter
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");

// Include required files
require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../classes/Expense.php';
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

    // Get parameters
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
    $date = isset($_GET['date']) ? sanitize($_GET['date']) : null;

    // Initialize expense object
    $expense = new Expense($db);

    // Get expenses based on parameters
    if ($date) {
        $stmt = $expense->getByDateRange($date, $date);
    } else {
        $stmt = $expense->read($limit, $offset);
    }

    $expenses = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $expenses[] = $row;
    }

    jsonResponse(true, $expenses, 'Expenses retrieved successfully', HTTP_OK);

} catch (Exception $e) {
    error_log("Read expenses API error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred while retrieving expenses', HTTP_SERVER_ERROR);
}
?>