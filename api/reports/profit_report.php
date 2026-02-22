<?php
/**
 * Profit Report API
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");

// Include required files
require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../classes/Sale.php';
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

    // Get date range (default to today)
    $start_date = isset($_GET['start_date']) ? sanitize($_GET['start_date']) : date('Y-m-d');
    $end_date = isset($_GET['end_date']) ? sanitize($_GET['end_date']) : date('Y-m-d');

    // Initialize objects
    $sale = new Sale($db);
    $expense = new Expense($db);

    // Get sales summary
    $sales_summary = $sale->getSalesSummary($start_date, $end_date);
    
    // Get expense summary
    $expense_summary = $expense->getExpenseSummary($start_date, $end_date);

    // Calculate net profit
    $gross_profit = floatval($sales_summary['total_profit'] ?? 0);
    $total_expenses = floatval($expense_summary['total_amount'] ?? 0);
    $net_profit = $gross_profit - $total_expenses;

    $report = [
        'total_sales' => floatval($sales_summary['total_sales'] ?? 0),
        'gross_profit' => $gross_profit,
        'total_expenses' => $total_expenses,
        'net_profit' => $net_profit,
        'profit_margin' => $sales_summary['total_sales'] > 0 ? 
            ($net_profit / floatval($sales_summary['total_sales'])) * 100 : 0,
        'transactions' => intval($sales_summary['total_transactions'] ?? 0),
        'expense_count' => intval($expense_summary['total_expenses'] ?? 0)
    ];

    jsonResponse(true, $report, 'Profit report retrieved successfully', HTTP_OK);

} catch (Exception $e) {
    error_log("Profit report API error: " . $e->getMessage());
    jsonResponse(false, null, 'An error occurred', HTTP_SERVER_ERROR);
}
?>