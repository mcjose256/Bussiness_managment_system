<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../classes/Product.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

requireAdmin();

try {
    $database = new Database();
    $db = $database->getConnection();
    $product = new Product($db);

    $stmt = $product->getMovements();
    $movements = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $movements[] = $row;
    }

    jsonResponse(true, $movements, 'Movements retrieved');

} catch (Exception $e) {
    jsonResponse(false, null, $e->getMessage(), 500);
}