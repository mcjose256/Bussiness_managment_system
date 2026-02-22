<?php
/**
 * Reports Dashboard
 * View comprehensive business analytics
 */

require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

// Require admin access
requireAdmin();

// Get current user info
$user_name = $_SESSION['name'];
$user_role = $_SESSION['role'];

// Get flash message if any
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - <?php echo APP_NAME; ?></title>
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

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 0;
        }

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
        }

        /* Page Content */
        .page-content {
            padding: 40px;
        }

        .page-header {
            margin-bottom: 30px;
        }

        .page-title h2 {
            font-size: 28px;
            color: #333;
            margin-bottom: 5px;
        }

        .page-title p {
            color: #666;
            font-size: 14px;
        }

        /* Date Range Filter */
        .date-filter {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            display: flex;
            gap: 15px;
            align-items: end;
            flex-wrap: wrap;
        }

        .filter-group {
            flex: 1;
            min-width: 150px;
        }

        .filter-group label {
            display: block;
            font-size: 13px;
            color: #666;
            margin-bottom: 5px;
            font-weight: 600;
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn-filter {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 10px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            height: 42px;
        }

        .btn-filter:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        /* Report Cards Grid */
        .reports-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .report-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            transition: all 0.3s;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .report-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .report-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 25px rgba(0,0,0,0.15);
        }

        .report-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin-bottom: 20px;
        }

        .report-icon.blue { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .report-icon.green { background: linear-gradient(135deg, #4caf50 0%, #45a049 100%); }
        .report-icon.orange { background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%); }
        .report-icon.red { background: linear-gradient(135deg, #f44336 0%, #e53935 100%); }
        .report-icon.purple { background: linear-gradient(135deg, #9c27b0 0%, #7b1fa2 100%); }
        .report-icon.teal { background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%); }

        .report-title {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            margin-bottom: 8px;
        }

        .report-description {
            font-size: 13px;
            color: #666;
            line-height: 1.5;
            margin-bottom: 20px;
        }

        .report-value {
            font-size: 32px;
            font-weight: 700;
            color: #667eea;
        }

        .report-label {
            font-size: 12px;
            color: #999;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Summary Section */
        .summary-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }

        .summary-section h3 {
            font-size: 20px;
            color: #333;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .summary-item {
            padding: 20px;
            background: #f8f9fa;
            border-radius: 12px;
            border-left: 4px solid #667eea;
        }

        .summary-item h4 {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .summary-item .value {
            font-size: 28px;
            font-weight: 700;
            color: #333;
        }

        .summary-item .change {
            font-size: 12px;
            margin-top: 5px;
        }

        .change.positive {
            color: #4caf50;
        }

        .change.negative {
            color: #f44336;
        }

        /* Charts Section */
        .charts-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }

        .charts-section h3 {
            font-size: 20px;
            color: #333;
            margin-bottom: 20px;
        }

        .chart-placeholder {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 60px;
            text-align: center;
            color: #999;
        }

        /* Loading State */
        .loading {
            text-align: center;
            padding: 40px;
            color: #667eea;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
     <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Header -->
        <div class="top-header">
            <div class="header-left">
                <h1>Reports & Analytics</h1>
                <p>Comprehensive business insights</p>
            </div>
            <div class="header-right">
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 14px;"><?php echo $user_name; ?></div>
                        <div style="font-size: 12px; color: #666;"><?php echo $user_role; ?></div>
                    </div>
                </div>
                <a href="../api/auth/logout.php" class="logout-btn">Logout</a>
            </div>
        </div>

        <!-- Page Content -->
        <div class="page-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="page-title">
                    <h2>Business Reports</h2>
                    <p>Analyze your business performance</p>
                </div>
            </div>

            <!-- Date Range Filter -->
            <div class="date-filter">
                <div class="filter-group">
                    <label>Period</label>
                    <select id="periodSelect" onchange="updateDateRange()">
                        <option value="today">Today</option>
                        <option value="yesterday">Yesterday</option>
                        <option value="this_week">This Week</option>
                        <option value="last_week">Last Week</option>
                        <option value="this_month" selected>This Month</option>
                        <option value="last_month">Last Month</option>
                        <option value="custom">Custom Range</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Start Date</label>
                    <input type="date" id="startDate" value="<?php echo date('Y-m-01'); ?>">
                </div>
                <div class="filter-group">
                    <label>End Date</label>
                    <input type="date" id="endDate" value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="filter-group">
                    <button class="btn-filter" onclick="loadAllReports()">📊 Generate Reports</button>
                </div>
            </div>

            <!-- Summary Section -->
            <div class="summary-section">
                <h3>📊 Period Summary</h3>
                <div class="summary-grid">
                    <div class="summary-item">
                        <h4>Total Sales</h4>
                        <div class="value" id="summaryTotalSales">-</div>
                        <div class="change positive" id="salesChange"></div>
                    </div>
                    <div class="summary-item" style="border-left-color: #4caf50;">
                        <h4>Gross Profit</h4>
                        <div class="value" id="summaryGrossProfit">-</div>
                        <div class="change positive" id="profitChange"></div>
                    </div>
                    <div class="summary-item" style="border-left-color: #ff9800;">
                        <h4>Total Expenses</h4>
                        <div class="value" id="summaryExpenses">-</div>
                    </div>
                    <div class="summary-item" style="border-left-color: #9c27b0;">
                        <h4>Net Profit</h4>
                        <div class="value" id="summaryNetProfit">-</div>
                        <div class="change" id="netProfitChange"></div>
                    </div>
                    <div class="summary-item" style="border-left-color: #00bcd4;">
                        <h4>Transactions</h4>
                        <div class="value" id="summaryTransactions">-</div>
                    </div>
                </div>
            </div>

            <!-- Report Cards -->
            <div class="reports-grid">
                <div class="report-card" onclick="window.location.href='daily_report.php'">
                    <div class="report-icon blue">📅</div>
                    <div class="report-title">Daily Sales Report</div>
                    <div class="report-description">View detailed daily sales, transactions, and performance metrics</div>
                    <div class="report-value" id="dailySalesValue">-</div>
                    <div class="report-label">Today's Sales</div>
                </div>

                <div class="report-card" onclick="window.location.href='profit_report.php'">
                    <div class="report-icon green">💰</div>
                    <div class="report-title">Profit Analysis</div>
                    <div class="report-description">Analyze gross profit, net profit, and profit margins</div>
                    <div class="report-value" id="profitValue">-</div>
                    <div class="report-label">Net Profit</div>
                </div>

                <div class="report-card" onclick="window.location.href='cashier_report.php'">
                    <div class="report-icon orange">👤</div>
                    <div class="report-title">Cashier Performance</div>
                    <div class="report-description">Compare sales and performance across cashiers</div>
                    <div class="report-value" id="cashierCount">-</div>
                    <div class="report-label">Active Cashiers</div>
                </div>

                <div class="report-card" onclick="showPaymentBreakdown()">
                    <div class="report-icon purple">💳</div>
                    <div class="report-title">Payment Methods</div>
                    <div class="report-description">Breakdown of cash, mobile money, and card payments</div>
                    <div class="report-value" id="cashPercentage">-</div>
                    <div class="report-label">Cash Percentage</div>
                </div>

                <div class="report-card" onclick="window.location.href='stock_management.php'">
                    <div class="report-icon teal">📦</div>
                    <div class="report-title">Stock Report</div>
                    <div class="report-description">Inventory levels, stock value, and reorder alerts</div>
                    <div class="report-value" id="stockValue">-</div>
                    <div class="report-label">Stock Value</div>
                </div>

                <div class="report-card" onclick="showTopProducts()">
                    <div class="report-icon red">🏆</div>
                    <div class="report-title">Top Products</div>
                    <div class="report-description">Best-selling products and revenue generators</div>
                    <div class="report-value" id="topProductCount">-</div>
                    <div class="report-label">Top Sellers</div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="charts-section">
                <h3>📈 Sales Trend</h3>
                <div class="chart-placeholder">
                    <div style="font-size: 48px; margin-bottom: 10px;">📊</div>
                    <p>Sales trend visualization coming soon</p>
                    <p style="font-size: 12px; margin-top: 5px;">Advanced charts will be displayed here</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Load reports on page load
        loadAllReports();

        function updateDateRange() {
            const period = document.getElementById('periodSelect').value;
            const today = new Date();
            let startDate, endDate;

            switch(period) {
                case 'today':
                    startDate = endDate = formatDate(today);
                    break;
                case 'yesterday':
                    const yesterday = new Date(today);
                    yesterday.setDate(yesterday.getDate() - 1);
                    startDate = endDate = formatDate(yesterday);
                    break;
                case 'this_week':
                    const weekStart = new Date(today);
                    weekStart.setDate(today.getDate() - today.getDay());
                    startDate = formatDate(weekStart);
                    endDate = formatDate(today);
                    break;
                case 'last_week':
                    const lastWeekEnd = new Date(today);
                    lastWeekEnd.setDate(today.getDate() - today.getDay() - 1);
                    const lastWeekStart = new Date(lastWeekEnd);
                    lastWeekStart.setDate(lastWeekEnd.getDate() - 6);
                    startDate = formatDate(lastWeekStart);
                    endDate = formatDate(lastWeekEnd);
                    break;
                case 'this_month':
                    startDate = formatDate(new Date(today.getFullYear(), today.getMonth(), 1));
                    endDate = formatDate(today);
                    break;
                case 'last_month':
                    const lastMonth = new Date(today.getFullYear(), today.getMonth() - 1, 1);
                    const lastMonthEnd = new Date(today.getFullYear(), today.getMonth(), 0);
                    startDate = formatDate(lastMonth);
                    endDate = formatDate(lastMonthEnd);
                    break;
                case 'custom':
                    return; // User will set dates manually
            }

            document.getElementById('startDate').value = startDate;
            document.getElementById('endDate').value = endDate;
        }

        function formatDate(date) {
            return date.toISOString().split('T')[0];
        }

        function loadAllReports() {
            const startDate = document.getElementById('startDate').value;
            const endDate = document.getElementById('endDate').value;

            // Load sales summary
            loadSalesSummary(startDate, endDate);
            
            // Load profit report
            loadProfitReport(startDate, endDate);
            
            // Load other metrics
            loadStockReport();
            loadCashierCount();
        }
function loadSalesSummary(startDate, endDate) {
    // We now send BOTH start and end dates
    fetch(`../api/reports/daily_sales.php?start_date=${startDate}&end_date=${endDate}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data) {
                const summary = data.data;
                
                // Use || 0 to prevent "null" or "undefined" from showing
                document.getElementById('summaryTotalSales').textContent = formatCurrency(summary.total_sales || 0);
                document.getElementById('summaryGrossProfit').textContent = formatCurrency(summary.total_profit || 0);
                document.getElementById('summaryTransactions').textContent = summary.total_transactions || 0;
                document.getElementById('dailySalesValue').textContent = formatCurrency(summary.total_sales || 0);
                
                // Expenses and Net Profit (Summary Cards)
                const expenses = parseFloat(summary.total_expenses || 0);
                const grossProfit = parseFloat(summary.total_profit || 0);
                const netProfit = grossProfit - expenses;

                document.getElementById('summaryNetProfit').textContent = formatCurrency(netProfit);
                
                // Calculate cash percentage
                const totalSales = parseFloat(summary.total_sales || 0);
                const cashSales = parseFloat(summary.cash_sales || 0);
                const cashPercentage = totalSales > 0 ? ((cashSales / totalSales) * 100).toFixed(1) : 0;
                document.getElementById('cashPercentage').textContent = cashPercentage + '%';
            }
        })
        .catch(error => console.error('Error loading summary:', error));
}

        function loadProfitReport(startDate, endDate) {
            fetch(`../api/reports/profit_report.php?start_date=${startDate}&end_date=${endDate}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data) {
                        const report = data.data;
                        
                        document.getElementById('summaryExpenses').textContent = formatCurrency(report.total_expenses || 0);
                        document.getElementById('summaryNetProfit').textContent = formatCurrency(report.net_profit || 0);
                        document.getElementById('profitValue').textContent = formatCurrency(report.net_profit || 0);
                        
                        // Show profit margin
                        const profitMargin = report.profit_margin || 0;
                        const netProfitChange = document.getElementById('netProfitChange');
                        netProfitChange.textContent = `${profitMargin.toFixed(1)}% margin`;
                        netProfitChange.className = profitMargin > 0 ? 'change positive' : 'change negative';
                    }
                })
                .catch(error => {
                    console.error('Error loading profit report:', error);
                });
        }

        function loadStockReport() {
            fetch('../api/reports/stock_report.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data) {
                        const stats = data.data;
                        document.getElementById('stockValue').textContent = formatCurrency(stats.total_stock_value || 0);
                    }
                })
                .catch(error => {
                    console.error('Error loading stock report:', error);
                });
        }

        function loadCashierCount() {
            fetch('../api/users/read.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data) {
                        const cashiers = data.data.filter(u => u.role === 'Cashier' && u.is_active == 1);
                        document.getElementById('cashierCount').textContent = cashiers.length;
                    }
                })
                .catch(error => {
                    console.error('Error loading cashier count:', error);
                });
        }

        function showPaymentBreakdown() {
            const startDate = document.getElementById('startDate').value;
            const endDate = document.getElementById('endDate').value;
            
            fetch(`../api/reports/sales_by_payment.php?start_date=${startDate}&end_date=${endDate}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data) {
                        let message = 'Payment Methods Breakdown:\n\n';
                        data.data.forEach(payment => {
                            message += `${payment.payment_method}: ${formatCurrency(payment.total_amount)} (${payment.transaction_count} transactions)\n`;
                        });
                        alert(message);
                    }
                })
                .catch(error => {
                    console.error('Error loading payment breakdown:', error);
                    alert('Error loading payment breakdown');
                });
        }

        function showTopProducts() {
            const startDate = document.getElementById('startDate').value;
            const endDate = document.getElementById('endDate').value;
            
            alert('Top Products report feature coming soon!\n\nThis will show:\n- Best selling products\n- Revenue by product\n- Product performance metrics');
        }

        function formatCurrency(amount) {
            return '<?php echo CURRENCY_SYMBOL; ?> ' + parseFloat(amount).toLocaleString('en-US', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            });
        }
    </script>
</body>
</html>