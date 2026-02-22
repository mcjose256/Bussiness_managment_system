<?php
/**
 * Factory Reset API - Joetech Business
 * Wipes all transaction data but keeps Products and Users
 */
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

// ONLY the System Administrator should be able to do this!
requireAdmin();

try {
    $database = new Database();
    $db = $database->getConnection();

    // 1. Disable checks so we can wipe everything without errors
    $db->exec("SET FOREIGN_KEY_CHECKS = 0");

    // 2. Clear Sales Items first (The child table)
    $db->exec("DELETE FROM sale_items");
    $db->exec("ALTER TABLE sale_items AUTO_INCREMENT = 1");

    // 3. Clear Sales (The parent table)
    $db->exec("DELETE FROM sales");
    $db->exec("ALTER TABLE sales AUTO_INCREMENT = 1");

    // 4. Clear Stock History (Keep the products, but wipe the movements)
    $db->exec("DELETE FROM stock_movements");
    $db->exec("ALTER TABLE stock_movements AUTO_INCREMENT = 1");

    // 5. Clear Expenses
    $db->exec("DELETE FROM expenses");
    $db->exec("ALTER TABLE expenses AUTO_INCREMENT = 1");
    
    // Optional: Reset product stock to 0 if you want a TOTAL clean slate
    // $db->exec("UPDATE products SET stock_quantity = 0");

    // 6. Re-enable checks
    $db->exec("SET FOREIGN_KEY_CHECKS = 1");

    logActivity("FACTORY RESET performed by Admin: " . $_SESSION['name']);

    jsonResponse(true, null, 'All transactional data has been wiped successfully.');

} catch (Exception $e) {
    jsonResponse(false, null, 'Reset Failed: ' . $e->getMessage(), 500);
}