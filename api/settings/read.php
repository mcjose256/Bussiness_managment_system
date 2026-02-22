<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once '../../config/database.php';
require_once '../../config/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

requireAdmin();

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $stmt = $db->query("SELECT setting_key, setting_value FROM settings");
    $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    // If the database table is empty, use the constants from config.php as defaults
    if (empty($settings)) {
        $settings = [
            'business_name' => BUSINESS_NAME,
            'business_address' => BUSINESS_ADDRESS,
            'business_phone' => BUSINESS_PHONE,
            'currency_symbol' => CURRENCY_SYMBOL,
            'low_stock_threshold' => LOW_STOCK_THRESHOLD,
            'receipt_footer' => RECEIPT_FOOTER,
            'receipt_terms' => RECEIPT_TERMS
        ];
    }

    jsonResponse(true, $settings, 'Settings retrieved');
} catch (Exception $e) {
    jsonResponse(false, null, $e->getMessage(), 500);
}