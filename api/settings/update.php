<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

// 1. Ensure config is loaded first!
require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

requireAdmin();

try {
    $database = new Database();
    $db = $database->getConnection();
    $data = json_decode(file_get_contents("php://input"), true);

    if (!$data) { jsonResponse(false, null, 'No data provided', 400); }

    $allowed_keys = [
        'business_name',
        'business_phone',
        'business_address',
        'currency_symbol',
        'low_stock_threshold',
        'receipt_footer',
        'receipt_terms',
        'business_logo',
        'theme'
    ];

    $filtered_data = [];
    foreach ($data as $key => $value) {
        if (in_array($key, $allowed_keys, true)) {
            $filtered_data[$key] = is_string($value) ? trim($value) : $value;
        }
    }

    if (empty($filtered_data)) {
        jsonResponse(false, null, 'No valid settings provided', 400);
    }

    $db->beginTransaction();

    // FIXED QUERY: Using unique placeholder names
    $query = "INSERT INTO settings (setting_key, setting_value) 
              VALUES (:key, :value) 
              ON DUPLICATE KEY UPDATE setting_value = :value_update";
    
    $stmt = $db->prepare($query);

    foreach ($filtered_data as $key => $value) {
        $clean_value = (string) $value;
        if ($key === 'low_stock_threshold') {
            $clean_value = (string) max(0, (int) $value);
        }
        
        // Provide values for all THREE placeholders used in the query above
        $stmt->execute([
            ':key' => $key,
            ':value' => $clean_value,
            ':value_update' => $clean_value
        ]);
    }

    $db->commit();
    jsonResponse(true, null, 'Settings updated successfully');

} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    jsonResponse(false, null, 'Database Error: ' . $e->getMessage(), 500);
}