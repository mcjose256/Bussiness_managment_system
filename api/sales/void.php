<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../classes/Sale.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

requireLogin();

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $sale_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

    if ($sale_id <= 0) { jsonResponse(false, null, 'Invalid Sale ID', 400); }

    $db->beginTransaction();

    // 1. Get all items from this sale to restore stock
    $stmt = $db->prepare("SELECT product_id, quantity_sold FROM sale_items WHERE sale_id = ?");
    $stmt->execute([$sale_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($items as $item) {
        // Restore stock only if it's a Product (not a service)
        // We check if it exists in stock_movements to be sure
        $updateStock = $db->prepare("UPDATE products SET stock_quantity = stock_quantity + ? WHERE product_id = ? AND product_type = 'Product'");
        $updateStock->execute([$item['quantity_sold'], $item['product_id']]);
    }

    // 2. Delete the sale (Cascade delete will remove sale_items if your DB is set up right, 
    // but we do it manually to be safe)
    $db->prepare("DELETE FROM sale_items WHERE sale_id = ?")->execute([$sale_id]);
    $db->prepare("DELETE FROM stock_movements WHERE reference = ?")->execute(["SALE-$sale_id"]);
    $db->prepare("DELETE FROM sales WHERE sale_id = ?")->execute([$sale_id]);

    $db->commit();
    logActivity("Voided Sale #$sale_id and restored stock.");
    jsonResponse(true, null, 'Sale voided successfully');

} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    jsonResponse(false, null, $e->getMessage(), 500);
}