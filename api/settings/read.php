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
            'business_name' => getBusinessName(),
            'business_address' => getBusinessAddress(),
            'business_phone' => getBusinessPhone(),
            'currency_symbol' => getCurrencySymbol(),
            'low_stock_threshold' => getLowStockThreshold(),
            'receipt_footer' => getReceiptFooter(),
            'receipt_terms' => getReceiptTerms()
        ];
    }

    jsonResponse(true, $settings, 'Settings retrieved');
} catch (Exception $e) {
    jsonResponse(false, null, $e->getMessage(), 500);
}
