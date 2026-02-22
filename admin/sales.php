<?php
/**
 * Sales History Page
 * View all sales transactions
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
    <title>Sales History - <?php echo APP_NAME; ?></title>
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
            display: flex;
            justify-content: space-between;
            align-items: center;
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

        /* Stats */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-box {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .stat-box h4 {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .stat-box .value {
            font-size: 28px;
            font-weight: 700;
            color: #333;
        }

        /* Filters */
        .filters {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 25px;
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

        /* Sales Table */
        .sales-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            overflow: hidden;
        }

        .sales-table {
            width: 100%;
            border-collapse: collapse;
        }

        .sales-table thead {
            background: #f8f9fa;
        }

        .sales-table th {
            padding: 15px;
            text-align: left;
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
            border-bottom: 2px solid #e0e0e0;
        }

        .sales-table td {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
            font-size: 14px;
            color: #333;
        }

        .sales-table tr:hover {
            background: #f8f9fa;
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
            color: #2e7d32;
        }

        .payment-mobile {
            background: #e3f2fd;
            color: #1976d2;
        }

        .payment-card {
            background: #f3e5f5;
            color: #7b1fa2;
        }

        .btn-action {
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-view {
            background: #e3f2fd;
            color: #1976d2;
        }

        .btn-view:hover {
            background: #1976d2;
            color: white;
        }

        .loading {
            text-align: center;
            padding: 40px;
            color: #667eea;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e0e0e0;
        }

        .modal-header h3 {
            font-size: 20px;
            color: #333;
        }

        .sale-detail-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .sale-detail-label {
            font-weight: 600;
            color: #666;
        }

        .sale-detail-value {
            color: #333;
        }

        .items-section {
            margin-top: 20px;
        }

        .items-section h4 {
            font-size: 16px;
            color: #333;
            margin-bottom: 15px;
        }

        .item-row {
            display: flex;
            justify-content: space-between;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 8px;
        }

        .btn-close {
            background: #667eea;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            margin-top: 20px;
            width: 100%;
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
                <h1>Sales History</h1>
                <p>View all sales transactions</p>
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
                    <h2>All Sales</h2>
                    <p>Complete sales transaction history</p>
                </div>
            </div>

            <!-- Stats -->
            <div class="stats-row">
                <div class="stat-box">
                    <h4>Total Sales</h4>
                    <div class="value" id="totalSales"><?php echo CURRENCY_SYMBOL; ?> 0</div>
                </div>
                <div class="stat-box">
                    <h4>Total Profit</h4>
                    <div class="value" id="totalProfit"><?php echo CURRENCY_SYMBOL; ?> 0</div>
                </div>
                <div class="stat-box">
                    <h4>Transactions</h4>
                    <div class="value" id="totalTransactions">0</div>
                </div>
                <div class="stat-box">
                    <h4>Average Sale</h4>
                    <div class="value" id="averageSale"><?php echo CURRENCY_SYMBOL; ?> 0</div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filters">
                <div class="filter-group">
                    <label>Start Date</label>
                    <input type="date" id="startDate" value="<?php echo date('Y-m-01'); ?>">
                </div>
                <div class="filter-group">
                    <label>End Date</label>
                    <input type="date" id="endDate" value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="filter-group">
                    <label>Payment Method</label>
                    <select id="paymentFilter">
                        <option value="">All Methods</option>
                        <option value="Cash">Cash</option>
                        <option value="Mobile Money">Mobile Money</option>
                        <option value="Card">Card</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Cashier</label>
                    <select id="cashierFilter">
                        <option value="">All Cashiers</option>
                    </select>
                </div>
                <div class="filter-group">
                    <button class="btn-filter" onclick="loadSales()">🔍 Filter</button>
                </div>
            </div>

            <!-- Sales Table -->
            <div class="sales-card">
                <div id="salesTableContainer">
                    <div class="loading">Loading sales...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sale Details Modal -->
    <div class="modal" id="saleModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Sale Details</h3>
            </div>
            <div id="saleDetailsContent">
                <!-- Details will be loaded here -->
            </div>
            <button class="btn-close" onclick="closeSaleModal()">Close</button>
        </div>
    </div>

    <script>
        let allSales = [];
        let cashiers = [];

        // Load data
        loadCashiers();
        loadSales();

        function loadCashiers() {
            fetch('../api/users/read.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data) {
                        cashiers = data.data;
                        
                        let html = '<option value="">All Cashiers</option>';
                        cashiers.forEach(user => {
                            html += `<option value="${user.user_id}">${user.name}</option>`;
                        });
                        document.getElementById('cashierFilter').innerHTML = html;
                    }
                });
        }

        function loadSales() {
            const startDate = document.getElementById('startDate').value;
            const endDate = document.getElementById('endDate').value;

            fetch(`../api/sales/get_by_date.php?start_date=${startDate}&end_date=${endDate}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data) {
                        allSales = data.data;
                        filterAndDisplaySales();
                        updateStats();
                    } else {
                        document.getElementById('salesTableContainer').innerHTML = 
                            '<div class="empty-state"><div style="font-size: 64px;">💰</div><p>No sales found</p></div>';
                    }
                })
                .catch(error => {
                    console.error('Error loading sales:', error);
                    document.getElementById('salesTableContainer').innerHTML = 
                        '<div class="empty-state"><p>Error loading sales</p></div>';
                });
        }

        function filterAndDisplaySales() {
            const paymentFilter = document.getElementById('paymentFilter').value;
            const cashierFilter = document.getElementById('cashierFilter').value;

            let filtered = allSales.filter(sale => {
                const matchesPayment = !paymentFilter || sale.payment_method === paymentFilter;
                const matchesCashier = !cashierFilter || sale.cashier_id == cashierFilter;
                return matchesPayment && matchesCashier;
            });

            displaySales(filtered);
        }

        function displaySales(sales) {
            if (sales.length === 0) {
                document.getElementById('salesTableContainer').innerHTML = 
                    '<div class="empty-state"><div style="font-size: 64px;">💰</div><p>No sales match your filters</p></div>';
                return;
            }

            let html = `
                <table class="sales-table">
                    <thead>
                        <tr>
                            <th>Sale ID</th>
                            <th>Date & Time</th>
                            <th>Cashier</th>
                            <th>Total Amount</th>
                            <th>Profit</th>
                            <th>Payment Method</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

            sales.forEach(sale => {
                const date = new Date(sale.sale_date).toLocaleString();
                const paymentClass = sale.payment_method === 'Cash' ? 'payment-cash' : 
                                   sale.payment_method === 'Mobile Money' ? 'payment-mobile' : 'payment-card';

                html += `
                    <tr>
                        <td style="font-weight: 600;">#${sale.sale_id}</td>
                        <td>${date}</td>
                        <td>${sale.cashier_name || 'Unknown'}</td>
                        <td style="font-weight: 600; color: #4caf50;">${formatCurrency(sale.total_amount)}</td>
                        <td style="font-weight: 600; color: #667eea;">${formatCurrency(sale.total_profit)}</td>
                        <td><span class="payment-badge ${paymentClass}">${sale.payment_method}</span></td>
                        <td>
                            <button class="btn-action btn-view" onclick="viewSale(${sale.sale_id})">View Details</button>
                        </td>
                    </tr>
                `;
            });

            html += '</tbody></table>';
            document.getElementById('salesTableContainer').innerHTML = html;
        }

        function updateStats() {
            const totalSales = allSales.reduce((sum, sale) => sum + parseFloat(sale.total_amount), 0);
            const totalProfit = allSales.reduce((sum, sale) => sum + parseFloat(sale.total_profit), 0);
            const totalTransactions = allSales.length;
            const averageSale = totalTransactions > 0 ? totalSales / totalTransactions : 0;

            document.getElementById('totalSales').textContent = formatCurrency(totalSales);
            document.getElementById('totalProfit').textContent = formatCurrency(totalProfit);
            document.getElementById('totalTransactions').textContent = totalTransactions;
            document.getElementById('averageSale').textContent = formatCurrency(averageSale);
        }

        function viewSale(saleId) {
            fetch(`../api/sales/get_by_id.php?id=${saleId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data) {
                        displaySaleDetails(data.data);
                    } else {
                        alert('Error loading sale details');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading sale details');
                });
        }

        function displaySaleDetails(sale) {
            const date = new Date(sale.sale_date).toLocaleString();
            
            let html = `
                <div class="sale-detail-row">
                    <span class="sale-detail-label">Sale ID:</span>
                    <span class="sale-detail-value">#${sale.sale_id}</span>
                </div>
                <div class="sale-detail-row">
                    <span class="sale-detail-label">Date & Time:</span>
                    <span class="sale-detail-value">${date}</span>
                </div>
                <div class="sale-detail-row">
                    <span class="sale-detail-label">Cashier:</span>
                    <span class="sale-detail-value">${sale.cashier_name}</span>
                </div>
                <div class="sale-detail-row">
                    <span class="sale-detail-label">Payment Method:</span>
                    <span class="sale-detail-value">${sale.payment_method}</span>
                </div>
                <div class="sale-detail-row">
                    <span class="sale-detail-label">Total Amount:</span>
                    <span class="sale-detail-value" style="font-weight: 700; color: #4caf50;">${formatCurrency(sale.total_amount)}</span>
                </div>
                <div class="sale-detail-row">
                    <span class="sale-detail-label">Total Profit:</span>
                    <span class="sale-detail-value" style="font-weight: 700; color: #667eea;">${formatCurrency(sale.total_profit)}</span>
                </div>

                <div class="items-section">
                    <h4>Items Sold</h4>
            `;

            if (sale.items && sale.items.length > 0) {
                sale.items.forEach(item => {
                    const itemTotal = item.selling_price * item.quantity_sold;
                    html += `
                        <div class="item-row">
                            <div>
                                <strong>${item.product_name}</strong><br>
                                <small>${item.quantity_sold} × ${formatCurrency(item.selling_price)}</small>
                            </div>
                            <div style="font-weight: 700;">${formatCurrency(itemTotal)}</div>
                        </div>
                    `;
                });
            } else {
                html += '<p>No items found</p>';
            }

            html += '</div>';

            document.getElementById('saleDetailsContent').innerHTML = html;
            document.getElementById('saleModal').classList.add('active');
        }

        function closeSaleModal() {
            document.getElementById('saleModal').classList.remove('active');
        }

        function formatCurrency(amount) {
            return '<?php echo CURRENCY_SYMBOL; ?> ' + parseFloat(amount).toLocaleString('en-US', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            });
        }

        // Close modal when clicking outside
        document.getElementById('saleModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeSaleModal();
            }
        });
    </script>
</body>
</html>