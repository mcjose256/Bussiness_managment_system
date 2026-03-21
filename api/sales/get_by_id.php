<?php
header("Content-Type: application/json");
require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../classes/Sale.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

requireAdmin();

try {
    $database = new Database();
    $db = $database->getConnection();
    $sale = new Sale($db);

    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    // We use the readOne method from the Sale class
    $data = $sale->readOne($id);

    if ($data) {
        jsonResponse(true, $data, 'Details retrieved');
    } else {
        jsonResponse(false, null, 'Sale not found');
    }
} catch (Exception $e) {
    jsonResponse(false, null, $e->getMessage(), 500);
}