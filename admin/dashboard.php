<?php
/**
 * Admin Dashboard - Main Control Panel
 * Real-time sales and profit monitoring
 */

require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

// Require admin access
requireAdmin();

// Get database connection
$database = new Database();
$db = $database->getConnection();

// Get current user info
$user_name = $_SESSION['name'];
$user_role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// Get today's date
$today = date('Y-m-d');

// Get flash message if any
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f6fa;
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }

        .sidebar-header {
            padding: 30px 20px;
            background: rgba(0,0,0,0.1);
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header h2 {
            font-size: 20px;
            margin-bottom: 5px;
        }

        .sidebar-header p {
            font-size: 12px;
            opacity: 0.8;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .menu-section {
            margin-bottom: 30px;
        }

        .menu-section-title {
            padding: 0 20px;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.6;
            margin-bottom: 10px;
        }

        .menu-item {
            display: block;
            padding: 12px 20px;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }

        .menu-item:hover {
            background: rgba(255,255,255,0.1);
            border-left-color: white;
        }

        .menu-item.active {
            background: rgba(255,255,255,0.15);
            border-left-color: white;
            font-weight: 600;
        }

        .menu-item i {
            margin-right: 10px;
            width: 20px;
            display: inline-block;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 0;
        }

        /* Top Header */
        .top-header {
            background: white;
            padding: 20px 40px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-left h1 {
            font-size: 24px;
            color: #333;
            margin-bottom: 5px;
        }

        .header-left p {
            color: #666;
            font-size: 14px;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 16px;
        }

        .user-details {
            text-align: right;
        }

        .user-details .name {
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }

        .user-details .role {
            color: #666;
            font-size: 12px;
        }

        .logout-btn {
            background: #f44336;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            font-size: 14px;
        }

        .logout-btn:hover {
            background: #d32f2f;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(244, 67, 54, 0.3);
        }

        /* Dashboard Content */
        .dashboard-content {
            padding: 40px;
        }

        /* Flash Messages */
        .flash-message {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            animation: slideIn 0.3s ease-out;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .flash-success {
            background: #e8f5e9;
            color: #2e7d32;
            border-left: 4px solid #4caf50;
        }

        .flash-error {
            background: #ffebee;
            color: #c62828;
            border-left: 4px solid #f44336;
        }

        .flash-info {
            background: #e3f2fd;
            color: #1565c0;
            border-left: 4px solid #2196f3;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
            border-radius: 0 0 0 100%;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 25px rgba(0,0,0,0.15);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .stat-title {
            font-size: 13px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }

        .stat-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .stat-icon.blue { background: #e3f2fd; color: #2196f3; }
        .stat-icon.green { background: #e8f5e9; color: #4caf50; }
        .stat-icon.orange { background: #fff3e0; color: #ff9800; }
        .stat-icon.purple { background: #f3e5f5; color: #9c27b0; }
        .stat-icon.red { background: #ffebee; color: #f44336; }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 13px;
            color: #999;
        }

        .stat-change {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 600;
            margin-top: 10px;
        }

        .stat-change.positive {
            background: #e8f5e9;
            color: #4caf50;
        }

        .stat-change.negative {
            background: #ffebee;
            color: #f44336;
        }

        /* Content Sections */
        .content-row {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
            margin-bottom: 25px;
        }

        .content-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
        }

        .content-card h3 {
            font-size: 18px;
            color: #333;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-actions a {
            color: #667eea;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }

        .card-actions a:hover {
            text-decoration: underline;
        }

        /* Recent Sales Table */
        .sales-table {
            width: 100%;
            border-collapse: collapse;
        }

        .sales-table thead {
            background: #f8f9fa;
        }

        .sales-table th {
            padding: 12px;
            text-align: left;
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }

        .sales-table td {
            padding: 15px 12px;
            border-bottom: 1px solid #f0f0f0;
            font-size: 14px;
            color: #333;
        }

        .sales-table tr:hover {
            background: #f8f9fa;
        }

        .amount-cell {
            font-weight: 600;
            color: #4caf50;
        }

        .payment-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .payment-cash {
            background: #e8f5e9;
            color: #4caf50;
        }

        .payment-mobile {
            background: #e3f2fd;
            color: #2196f3;
        }

        .payment-card {
            background: #f3e5f5;
            color: #9c27b0;
        }

        /* Low Stock Alerts */
        .alert-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background: #fff3e0;
            border-radius: 10px;
            margin-bottom: 10px;
            border-left: 4px solid #ff9800;
        }

        .alert-info h4 {
            font-size: 14px;
            color: #333;
            margin-bottom: 3px;
        }

        .alert-info p {
            font-size: 12px;
            color: #666;
        }

        .alert-stock {
            font-size: 18px;
            font-weight: 700;
            color: #ff9800;
        }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 40px;
        }

        .quick-action-btn {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            background: white;
            border-radius: 12px;
            text-decoration: none;
            color: #333;
            transition: all 0.3s;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }

        .quick-action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .quick-action-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .quick-action-icon.blue { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .quick-action-icon.green { background: linear-gradient(135deg, #4caf50 0%, #45a049 100%); color: white; }
        .quick-action-icon.orange { background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%); color: white; }
        .quick-action-icon.red { background: linear-gradient(135deg, #f44336 0%, #e53935 100%); color: white; }

        .quick-action-text h4 {
            font-size: 15px;
            margin-bottom: 3px;
        }

        .quick-action-text p {
            font-size: 12px;
            color: #666;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #999;
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        /* Loading State */
        .loading {
            text-align: center;
            padding: 40px;
            color: #667eea;
        }

        .loading::after {
            content: '...';
            animation: loading 1.5s infinite;
        }

        @keyframes loading {
            0%, 20% { content: '.'; }
            40% { content: '..'; }
            60%, 100% { content: '...'; }
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .content-row {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }

            .sidebar-header h2,
            .sidebar-header p,
            .menu-section-title,
            .menu-item span {
                display: none;
            }

            .main-content {
                margin-left: 70px;
            }

            .menu-item {
                text-align: center;
                padding: 15px;
            }

            .dashboard-content {
                padding: 20px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
   
    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Header -->
        <div class="top-header">
            <div class="header-left">
                <h1>Dashboard</h1>
                <p>Welcome back, <?php echo $user_name; ?>! Here's what's happening today.</p>
            </div>
            <div class="header-right">
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <div class="name"><?php echo $user_name; ?></div>
                        <div class="role"><?php echo $user_role; ?></div>
                    </div>
                </div>
                <a href="../api/auth/logout.php" class="logout-btn">Logout</a>
            </div>
        </div>

        <!-- Dashboard Content -->
        <div class="dashboard-content">
            <?php if ($flash): ?>
                <div class="flash-message flash-<?php echo $flash['type']; ?>">
                    <?php echo $flash['message']; ?>
                </div>
            <?php endif; ?>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <a href="manage_products.php" class="quick-action-btn">
                    <div class="quick-action-icon blue">
                        📦
                    </div>
                    <div class="quick-action-text">
                        <h4>Add Product</h4>
                        <p>Manage inventory</p>
                    </div>
                </a>
                <a href="service_orders.php?action=new" class="quick-action-btn">
                    <div class="quick-action-icon green">
                        🛠️
                    </div>
                    <div class="quick-action-text">
                        <h4>New Service Order</h4>
                        <p>Create project</p>
                    </div>
                </a>
                <a href="expenses.php?action=new" class="quick-action-btn">
                    <div class="quick-action-icon orange">
                        💸
                    </div>
                    <div class="quick-action-text">
                        <h4>Record Expense</h4>
                        <p>Track spending</p>
                    </div>
                </a>
                <a href="reports.php" class="quick-action-btn">
                    <div class="quick-action-icon red">
                        📈
                    </div>
                    <div class="quick-action-text">
                        <h4>View Reports</h4>
                        <p>Analytics & insights</p>
                    </div>
                </a>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Today's Sales</div>
                        <div class="stat-icon blue">💰</div>
                    </div>
                    <div class="stat-value" id="todaySales">
                        <div class="loading">Loading</div>
                    </div>
                    <div class="stat-label">Total revenue today</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Today's Profit</div>
                        <div class="stat-icon green">💵</div>
                    </div>
                    <div class="stat-value" id="todayProfit">
                        <div class="loading">Loading</div>
                    </div>
                    <div class="stat-label">Net profit today</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Transactions</div>
                        <div class="stat-icon purple">🧾</div>
                    </div>
                    <div class="stat-value" id="todayTransactions">
                        <div class="loading">Loading</div>
                    </div>
                    <div class="stat-label">Sales count today</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Today's Expenses</div>
                        <div class="stat-icon red">💸</div>
                    </div>
                    <div class="stat-value" id="todayExpenses">
                        <div class="loading">Loading</div>
                    </div>
                    <div class="stat-label">Total expenses today</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Cash Sales</div>
                        <div class="stat-icon green">💵</div>
                    </div>
                    <div class="stat-value" id="cashSales">
                        <div class="loading">Loading</div>
                    </div>
                    <div class="stat-label">Cash payments today</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Mobile Money</div>
                        <div class="stat-icon blue">📱</div>
                    </div>
                    <div class="stat-value" id="mobileMoneySales">
                        <div class="loading">Loading</div>
                    </div>
                    <div class="stat-label">Mobile payments today</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Low Stock Items</div>
                        <div class="stat-icon orange">⚠️</div>
                    </div>
                    <div class="stat-value" id="lowStockCount">
                        <div class="loading">Loading</div>
                    </div>
                    <div class="stat-label">Items need restock</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Active Service Orders</div>
                        <div class="stat-icon purple">🛠️</div>
                    </div>
                    <div class="stat-value" id="activeServiceOrders">
                        <div class="loading">Loading</div>
                    </div>
                    <div class="stat-label">In progress</div>
                </div>
            </div>

            <!-- Content Row -->
            <div class="content-row">
                <!-- Recent Sales -->
                <div class="content-card">
                    <h3>
                        Recent Sales
                        <div class="card-actions">
                            <a href="sales.php">View All →</a>
                        </div>
                    </h3>
                    <div id="recentSalesTable">
                        <div class="loading">Loading sales data</div>
                    </div>
                </div>

                <!-- Low Stock Alerts -->
                <div class="content-card">
                    <h3>
                        Low Stock Alerts
                        <div class="card-actions">
                            <a href="stock_management.php">Manage →</a>
                        </div>
                    </h3>
                    <div id="lowStockAlerts">
                        <div class="loading">Loading alerts</div>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
   
    <script>
        // Auto-refresh dashboard data
        function loadDashboardData() {
            // Load today's statistics
            fetch('../api/reports/daily_sales.php?date=<?php echo $today; ?>')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data) {
                        const stats = data.data;
                        
                        // Update sales
                        document.getElementById('todaySales').innerHTML = 
                            formatCurrency(stats.total_sales || 0);
                        
                        // Update profit
                        document.getElementById('todayProfit').innerHTML = 
                            formatCurrency(stats.total_profit || 0);
                        
                        // Update transactions
                        document.getElementById('todayTransactions').innerHTML = 
                            stats.total_transactions || 0;
                        
                        // Update cash sales
                        document.getElementById('cashSales').innerHTML = 
                            formatCurrency(stats.cash_sales || 0);
                        
                        // Update mobile money
                        document.getElementById('mobileMoneySales').innerHTML = 
                            formatCurrency(stats.mobile_money_sales || 0);
                    }
                })
                .catch(error => {
                    console.error('Error loading sales data:', error);
                    document.getElementById('todaySales').innerHTML = '<?php echo CURRENCY_SYMBOL; ?> 0';
                    document.getElementById('todayProfit').innerHTML = '<?php echo CURRENCY_SYMBOL; ?> 0';
                    document.getElementById('todayTransactions').innerHTML = '0';
                    document.getElementById('cashSales').innerHTML = '<?php echo CURRENCY_SYMBOL; ?> 0';
                    document.getElementById('mobileMoneySales').innerHTML = '<?php echo CURRENCY_SYMBOL; ?> 0';
                });

            // Load expenses
            fetch('../api/expenses/read.php?date=<?php echo $today; ?>')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data) {
                        let totalExpenses = 0;
                        data.data.forEach(expense => {
                            totalExpenses += parseFloat(expense.amount);
                        });
                        document.getElementById('todayExpenses').innerHTML = formatCurrency(totalExpenses);
                    } else {
                        document.getElementById('todayExpenses').innerHTML = '<?php echo CURRENCY_SYMBOL; ?> 0';
                    }
                })
                .catch(error => {
                    console.error('Error loading expenses:', error);
                    document.getElementById('todayExpenses').innerHTML = '<?php echo CURRENCY_SYMBOL; ?> 0';
                });

            // Load low stock count
          // Load low stock count and alerts
fetch('../api/products/low_stock.php')
    .then(response => response.json())
    .then(data => {
        const countElement = document.getElementById('lowStockCount');
        const alertsContainer = document.getElementById('lowStockAlerts');

        if (data.success && Array.isArray(data.data)) {
            // Update the big card number
            countElement.innerHTML = data.data.length;
            
            if (data.data.length > 0) {
                let html = '';
                // Only show top 5 alerts
                data.data.slice(0, 5).forEach(product => {
                    html += `
                        <div class="alert-item">
                            <div class="alert-info">
                                <h4>${product.product_name}</h4>
                                <p>${product.category || 'Stationery'}</p>
                            </div>
                            <div class="alert-stock">${product.stock_quantity}</div>
                        </div>
                    `;
                });
                alertsContainer.innerHTML = html;
            } else {
                alertsContainer.innerHTML = '<div class="empty-state"><p>All stock levels are good! ✓</p></div>';
            }
        } else {
            countElement.innerHTML = '0';
            alertsContainer.innerHTML = '<div class="empty-state"><p>No items need restock.</p></div>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        document.getElementById('lowStockCount').innerHTML = '0';
        document.getElementById('lowStockAlerts').innerHTML = '<div class="empty-state"><p>No items need restock.</p></div>';
    });
            // Load recent sales
            fetch('../api/sales/read.php?limit=5')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data && data.data.length > 0) {
                        let html = `
                            <table class="sales-table">
                                <thead>
                                    <tr>
                                        <th>Sale ID</th>
                                        <th>Cashier</th>
                                        <th>Amount</th>
                                        <th>Payment</th>
                                        <th>Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                        `;
                        
                        data.data.forEach(sale => {
                            const paymentClass = sale.payment_method === 'Cash' ? 'payment-cash' : 
                                               sale.payment_method === 'Mobile Money' ? 'payment-mobile' : 'payment-card';
                            
                            html += `
                                <tr>
                                    <td>#${sale.sale_id}</td>
                                    <td>${sale.cashier_name || 'N/A'}</td>
                                    <td class="amount-cell">${formatCurrency(sale.total_amount)}</td>
                                    <td><span class="payment-badge ${paymentClass}">${sale.payment_method}</span></td>
                                    <td>${formatTime(sale.sale_date)}</td>
                                </tr>
                            `;
                        });
                        
                        html += '</tbody></table>';
                        document.getElementById('recentSalesTable').innerHTML = html;
                    } else {
                        document.getElementById('recentSalesTable').innerHTML = '<div class="empty-state"><p>No sales today</p></div>';
                    }
                })
                .catch(error => {
                    console.error('Error loading recent sales:', error);
                    document.getElementById('recentSalesTable').innerHTML = '<div class="empty-state"><p>Error loading sales</p></div>';
                });

            // Load active service orders count (placeholder - will create API later)
            document.getElementById('activeServiceOrders').innerHTML = '0';
        }

        // Format currency
        function formatCurrency(amount) {
            return '<?php echo CURRENCY_SYMBOL; ?> ' + parseFloat(amount).toLocaleString('en-US', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            });
        }

        // Format time
        function formatTime(dateString) {
            const date = new Date(dateString);
            return date.toLocaleTimeString('en-US', { 
                hour: '2-digit', 
                minute: '2-digit'
            });
        }

        // Load data on page load
        loadDashboardData();

        // Auto-refresh every 30 seconds
        setInterval(loadDashboardData, 30000);
    </script>
</body>
</html>