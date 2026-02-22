<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../classes/Product.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

if (!isLoggedIn()) { jsonResponse(false, null, 'Unauthorized', 401); }

try {
    $database = new Database();
    $db = $database->getConnection();
    $product = new Product($db);

    $stmt = $product->getCategories();
    $categories = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $categories[] = $row['category'];
    }

    jsonResponse(true, $categories, 'Categories retrieved');
} catch (Exception $e) {
    jsonResponse(false, null, $e->getMessage(), 500);
}