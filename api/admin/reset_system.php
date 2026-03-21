<?php
/**
 * Factory Reset API - Joetech Business
 * Wipes client data while preserving hidden developer access
 */
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

// Only the developer account should be able to do this.
requireDeveloper();

try {
    $database = new Database();
    $db = $database->getConnection();
    $db->beginTransaction();
    $db->exec("SET FOREIGN_KEY_CHECKS = 0");

    $tablesToWipe = [
        'service_payments',
        'service_orders',
        'sale_items',
        'sales',
        'stock_movements',
        'expenses',
        'products',
        'settings'
    ];

    foreach ($tablesToWipe as $table) {
        $db->exec("DELETE FROM {$table}");
    }

    if (empty(DEVELOPER_USERNAMES)) {
        throw new Exception('No protected developer account configured.');
    }

    $placeholders = implode(',', array_fill(0, count(DEVELOPER_USERNAMES), '?'));
    $stmt = $db->prepare("DELETE FROM users WHERE username NOT IN ({$placeholders})");
    $stmt->execute(DEVELOPER_USERNAMES);

    $tablesToReset = [
        'service_payments',
        'service_orders',
        'sale_items',
        'sales',
        'stock_movements',
        'expenses',
        'products',
        'users'
    ];

    foreach ($tablesToReset as $table) {
        $db->exec("ALTER TABLE {$table} AUTO_INCREMENT = 1");
    }

    $db->exec("SET FOREIGN_KEY_CHECKS = 1");
    $db->commit();

    logActivity("DEVELOPER FACTORY RESET performed by: " . $_SESSION['username']);

    jsonResponse(true, null, 'System prepared for a new client. Client data, products, settings, and non-developer users were permanently deleted.');

} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    if (isset($db)) {
        $db->exec("SET FOREIGN_KEY_CHECKS = 1");
    }
    jsonResponse(false, null, 'Reset Failed: ' . $e->getMessage(), 500);
}
