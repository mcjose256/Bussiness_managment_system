<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");

require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../classes/Product.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

if (!isLoggedIn()) {
    jsonResponse(false, null, 'Unauthorized access', 401);
}

try {
    $database = new Database();
    $db = $database->getConnection();
    $product = new Product($db);

    // 1. Get stats from the Product class (total products, total value, low stock)
    $stats = $product->getStatistics();

    // 2. Add "Out of Stock" logic specifically for this page
    $query = "SELECT COUNT(*) FROM products 
              WHERE stock_quantity <= 0 
              AND product_type = 'Product' 
              AND is_active = 1";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['out_of_stock'] = (int)$stmt->fetchColumn();

    jsonResponse(true, $stats, 'Stock report retrieved successfully');

} catch (Exception $e) {
    jsonResponse(false, null, $e->getMessage(), 500);
}
?>