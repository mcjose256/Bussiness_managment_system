<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");

require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../classes/Sale.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

if (!isLoggedIn()) { jsonResponse(false, null, 'Unauthorized', 401); }

try {
    $database = new Database();
    $db = $database->getConnection();

    // GET parameters: handles both single date or range
    $start = isset($_GET['start_date']) ? sanitize($_GET['start_date']) : (isset($_GET['date']) ? sanitize($_GET['date']) : date('Y-m-d'));
    $end = isset($_GET['end_date']) ? sanitize($_GET['end_date']) : $start;

    $sale = new Sale($db);
    $summary = $sale->getSalesSummary($start, $end);

    // If database returns NULLs for an empty period, force them to 0
    if ($summary) {
        $summary['total_transactions'] = $summary['total_transactions'] ?? 0;
        $summary['total_sales'] = $summary['total_sales'] ?? 0;
        $summary['total_profit'] = $summary['total_profit'] ?? 0;
        jsonResponse(true, $summary, 'Report retrieved successfully');
    } else {
        jsonResponse(false, null, 'Could not generate report');
    }

} catch (Exception $e) {
    jsonResponse(false, null, $e->getMessage(), 500);
}
?>