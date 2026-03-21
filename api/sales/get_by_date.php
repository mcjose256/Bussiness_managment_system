<?php
header("Content-Type: application/json");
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

    $start = $_GET['start_date'] ?? date('Y-m-01');
    $end = $_GET['end_date'] ?? date('Y-m-d');

    // We use the read method from the Sale class
    $include_voided = isset($_GET['include_voided']) ? filter_var($_GET['include_voided'], FILTER_VALIDATE_BOOLEAN) : true;
    $stmt = $sale->read(100, 0, $start, $end, $include_voided);
    $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

    jsonResponse(true, $sales, 'Sales retrieved');
} catch (Exception $e) {
    jsonResponse(false, null, $e->getMessage(), 500);
}
