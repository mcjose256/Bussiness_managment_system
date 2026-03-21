<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../classes/Sale.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

requireAdmin();

try {
    $database = new Database();
    $db = $database->getConnection();
    $data = json_decode(file_get_contents("php://input"));
    $sale_id = isset($data->sale_id) ? intval($data->sale_id) : 0;
    $reason = isset($data->reason) ? sanitize($data->reason) : '';

    if ($sale_id <= 0) { jsonResponse(false, null, 'Invalid Sale ID', 400); }

    $sale = new Sale($db);
    $result = $sale->voidSale($sale_id, getCurrentUserId(), $reason);

    if ($result['success']) {
        logActivity("Voided Sale #$sale_id", 'warning');
        jsonResponse(true, null, $result['message']);
    }

    jsonResponse(false, null, $result['message'], 400);

} catch (Exception $e) {
    jsonResponse(false, null, $e->getMessage(), 500);
}
