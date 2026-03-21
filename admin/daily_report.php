<?php
/**
 * Daily Sales Report - Joetech BMS v2.0
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireAdmin();
$user_name    = $_SESSION['name'];
$businessName = getSetting('business_name', BUSINESS_NAME);
$businessAddr = getSetting('business_address', BUSINESS_ADDRESS);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Report &mdash; <?php echo htmlspecialchars($businessName); ?></title>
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
        <div class="top-header no-print">
            <div class="header-left">
                <h1>Daily Sales Report</h1>
                <p>Detailed breakdown by day</p>
            </div>
            <div class="header-right">
                <span class="header-date"><?php echo date('l, d F Y'); ?></span>
                <button class="btn btn-outline no-print" onclick="window.print()">Print Report</button>
            </div>
        </div>

        <div class="page-content">

            <!-- Print header -->
            <div class="print-only" style="text-align:center;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #ccc;">
                <h2 style="font-size:18px;"><?php echo htmlspecialchars($businessName); ?></h2>
                <p style="font-size:12px;color:#666;"><?php echo htmlspecialchars($businessAddr); ?></p>
                <h3 style="margin-top:8px;">Daily Sales Report</h3>
                <p id="printDateLabel" style="font-size:12px;"></p>
            </div>

            <!-- Filter -->
            <div class="filter-bar no-print">
                <div class="filter-group">
                    <label>Date</label>
                    <input type="date" id="reportDate" value="<?php echo date('Y-m-d'); ?>">
                </div>
                <button class="btn btn-primary" onclick="loadReport()">Generate</button>
                <button class="btn btn-outline" onclick="window.print()">Print</button>
            </div>

            <!-- Summary cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Total Sales</div>
                        <div class="stat-icon blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 0v20M17 8H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div>
                    </div>
                    <div class="stat-value" id="statSales">—</div>
                    <div class="stat-label">Revenue for the day</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Gross Profit</div>
                        <div class="stat-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21l9-18 9 18M6 15h12"/></svg></div>
                    </div>
                    <div class="stat-value" id="statProfit">—</div>
                    <div class="stat-label">From sales</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Transactions</div>
                        <div class="stat-icon purple"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2"/></svg></div>
                    </div>
                    <div class="stat-value" id="statCount">—</div>
                    <div class="stat-label">Sales count</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Cash Sales</div>
                        <div class="stat-icon orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"/><path d="M12 12a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm-6 0H2m16 0h4"/></svg></div>
                    </div>
                    <div class="stat-value" id="statCash">—</div>
                    <div class="stat-label">Cash payments</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Mobile Money</div>
                        <div class="stat-icon blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2"/><path d="M12 18h.01"/></svg></div>
                    </div>
                    <div class="stat-value" id="statMobile">—</div>
                    <div class="stat-label">Mobile payments</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Avg. Sale Value</div>
                        <div class="stat-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18M7 16l4-4 4 4 4-4"/></svg></div>
                    </div>
                    <div class="stat-value" id="statAvg">—</div>
                    <div class="stat-label">Per transaction</div>
                </div>
            </div>

            <!-- Transactions table -->
            <p class="section-title">All Transactions</p>
            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>Sale ID</th>
                            <th>Time</th>
                            <th>Cashier</th>
                            <th>Items</th>
                            <th>Payment</th>
                            <th>Amount</th>
                            <th>Profit</th>
                            <th>Status</th>
                            <th class="no-print">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="transactionsBody">
                        <tr><td colspan="9"><div class="empty-state">Select a date and click Generate.</div></td></tr>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</div>

<script>
const CURRENCY = '<?php echo CURRENCY_SYMBOL; ?>';
function fmt(n) { return CURRENCY + ' ' + Math.round(parseFloat(n)||0).toLocaleString('en-UG'); }
function fmtTime(d) { return new Date(d).toLocaleTimeString('en-UG', {hour:'2-digit', minute:'2-digit'}); }

async function loadReport() {
    const date  = document.getElementById('reportDate').value;
    const tbody = document.getElementById('transactionsBody');
    document.getElementById('printDateLabel').textContent = 'Date: ' + date;
    tbody.innerHTML = '<tr><td colspan="9"><div class="loading-state"><span class="loading-dots">Loading</span></div></td></tr>';

    try {
        const r = await fetch(`../api/reports/daily_sales.php?date=${date}`);
        const d = await r.json();

        if (d.success && d.data) {
            const s = d.data;
            const avg = s.total_transactions > 0 ? s.total_sales / s.total_transactions : 0;
            document.getElementById('statSales').textContent  = fmt(s.total_sales || 0);
            document.getElementById('statProfit').textContent = fmt(s.total_profit || 0);
            document.getElementById('statCount').textContent  = s.total_transactions || 0;
            document.getElementById('statCash').textContent   = fmt(s.cash_sales || 0);
            document.getElementById('statMobile').textContent = fmt(s.mobile_money_sales || 0);
            document.getElementById('statAvg').textContent    = fmt(avg);
        }

        // Load transactions for the day
        const r2 = await fetch(`../api/sales/get_by_date.php?start_date=${date}&end_date=${date}`);
        const d2 = await r2.json();
        tbody.innerHTML = '';

        if (d2.success && d2.data && d2.data.length) {
            d2.data.forEach(s => {
                const pmCls  = s.payment_method === 'Cash' ? 'payment-cash' : s.payment_method === 'Mobile Money' ? 'payment-mobile' : 'payment-card';
                const stCls  = s.status === 'voided' ? 'status-voided' : 'status-completed';
                tbody.innerHTML += `<tr>
                    <td><strong>#${s.sale_id}</strong></td>
                    <td>${fmtTime(s.sale_date)}</td>
                    <td>${s.cashier_name || '—'}</td>
                    <td>${s.item_count || '—'}</td>
                    <td><span class="badge ${pmCls}">${s.payment_method}</span></td>
                    <td class="${s.status === 'voided' ? 'amount-red' : 'amount-cell'}">${fmt(s.total_amount)}</td>
                    <td style="color:var(--accent);font-weight:500;">${fmt(s.total_profit || 0)}</td>
                    <td><span class="badge ${stCls}">${s.status || 'completed'}</span></td>
                    <td class="no-print">
                        <a href="view_sale.php?id=${s.sale_id}" class="btn btn-outline btn-sm">View</a>
                        <a href="../pos/sale_receipt.php?id=${s.sale_id}" target="_blank" class="btn btn-outline btn-sm" style="margin-left:4px;">Receipt</a>
                    </td>
                </tr>`;
            });
        } else {
            tbody.innerHTML = '<tr><td colspan="9"><div class="empty-state">No transactions found for this date.</div></td></tr>';
        }
    } catch(e) {
        tbody.innerHTML = '<tr><td colspan="9"><div class="empty-state">Error loading report.</div></td></tr>';
    }
}

// Auto-load today on page open
loadReport();
</script>
</body>
</html>
