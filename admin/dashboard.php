<?php
/**
 * Admin Dashboard - Joetech Business Management System v2.0
 * Real-time sales and profit monitoring
 */

require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireAdmin();

$database = new Database();
$db = $database->getConnection();

$user_name = $_SESSION['name'];
$user_role = $_SESSION['role'];
$user_id   = $_SESSION['user_id'];
$today     = date('Y-m-d');
$flash     = getFlashMessage();

$greeting = 'Good ' . (date('H') < 12 ? 'morning' : (date('H') < 17 ? 'afternoon' : 'evening'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard &mdash; <?php echo htmlspecialchars(getSetting('business_name', BUSINESS_NAME)); ?></title>
    <link rel="icon" type="image/png" href="../favicon.php">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600&family=Fraunces:opsz,wght@9..144,400;9..144,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

<div class="admin-layout">

    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">

        <!-- Top Header -->
        <div class="top-header">
            <div class="header-left">
                <h1>Dashboard</h1>
                <p><?php echo $greeting; ?>, <?php echo htmlspecialchars($user_name); ?>. Here&rsquo;s what&rsquo;s happening today.</p>
            </div>
            <div class="header-right">
                <span class="header-date"><?php echo date('l, d F Y'); ?></span>
                <a href="../pos/pos_terminal.php" class="btn btn-primary">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                    New Sale
                </a>
            </div>
        </div>

        <!-- Dashboard Body -->
        <div class="dashboard-content">

            <?php if ($flash): ?>
                <div class="flash-message flash-<?php echo htmlspecialchars($flash['type']); ?>">
                    <?php echo htmlspecialchars($flash['message']); ?>
                </div>
            <?php endif; ?>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <a href="products.php" class="quick-action-btn">
                    <div class="quick-action-icon blue">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                    </div>
                    <div class="quick-action-text">
                        <h4>Add Product</h4>
                        <p>Manage inventory</p>
                    </div>
                </a>
                <a href="service_orders.php" class="quick-action-btn">
                    <div class="quick-action-icon green">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                    </div>
                    <div class="quick-action-text">
                        <h4>New Service Order</h4>
                        <p>Create a project</p>
                    </div>
                </a>
                <a href="expenses.php" class="quick-action-btn">
                    <div class="quick-action-icon orange">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 0v20M17 8H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    </div>
                    <div class="quick-action-text">
                        <h4>Record Expense</h4>
                        <p>Track spending</p>
                    </div>
                </a>
                <a href="reports.php" class="quick-action-btn">
                    <div class="quick-action-icon red">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18M7 16l4-4 4 4 4-4"/></svg>
                    </div>
                    <div class="quick-action-text">
                        <h4>View Reports</h4>
                        <p>Analytics &amp; insights</p>
                    </div>
                </a>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Today&rsquo;s Sales</div>
                        <div class="stat-icon blue">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 0v20M17 8H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                        </div>
                    </div>
                    <div class="stat-value" id="todaySales"><span class="loading-dots">Loading</span></div>
                    <div class="stat-label">Total revenue today</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Today&rsquo;s Profit</div>
                        <div class="stat-icon green">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21l9-18 9 18M6 15h12"/></svg>
                        </div>
                    </div>
                    <div class="stat-value" id="todayProfit"><span class="loading-dots">Loading</span></div>
                    <div class="stat-label">Net profit today</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Transactions</div>
                        <div class="stat-icon purple">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2m-6 9l2 2 4-4"/></svg>
                        </div>
                    </div>
                    <div class="stat-value" id="todayTransactions"><span class="loading-dots">Loading</span></div>
                    <div class="stat-label">Sales count today</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Today&rsquo;s Expenses</div>
                        <div class="stat-icon red">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
                        </div>
                    </div>
                    <div class="stat-value" id="todayExpenses"><span class="loading-dots">Loading</span></div>
                    <div class="stat-label">Total expenses today</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Cash Sales</div>
                        <div class="stat-icon green">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"/><path d="M12 12a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm-6 0H2m16 0h4"/></svg>
                        </div>
                    </div>
                    <div class="stat-value" id="cashSales"><span class="loading-dots">Loading</span></div>
                    <div class="stat-label">Cash payments today</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Mobile Money</div>
                        <div class="stat-icon blue">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2"/><path d="M12 18h.01"/></svg>
                        </div>
                    </div>
                    <div class="stat-value" id="mobileMoneySales"><span class="loading-dots">Loading</span></div>
                    <div class="stat-label">Mobile payments today</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Low Stock Items</div>
                        <div class="stat-icon orange">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0zM12 9v4m0 4h.01"/></svg>
                        </div>
                    </div>
                    <div class="stat-value" id="lowStockCount"><span class="loading-dots">Loading</span></div>
                    <div class="stat-label">Items need restock</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Active Service Orders</div>
                        <div class="stat-icon purple">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                        </div>
                    </div>
                    <div class="stat-value" id="activeServiceOrders"><span class="loading-dots">Loading</span></div>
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
                            <a href="sales.php">View all &rarr;</a>
                        </div>
                    </h3>
                    <div id="recentSalesTable">
                        <div class="loading-state"><span class="loading-dots">Loading sales data</span></div>
                    </div>
                </div>

                <!-- Low Stock Alerts -->
                <div class="content-card">
                    <h3>
                        Stock Alerts
                        <div class="card-actions">
                            <a href="stock_management.php">Manage &rarr;</a>
                        </div>
                    </h3>
                    <div id="lowStockAlerts">
                        <div class="loading-state"><span class="loading-dots">Loading alerts</span></div>
                    </div>
                </div>

            </div>

        </div><!-- /.dashboard-content -->
    </div><!-- /.main-content -->
</div><!-- /.admin-layout -->

<script>
const CURRENCY = '<?php echo CURRENCY_SYMBOL; ?>';
const TODAY    = '<?php echo $today; ?>';

function formatCurrency(amount) {
    return CURRENCY + ' ' + Math.round(parseFloat(amount) || 0).toLocaleString('en-UG');
}

function formatTime(dateString) {
    return new Date(dateString).toLocaleTimeString('en-UG', { hour: '2-digit', minute: '2-digit' });
}

function setText(id, text) {
    const el = document.getElementById(id);
    if (el) el.innerHTML = text;
}

async function loadDashboard() {
    // Sales & profit stats
    try {
        const r = await fetch('../api/reports/daily_sales.php?date=' + TODAY);
        const d = await r.json();
        if (d.success && d.data) {
            const s = d.data;
            setText('todaySales',        formatCurrency(s.total_sales        || 0));
            setText('todayProfit',       formatCurrency(s.total_profit       || 0));
            setText('todayTransactions', s.total_transactions || 0);
            setText('cashSales',         formatCurrency(s.cash_sales         || 0));
            setText('mobileMoneySales',  formatCurrency(s.mobile_money_sales || 0));
        } else {
            ['todaySales','todayProfit','todayTransactions','cashSales','mobileMoneySales']
                .forEach(id => setText(id, id === 'todayTransactions' ? '0' : CURRENCY + ' 0'));
        }
    } catch(e) {
        ['todaySales','todayProfit','cashSales','mobileMoneySales'].forEach(id => setText(id, CURRENCY + ' 0'));
        setText('todayTransactions', '0');
    }

    // Expenses
    try {
        const r = await fetch('../api/expenses/read.php?date=' + TODAY);
        const d = await r.json();
        let total = 0;
        if (d.success && Array.isArray(d.data)) d.data.forEach(e => total += parseFloat(e.amount) || 0);
        setText('todayExpenses', formatCurrency(total));
    } catch(e) { setText('todayExpenses', CURRENCY + ' 0'); }

    // Low stock
    try {
        const r = await fetch('../api/products/low_stock.php');
        const d = await r.json();
        if (d.success && Array.isArray(d.data)) {
            setText('lowStockCount', d.data.length);
            if (d.data.length > 0) {
                const html = d.data.slice(0, 5).map(p => `
                    <div class="alert-item">
                        <div class="alert-info">
                            <h4>${p.product_name}</h4>
                            <p>${p.category || 'General'}</p>
                        </div>
                        <div class="alert-stock">${p.stock_quantity}</div>
                    </div>`).join('');
                setText('lowStockAlerts', html);
            } else {
                setText('lowStockAlerts', '<div class="empty-state">All stock levels are healthy.</div>');
            }
        } else {
            setText('lowStockCount', '0');
            setText('lowStockAlerts', '<div class="empty-state">No items need restock.</div>');
        }
    } catch(e) {
        setText('lowStockCount', '0');
        setText('lowStockAlerts', '<div class="empty-state">Unable to load alerts.</div>');
    }

    // Recent sales
    try {
        const r = await fetch('../api/sales/read.php?limit=7');
        const d = await r.json();
        if (d.success && d.data && d.data.length > 0) {
            const rows = d.data.map(sale => {
                const pmClass = sale.payment_method === 'Cash' ? 'payment-cash'
                              : sale.payment_method === 'Mobile Money' ? 'payment-mobile'
                              : 'payment-card';
                return `<tr>
                    <td>#${sale.sale_id}</td>
                    <td>${sale.cashier_name || 'N/A'}</td>
                    <td class="amount-cell">${formatCurrency(sale.total_amount)}</td>
                    <td><span class="payment-badge ${pmClass}">${sale.payment_method}</span></td>
                    <td>${formatTime(sale.sale_date)}</td>
                </tr>`;
            }).join('');
            setText('recentSalesTable', `
                <table class="sales-table">
                    <thead><tr>
                        <th>Sale ID</th><th>Cashier</th><th>Amount</th><th>Payment</th><th>Time</th>
                    </tr></thead>
                    <tbody>${rows}</tbody>
                </table>`);
        } else {
            setText('recentSalesTable', '<div class="empty-state">No sales recorded today.</div>');
        }
    } catch(e) {
        setText('recentSalesTable', '<div class="empty-state">Unable to load sales data.</div>');
    }

    // Service orders
    try {
        const r = await fetch('../api/service_orders/statistics.php');
        const d = await r.json();
        setText('activeServiceOrders', d.data?.active_orders ?? d.active ?? '0');
    } catch(e) { setText('activeServiceOrders', '0'); }
}

loadDashboard();
setInterval(loadDashboard, 30000);
</script>

</body>
</html>
