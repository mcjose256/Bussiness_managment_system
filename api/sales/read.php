<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../classes/Sale.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

requireLogin();

try {
    $database = new Database();
    $db = $database->getConnection();
    $sale = new Sale($db);

    // Get filters from URL (for the filter button to work)
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 100;
    $start_date = $_GET['start_date'] ?? null;
    $end_date = $_GET['end_date'] ?? null;

    $include_voided = isset($_GET['include_voided']) ? filter_var($_GET['include_voided'], FILTER_VALIDATE_BOOLEAN) : false;
    $stmt = $sale->read($limit, 0, $start_date, $end_date, $include_voided);
    
    // Fetch all records as an associative array
    $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Even if $sales is empty, it will be [] which is valid for JavaScript
    jsonResponse(true, $sales, 'Sales retrieved successfully');

} catch (Exception $e) {
    // If the table is missing or query fails, send a proper error
    jsonResponse(false, null, 'Database Error: ' . $e->getMessage(), 500);
}
