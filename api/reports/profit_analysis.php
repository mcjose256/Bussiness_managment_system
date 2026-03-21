<?php
header("Content-Type: application/json");
require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../classes/Sale.php';
require_once '../../classes/Expense.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

requireAdmin();

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $start = $_GET['start_date'] ?? date('Y-m-01');
    $end = $_GET['end_date'] ?? date('Y-m-d');

    $sale = new Sale($db);
    $expense = new Expense($db);

    // 1. Get Sales Summary (Revenue and Gross Profit)
    $salesSummary = $sale->getSalesSummary($start, $end);
    
    // 2. Get Total Expenses
    $totalExpenses = $expense->getTotalExpenses($start, $end);

    // 3. Calculations
    $revenue = floatval($salesSummary['total_sales']);
    $grossProfit = floatval($salesSummary['total_profit']);
    $netProfit = $grossProfit - $totalExpenses;
    $margin = ($revenue > 0) ? ($netProfit / $revenue) * 100 : 0;

    // 4. Get Profit by Category (for the table)
    $query = "SELECT p.category, SUM(si.profit_per_item) as category_profit, SUM(si.selling_price * si.quantity_sold) as category_revenue
              FROM sale_items si
              JOIN products p ON si.product_id = p.product_id
              JOIN sales s ON si.sale_id = s.sale_id
              WHERE DATE(s.sale_date) BETWEEN ? AND ?";
    if (method_exists($sale, 'readOne')) {
        $checkStatus = $db->query("SHOW COLUMNS FROM sales LIKE 'status'")->fetch(PDO::FETCH_ASSOC);
        if ($checkStatus) {
            $query .= " AND s.status = 'Completed'";
        }
    }
    $query .= "
              GROUP BY p.category ORDER BY category_profit DESC";
    $stmt = $db->prepare($query);
    $stmt->execute([$start, $end]);
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    jsonResponse(true, [
        'summary' => [
            'revenue' => $revenue,
            'gross_profit' => $grossProfit,
            'total_expenses' => $totalExpenses,
            'net_profit' => $netProfit,
            'margin' => round($margin, 2)
        ],
        'categories' => $categories
    ], 'Profit analysis generated');

} catch (Exception $e) {
    jsonResponse(false, null, $e->getMessage(), 500);
}
