<?php
/**
 * Helper Functions
 * Joetech Business System
 */

/**
 * Sanitize input data
 * @param string $data
 * @return string
 */
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validate email
 * @param string $email
 * @return bool
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Hash password
 * @param string $password
 * @return string
 */
function hashPassword($password) {
    return password_hash($password, HASH_ALGORITHM, ['cost' => HASH_COST]);
}

/**
 * Verify password
 * @param string $password
 * @param string $hash
 * @return bool
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Generate random string
 * @param int $length
 * @return string
 */
function generateRandomString($length = 10) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Format currency
 * @param float $amount
 * @return string
 */
function formatCurrency($amount) {
    return getCurrencySymbol() . ' ' . number_format($amount, 0);
}

/**
 * Format date
 * @param string $date
 * @param string $format
 * @return string
 */
function formatDate($date, $format = 'Y-m-d H:i:s') {
    return date($format, strtotime($date));
}

/**
 * Get formatted date for display
 * @param string $date
 * @return string
 */
function displayDate($date) {
    return date('d M Y, h:i A', strtotime($date));
}

/**
 * Calculate profit
 * @param float $selling_price
 * @param float $cost_price
 * @param int $quantity
 * @return float
 */
function calculateProfit($selling_price, $cost_price, $quantity = 1) {
    return ($selling_price - $cost_price) * $quantity;
}

/**
 * Calculate profit margin percentage
 * @param float $selling_price
 * @param float $cost_price
 * @return float
 */
function calculateProfitMargin($selling_price, $cost_price) {
    if ($cost_price == 0) return 0;
    return (($selling_price - $cost_price) / $cost_price) * 100;
}

/**
 * Send JSON response
 * @param bool $success
 * @param mixed $data
 * @param string $message
 * @param int $code
 */
function jsonResponse($success, $data = null, $message = '', $code = HTTP_OK) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit();
}

/**
 * Log activity
 * @param string $message
 * @param string $type
 */
function logActivity($message, $type = 'info') {
    $logFile = LOG_PATH . date('Y-m-d') . '.log';
    $timestamp = date('Y-m-d H:i:s');
    $user = getCurrentUsername() ?? 'System';
    $logMessage = "[$timestamp] [$type] [$user] $message" . PHP_EOL;
    
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}

/**
 * Redirect with message
 * @param string $url
 * @param string $message
 * @param string $type
 */
function redirect($url, $message = '', $type = 'success') {
    if ($message) {
        $_SESSION['flash_message'] = $message;
        $_SESSION['flash_type'] = $type;
    }
    header('Location: ' . $url);
    exit();
}

/**
 * Get flash message
 * @return array|null
 */
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = [
            'message' => $_SESSION['flash_message'],
            'type' => $_SESSION['flash_type'] ?? 'info'
        ];
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        return $message;
    }
    return null;
}

/**
 * Validate required fields
 * @param array $data
 * @param array $required
 * @return array Empty if valid, array of missing fields if invalid
 */
function validateRequired($data, $required) {
    $missing = [];
    foreach ($required as $field) {
        if (!isset($data[$field]) || empty(trim($data[$field]))) {
            $missing[] = $field;
        }
    }
    return $missing;
}

/**
 * Check if stock is low
 * @param int $quantity
 * @return bool
 */
function isLowStock($quantity) {
    return $quantity <= getLowStockThreshold();
}

/**
 * Generate barcode (simple implementation)
 * @param string $prefix
 * @return string
 */
function generateBarcode($prefix = 'BAR') {
    return $prefix . str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT);
}

/**
 * Get date range for reports
 * @param string $period (today, yesterday, this_week, this_month, custom)
 * @param string $start_date
 * @param string $end_date
 * @return array
 */
function getDateRange($period, $start_date = null, $end_date = null) {
    $today = date('Y-m-d');
    
    switch($period) {
        case 'today':
            return ['start' => $today, 'end' => $today];
        
        case 'yesterday':
            $yesterday = date('Y-m-d', strtotime('-1 day'));
            return ['start' => $yesterday, 'end' => $yesterday];
        
        case 'this_week':
            $start = date('Y-m-d', strtotime('monday this week'));
            return ['start' => $start, 'end' => $today];
        
        case 'last_week':
            $start = date('Y-m-d', strtotime('monday last week'));
            $end = date('Y-m-d', strtotime('sunday last week'));
            return ['start' => $start, 'end' => $end];
        
        case 'this_month':
            $start = date('Y-m-01');
            return ['start' => $start, 'end' => $today];
        
        case 'last_month':
            $start = date('Y-m-01', strtotime('first day of last month'));
            $end = date('Y-m-t', strtotime('last day of last month'));
            return ['start' => $start, 'end' => $end];
        
        case 'custom':
            return ['start' => $start_date, 'end' => $end_date];
        
        default:
            return ['start' => $today, 'end' => $today];
    }
}

/**
 * Upload image file
 * @param array $file
 * @param string $destination
 * @return array
 */
function uploadImage($file, $destination = UPLOAD_PATH) {
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return ['success' => false, 'message' => 'No file uploaded'];
    }
    
    // Check file size
    if ($file['size'] > UPLOAD_MAX_SIZE) {
        return ['success' => false, 'message' => 'File too large. Max 5MB'];
    }
    
    // Check file type
    if (!in_array($file['type'], ALLOWED_IMAGE_TYPES)) {
        return ['success' => false, 'message' => 'Invalid file type. Only JPG, JPEG, PNG allowed'];
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $filepath = $destination . $filename;
    
    // Move file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => true, 'filename' => $filename, 'filepath' => $filepath];
    }
    
    return ['success' => false, 'message' => 'Failed to upload file'];
}

/**
 * Delete file
 * @param string $filepath
 * @return bool
 */
function deleteFile($filepath) {
    if (file_exists($filepath)) {
        return unlink($filepath);
    }
    return false;
}
/**
 * Fetch a setting from the database. 
 * If not found, fall back to the constant in config.php
 */
/**
 * Fetch a setting from the database. 
 * If the database fails or the table is missing, it returns the default value.
 */
function getSetting($key, $default = '') {
    try {
        if (!class_exists('Database')) return $default;
        $database = new Database();
        $db = $database->getConnection();
        if (!$db) return $default;

        $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1");
        $stmt->execute([$key]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return ($row && !empty($row['setting_value'])) ? $row['setting_value'] : $default;
    } catch (Exception $e) {
        return $default; // Return fallback if table is missing or corrupted
    }
}

/**
 * Runtime business settings helpers
 */
function getBusinessName() {
    return getSetting('business_name', BUSINESS_NAME);
}

function getBusinessAddress() {
    return getSetting('business_address', BUSINESS_ADDRESS);
}

function getBusinessPhone() {
    return getSetting('business_phone', BUSINESS_PHONE);
}

function getCurrencySymbol() {
    return getSetting('currency_symbol', CURRENCY_SYMBOL);
}

function getLowStockThreshold() {
    return (int) getSetting('low_stock_threshold', LOW_STOCK_THRESHOLD);
}

function getReceiptFooter() {
    return getSetting('receipt_footer', RECEIPT_FOOTER);
}

function getReceiptTerms() {
    return getSetting('receipt_terms', RECEIPT_TERMS);
}

function getBusinessLogo() {
    return getSetting('business_logo', '');
}

/**
 * Return an <img> tag for the business logo, or empty string if none set.
 * @param string $class   CSS class(es) to apply
 * @param string $style   Inline style
 */
function businessLogoTag($class = '', $style = 'max-height:48px;width:auto;') {
    $logo = getBusinessLogo();
    if (!$logo) return '';
    // Build absolute URL from BASE_URL
    $url = rtrim(BASE_URL, '/') . '/' . ltrim($logo, '/');
    $cls = $class ? ' class="' . htmlspecialchars($class) . '"' : '';
    return '<img src="' . htmlspecialchars($url) . '" alt="Logo"' . $cls . ' style="' . htmlspecialchars($style) . '">';
}

?>