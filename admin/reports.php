<?php
/**
 * Reports & Analytics - Joetech BMS v2.0
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireAdmin();
$user_name = $_SESSION['name'];
$user_role = $_SESSION['role'];
$flash     = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports &amp; Analytics &mdash; <?php echo htmlspecialchars(getSetting('business_name', BUSINESS_NAME)); ?></title>
    <link rel="icon" type="image/png" href="../favicon.php">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600&family=Fraunces:opsz,wght@9..144,400;9..144,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        /* Report nav cards — page-specific only */
        .report-nav-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 14px;
            margin-bottom: 28px;
        }

        .report-nav-card {
            background: #fff;
            border: 0.5px solid var(--gray-200);
            border-radius: var(--r-lg);
            padding: 20px 22px;
            cursor: pointer;
            transition: border-color 0.12s, box-shadow 0.12s;
            text-decoration: none;
            display: block;
            border-top: 3px solid var(--gray-200);
        }

        .report-nav-card:hover {
            border-color: var(--gray-200);
            border-top-color: var(--accent);
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .report-nav-card.blue   { border-top-color: var(--accent); }
        .report-nav-card.green  { border-top-color: #639922; }
        .report-nav-card.orange { border-top-color: #EF9F27; }
        .report-nav-card.purple { border-top-color: #534AB7; }
        .report-nav-card.teal   { border-top-color: #1D9E75; }
        .report-nav-card.red    { border-top-color: #E24B4A; }

        .rnc-title { font-size: 14px; font-weight: 500; color: var(--gray-800); margin-bottom: 4px; }
        .rnc-desc  { font-size: 12px; color: var(--gray-400); margin-bottom: 14px; line-height: 1.5; }
        .rnc-value { font-family: var(--font-display); font-size: 22px; font-weight: 600; color: var(--gray-800); }
        .rnc-label { font-size: 11px; color: var(--gray-400); margin-top: 2px; text-transform: uppercase; letter-spacing: 0.5px; }

        /* Summary strip */
        .summary-strip {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 12px;
            margin-bottom: 24px;
        }

        .summary-item {
            background: #fff;
            border: 0.5px solid var(--gray-200);
            border-left: 3px solid var(--accent);
            border-radius: var(--r-md);
            padding: 14px 16px;
        }

        .summary-item h4 { font-size: 10px; font-weight: 500; color: var(--gray-400); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px; }
        .summary-item .value { font-family: var(--font-display); font-size: 18px; font-weight: 600; color: var(--gray-800); }
        .summary-item .change { font-size: 11px; margin-top: 3px; }
        .summary-item .change.positive { color: var(--color-success); }
        .summary-item .change.negative { color: var(--color-danger); }
    </style>
</head>
<body>
<div class="admin-layout">

    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="top-header">
            <div class="header-left">
                <h1>Reports &amp; Analytics</h1>
                <p>Comprehensive business insights</p>
            </div>
            <div class="header-right">
                <span class="header-date"><?php echo date('l, d F Y'); ?></span>
                <button class="btn btn-primary" onclick="loadAllReports()">Refresh</button>
            </div>
        </div>

        <div class="page-content">
            <?php if ($flash): ?>
                <div class="flash-message flash-<?php echo htmlspecialchars($flash['type']); ?>">
                    <?php echo htmlspecialchars($flash['message']); ?>
                </div>
            <?php endif; ?>

            <!-- Period filter -->
            <div class="filter-bar">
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
                <button class="btn btn-primary" onclick="loadAllReports()">Generate</button>
            </div>

            <!-- Summary strip -->
            <div class="summary-strip">
                <div class="summary-item" style="border-left-color:var(--accent)">
                    <h4>Total Sales</h4>
                    <div class="value" id="summaryTotalSales">—</div>
                </div>
                <div class="summary-item" style="border-left-color:#639922">
                    <h4>Gross Profit</h4>
                    <div class="value" id="summaryGrossProfit">—</div>
                </div>
                <div class="summary-item" style="border-left-color:#EF9F27">
                    <h4>Total Expenses</h4>
                    <div class="value" id="summaryExpenses">—</div>
                </div>
                <div class="summary-item" style="border-left-color:#534AB7">
                    <h4>Net Profit</h4>
                    <div class="value" id="summaryNetProfit">—</div>
                    <div class="change positive" id="netProfitChange"></div>
                </div>
                <div class="summary-item" style="border-left-color:#1D9E75">
                    <h4>Transactions</h4>
                    <div class="value" id="summaryTransactions">—</div>
                </div>
            </div>

            <!-- Report navigation cards -->
            <div class="report-nav-grid">
                <a href="daily_report.php" class="report-nav-card blue">
                    <div class="rnc-title">Daily Sales Report</div>
                    <div class="rnc-desc">Detailed daily transactions and performance metrics</div>
                    <div class="rnc-value" id="dailySalesValue">—</div>
                    <div class="rnc-label">Today&rsquo;s sales</div>
                </a>

                <a href="profit_report.php" class="report-nav-card green">
                    <div class="rnc-title">Profit Analysis</div>
                    <div class="rnc-desc">Gross profit, net profit, and margins by category</div>
                    <div class="rnc-value" id="profitValue">—</div>
                    <div class="rnc-label">Net profit this period</div>
                </a>

                <a href="cashier_report.php" class="report-nav-card orange">
                    <div class="rnc-title">Cashier Performance</div>
                    <div class="rnc-desc">Compare sales and performance across cashiers</div>
                    <div class="rnc-value" id="cashierCount">—</div>
                    <div class="rnc-label">Active cashiers</div>
                </a>

                <div class="report-nav-card purple" onclick="showPaymentBreakdown()" style="cursor:pointer;">
                    <div class="rnc-title">Payment Methods</div>
                    <div class="rnc-desc">Breakdown of cash, mobile money, and card payments</div>
                    <div class="rnc-value" id="cashPercentage">—</div>
                    <div class="rnc-label">Cash percentage</div>
                </div>

                <a href="stock_management.php" class="report-nav-card teal">
                    <div class="rnc-title">Stock Report</div>
                    <div class="rnc-desc">Inventory levels, stock value, and reorder alerts</div>
                    <div class="rnc-value" id="stockValue">—</div>
                    <div class="rnc-label">Total stock value</div>
                </a>

                <div class="report-nav-card red" onclick="showTopProducts()" style="cursor:pointer;">
                    <div class="rnc-title">Top Products</div>
                    <div class="rnc-desc">Best-selling products and revenue generators</div>
                    <div class="rnc-value" id="topProductCount">—</div>
                    <div class="rnc-label">Top sellers tracked</div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
const CURRENCY = '<?php echo CURRENCY_SYMBOL; ?>';
function fmt(n) { return CURRENCY + ' ' + Math.round(parseFloat(n)||0).toLocaleString('en-UG'); }
function fmtDate(d) { return d instanceof Date ? d.toISOString().split('T')[0] : d; }

loadAllReports();

function updateDateRange() {
    const period = document.getElementById('periodSelect').value;
    const today  = new Date();
    let s, e;
    switch(period) {
        case 'today':      s = e = fmtDate(today); break;
        case 'yesterday':  const yd = new Date(today); yd.setDate(yd.getDate()-1); s = e = fmtDate(yd); break;
        case 'this_week':  const ws = new Date(today); ws.setDate(today.getDate()-today.getDay()); s = fmtDate(ws); e = fmtDate(today); break;
        case 'last_week':  const le = new Date(today); le.setDate(today.getDate()-today.getDay()-1); const ls = new Date(le); ls.setDate(le.getDate()-6); s = fmtDate(ls); e = fmtDate(le); break;
        case 'this_month': s = fmtDate(new Date(today.getFullYear(),today.getMonth(),1)); e = fmtDate(today); break;
        case 'last_month': s = fmtDate(new Date(today.getFullYear(),today.getMonth()-1,1)); e = fmtDate(new Date(today.getFullYear(),today.getMonth(),0)); break;
        default: return;
    }
    document.getElementById('startDate').value = s;
    document.getElementById('endDate').value   = e;
}

function loadAllReports() {
    const s = document.getElementById('startDate').value;
    const e = document.getElementById('endDate').value;
    loadSalesSummary(s, e);
    loadProfitReport(s, e);
    loadStockReport();
    loadCashierCount();
}

async function loadSalesSummary(s, e) {
    try {
        const r = await fetch(`../api/reports/daily_sales.php?start_date=${s}&end_date=${e}`);
        const d = await r.json();
        if (d.success && d.data) {
            const data = d.data;
            document.getElementById('summaryTotalSales').textContent    = fmt(data.total_sales || 0);
            document.getElementById('summaryGrossProfit').textContent   = fmt(data.total_profit || 0);
            document.getElementById('summaryTransactions').textContent  = data.total_transactions || 0;
            document.getElementById('dailySalesValue').textContent      = fmt(data.total_sales || 0);
            const cashPct = data.total_sales > 0 ? ((data.cash_sales / data.total_sales) * 100).toFixed(1) : 0;
            document.getElementById('cashPercentage').textContent = cashPct + '%';
        }
    } catch(e) {}
}

async function loadProfitReport(s, e) {
    try {
        const r = await fetch(`../api/reports/profit_report.php?start_date=${s}&end_date=${e}`);
        const d = await r.json();
        if (d.success && d.data) {
            document.getElementById('summaryExpenses').textContent  = fmt(d.data.total_expenses || 0);
            document.getElementById('summaryNetProfit').textContent = fmt(d.data.net_profit || 0);
            document.getElementById('profitValue').textContent      = fmt(d.data.net_profit || 0);
            const margin = parseFloat(d.data.profit_margin || 0);
            const el = document.getElementById('netProfitChange');
            el.textContent  = margin.toFixed(1) + '% margin';
            el.className    = 'change ' + (margin >= 0 ? 'positive' : 'negative');
        }
    } catch(e) {}
}

async function loadStockReport() {
    try {
        const r = await fetch('../api/reports/stock_report.php');
        const d = await r.json();
        if (d.success && d.data) document.getElementById('stockValue').textContent = fmt(d.data.total_stock_value || 0);
    } catch(e) {}
}

async function loadCashierCount() {
    try {
        const r = await fetch('../api/users/read.php');
        const d = await r.json();
        if (d.success && d.data) {
            document.getElementById('cashierCount').textContent     = d.data.filter(u => u.role === 'Cashier' && u.is_active == 1).length;
            document.getElementById('topProductCount').textContent  = d.data.length;
        }
    } catch(e) {}
}

async function showPaymentBreakdown() {
    const s = document.getElementById('startDate').value;
    const e = document.getElementById('endDate').value;
    try {
        const r = await fetch(`../api/reports/sales_by_payment.php?start_date=${s}&end_date=${e}`);
        const d = await r.json();
        if (d.success && d.data) {
            let msg = 'Payment Methods Breakdown\n\n';
            d.data.forEach(p => { msg += `${p.payment_method}: ${fmt(p.total_amount)} (${p.transaction_count} transactions)\n`; });
            alert(msg);
        }
    } catch(e) {}
}

function showTopProducts() {
    alert('Top Products report coming soon!\n\nThis will show best-selling products, revenue by product, and performance metrics.');
}
</script>
</body>
</html>
