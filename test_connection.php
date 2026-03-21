<?php
/**
 * Database Connection Test
 * Tests database connectivity and configuration
 */

require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

// Prevent direct access in production
// Comment this out for testing
// if ($_SERVER['REMOTE_ADDR'] !== '127.0.0.1' && $_SERVER['REMOTE_ADDR'] !== '::1') {
//     die('Access denied');
// }

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Connection Test - <?php echo APP_NAME; ?></title>
    <link rel="icon" type="image/png" href="favicon.php">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }

        .header p {
            font-size: 14px;
            opacity: 0.9;
        }

        .content {
            padding: 40px;
        }

        .test-section {
            margin-bottom: 30px;
            padding: 20px;
            border-radius: 10px;
            background: #f8f9fa;
        }

        .test-section h2 {
            font-size: 18px;
            margin-bottom: 15px;
            color: #333;
            display: flex;
            align-items: center;
        }

        .status-icon {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 10px;
        }

        .success {
            background-color: #4caf50;
        }

        .error {
            background-color: #f44336;
        }

        .warning {
            background-color: #ff9800;
        }

        .test-result {
            padding: 15px;
            border-radius: 8px;
            margin-top: 10px;
            font-size: 14px;
            line-height: 1.6;
        }

        .result-success {
            background-color: #e8f5e9;
            border-left: 4px solid #4caf50;
        }

        .result-error {
            background-color: #ffebee;
            border-left: 4px solid #f44336;
        }

        .result-info {
            background-color: #e3f2fd;
            border-left: 4px solid #2196f3;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 15px;
        }

        .info-item {
            background: white;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #e0e0e0;
        }

        .info-item strong {
            display: block;
            color: #667eea;
            margin-bottom: 5px;
            font-size: 12px;
            text-transform: uppercase;
        }

        .info-item span {
            font-size: 16px;
            color: #333;
        }

        .btn-back {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
            margin-top: 20px;
        }

        .btn-back:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }

        code {
            background: #f5f5f5;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
        }

        .footer {
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            border-top: 1px solid #e0e0e0;
            color: #666;
            font-size: 13px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔧 System Connection Test</h1>
            <p><?php echo APP_NAME; ?> - Phase 1 Verification</p>
        </div>

        <div class="content">
            <?php
            $tests_passed = 0;
            $tests_failed = 0;

            // Test 1: Database Connection
            echo '<div class="test-section">';
            echo '<h2>';
            
            $database = new Database();
            $db = $database->getConnection();
            
            if ($db) {
                echo '<span class="status-icon success"></span>';
                echo 'Database Connection';
                echo '</h2>';
                echo '<div class="test-result result-success">';
                echo '✓ Successfully connected to MySQL database';
                echo '</div>';
                $tests_passed++;
                
                // Get database info
                try {
                    $stmt = $db->query("SELECT DATABASE() as db_name, VERSION() as version");
                    $info = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    echo '<div class="info-grid">';
                    echo '<div class="info-item">';
                    echo '<strong>Database Name</strong>';
                    echo '<span>' . $info['db_name'] . '</span>';
                    echo '</div>';
                    echo '<div class="info-item">';
                    echo '<strong>MySQL Version</strong>';
                    echo '<span>' . $info['version'] . '</span>';
                    echo '</div>';
                    echo '</div>';
                } catch (Exception $e) {
                    // Ignore
                }
            } else {
                echo '<span class="status-icon error"></span>';
                echo 'Database Connection';
                echo '</h2>';
                echo '<div class="test-result result-error">';
                echo '✗ Failed to connect to database<br>';
                echo 'Please check your database credentials in <code>config/database.php</code>';
                echo '</div>';
                $tests_failed++;
            }
            echo '</div>';

            // Test 2: Required Tables
            if ($db) {
                echo '<div class="test-section">';
                echo '<h2>';
                
                $required_tables = ['users', 'products', 'sales', 'sale_items', 'expenses', 'stock_movements', 'service_orders', 'service_payments'];
                $missing_tables = [];
                
                foreach ($required_tables as $table) {
                    try {
                        $stmt = $db->query("SHOW TABLES LIKE '$table'");
                        if ($stmt->rowCount() == 0) {
                            $missing_tables[] = $table;
                        }
                    } catch (Exception $e) {
                        $missing_tables[] = $table;
                    }
                }
                
                if (empty($missing_tables)) {
                    echo '<span class="status-icon success"></span>';
                    echo 'Database Tables';
                    echo '</h2>';
                    echo '<div class="test-result result-success">';
                    echo '✓ All required tables exist (' . count($required_tables) . ' tables)';
                    echo '</div>';
                    $tests_passed++;
                } else {
                    echo '<span class="status-icon error"></span>';
                    echo 'Database Tables';
                    echo '</h2>';
                    echo '<div class="test-result result-error">';
                    echo '✗ Missing tables: <code>' . implode(', ', $missing_tables) . '</code><br>';
                    echo 'Please import the SQL file to create missing tables.';
                    echo '</div>';
                    $tests_failed++;
                }
                echo '</div>';

                // Test 3: Sample Data
                echo '<div class="test-section">';
                echo '<h2>';
                
                try {
                    $stmt = $db->query("SELECT COUNT(*) as count FROM users");
                    $user_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                    
                    $stmt = $db->query("SELECT COUNT(*) as count FROM products");
                    $product_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                    
                    if ($user_count > 0 && $product_count > 0) {
                        echo '<span class="status-icon success"></span>';
                        echo 'Sample Data';
                        echo '</h2>';
                        echo '<div class="test-result result-success">';
                        echo '✓ Sample data found in database';
                        echo '</div>';
                        
                        echo '<div class="info-grid">';
                        echo '<div class="info-item">';
                        echo '<strong>Users</strong>';
                        echo '<span>' . $user_count . '</span>';
                        echo '</div>';
                        echo '<div class="info-item">';
                        echo '<strong>Products/Services</strong>';
                        echo '<span>' . $product_count . '</span>';
                        echo '</div>';
                        echo '</div>';
                        
                        $tests_passed++;
                    } else {
                        echo '<span class="status-icon warning"></span>';
                        echo 'Sample Data';
                        echo '</h2>';
                        echo '<div class="test-result result-error">';
                        echo '⚠ No sample data found. Database is empty.';
                        echo '</div>';
                        $tests_failed++;
                    }
                } catch (Exception $e) {
                    echo '<span class="status-icon error"></span>';
                    echo 'Sample Data';
                    echo '</h2>';
                    echo '<div class="test-result result-error">';
                    echo '✗ Error checking data: ' . $e->getMessage();
                    echo '</div>';
                    $tests_failed++;
                }
                echo '</div>';

                // Test 4: Admin User
                echo '<div class="test-section">';
                echo '<h2>';
                
                try {
                    $stmt = $db->query("SELECT username, role FROM users WHERE role = 'Admin' LIMIT 1");
                    if ($stmt->rowCount() > 0) {
                        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
                        echo '<span class="status-icon success"></span>';
                        echo 'Admin Account';
                        echo '</h2>';
                        echo '<div class="test-result result-success">';
                        echo '✓ Admin account found';
                        echo '</div>';
                        echo '<div class="test-result result-info">';
                        echo '<strong>Default Login:</strong><br>';
                        echo 'Username: <code>' . $admin['username'] . '</code><br>';
                        echo 'Password: <code>password</code> (default - please change after first login)';
                        echo '</div>';
                        $tests_passed++;
                    } else {
                        echo '<span class="status-icon error"></span>';
                        echo 'Admin Account';
                        echo '</h2>';
                        echo '<div class="test-result result-error">';
                        echo '✗ No admin account found';
                        echo '</div>';
                        $tests_failed++;
                    }
                } catch (Exception $e) {
                    echo '<span class="status-icon error"></span>';
                    echo 'Admin Account';
                    echo '</h2>';
                    echo '<div class="test-result result-error">';
                    echo '✗ Error checking admin: ' . $e->getMessage();
                    echo '</div>';
                    $tests_failed++;
                }
                echo '</div>';
            }

            // Test 5: PHP Configuration
            echo '<div class="test-section">';
            echo '<h2>';
            
            $php_version = phpversion();
            $required_php = '7.4';
            
            if (version_compare($php_version, $required_php, '>=')) {
                echo '<span class="status-icon success"></span>';
                echo 'PHP Configuration';
                echo '</h2>';
                echo '<div class="test-result result-success">';
                echo '✓ PHP version is compatible';
                echo '</div>';
                
                echo '<div class="info-grid">';
                echo '<div class="info-item">';
                echo '<strong>PHP Version</strong>';
                echo '<span>' . $php_version . '</span>';
                echo '</div>';
                echo '<div class="info-item">';
                echo '<strong>Timezone</strong>';
                echo '<span>' . date_default_timezone_get() . '</span>';
                echo '</div>';
                echo '</div>';
                
                $tests_passed++;
            } else {
                echo '<span class="status-icon error"></span>';
                echo 'PHP Configuration';
                echo '</h2>';
                echo '<div class="test-result result-error">';
                echo '✗ PHP version ' . $php_version . ' is too old. Minimum required: ' . $required_php;
                echo '</div>';
                $tests_failed++;
            }
            echo '</div>';

            // Summary
            echo '<div class="test-section" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">';
            echo '<h2 style="color: white;">';
            echo '<span class="status-icon ' . ($tests_failed == 0 ? 'success' : 'warning') . '"></span>';
            echo 'Test Summary';
            echo '</h2>';
            echo '<div class="test-result" style="background: rgba(255,255,255,0.1); border: none; color: white;">';
            echo '<strong style="font-size: 18px;">Tests Passed: ' . $tests_passed . ' / ' . ($tests_passed + $tests_failed) . '</strong><br><br>';
            
            if ($tests_failed == 0) {
                echo '🎉 All tests passed! Your system is ready to use.<br>';
                echo 'You can now proceed to login.';
            } else {
                echo '⚠ Some tests failed. Please fix the issues above before proceeding.';
            }
            echo '</div>';
            echo '</div>';
            ?>

            <a href="index.php" class="btn-back">← Back to Login</a>
        </div>

        <div class="footer">
            &copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?> - System Test Page
        </div>
    </div>
</body>
</html>
