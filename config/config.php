<?php
/**
 * Application Configuration
 * Joetech Business - Sales and Profit Monitoring System
 */

// Error Reporting (set APP_ENV=production on client deployments)
define('APP_ENV', getenv('APP_ENV') ?: 'development');
error_reporting(E_ALL);
ini_set('display_errors', APP_ENV === 'production' ? '0' : '1');

// Timezone
date_default_timezone_set('Africa/Kampala');

// Application Settings
define('APP_NAME', 'Joetech Solutions Managment System');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/joetech_business/');

// LAN Server IP (Change this to your server's static IP)
define('SERVER_IP', '192.168.1.100'); // Example: Your server's LAN IP
define('LAN_BASE_URL', 'http://' . SERVER_IP . '/joetech_business/');

// Session Settings
define('SESSION_TIMEOUT', 3600); // 1 hour in seconds
ini_set('session.gc_maxlifetime', SESSION_TIMEOUT);
session_set_cookie_params(SESSION_TIMEOUT);

// Security
define('HASH_ALGORITHM', PASSWORD_BCRYPT);
define('HASH_COST', 10);
define('DEVELOPER_USERNAMES', ['joetech']);

// Pagination
define('RECORDS_PER_PAGE', 20);

// Low Stock Alert Threshold
define('LOW_STOCK_THRESHOLD', 10);

// Currency
define('CURRENCY_SYMBOL', 'UGX');
define('CURRENCY_CODE', 'UGX');

// File Upload Settings
define('UPLOAD_MAX_SIZE', 5242880); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/jpg']);

// API Response Codes
define('HTTP_OK', 200);
define('HTTP_CREATED', 201);
define('HTTP_BAD_REQUEST', 400);
define('HTTP_UNAUTHORIZED', 401);
define('HTTP_FORBIDDEN', 403);
define('HTTP_NOT_FOUND', 404);
define('HTTP_SERVER_ERROR', 500);

// Paths
define('ROOT_PATH', dirname(dirname(__FILE__)));
define('UPLOAD_PATH', ROOT_PATH . '/uploads/products/');
define('BACKUP_PATH', ROOT_PATH . '/backups/');
define('LOG_PATH', ROOT_PATH . '/logs/');

// Business Details (for receipts)
define('BUSINESS_NAME', 'Joetech Solutions');
define('BUSINESS_ADDRESS', 'Must Kihumuro kampus,Mbarara-Bushenyi rd');
define('BUSINESS_PHONE', '+256-756884382');
define('BUSINESS_EMAIL', 'info@joetechbusiness.com');

// Receipt Settings
define('RECEIPT_FOOTER', 'Thank you for your Suppot');
define('RECEIPT_TERMS', 'All sales are final. No refunds.');

?>
