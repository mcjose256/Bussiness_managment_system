<?php
/**
 * Cashier Performance Report - Joetech BMS v2.0
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireAdmin();
$businessName = getSetting('business_name', BUSINESS_NAME);
$businessAddr = getSetting('business_address', BUSINESS_ADDRESS);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cashier Report &mdash; <?php echo htmlspecialchars($businessName); ?></title>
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
                <h1>Cashier Performance</h1>
                <p>Compare sales across all cashiers</p>
            </div>
            <div class="header-right">
                <span class="header-date"><?php echo date('l, d F Y'); ?></span>
                <button class="btn btn-outline" onclick="window.print()">Print Report</button>
            </div>
        </div>

        <div class="page-content">

            <!-- Print header -->
            <div class="print-only" style="text-align:center;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #ccc;">
                <h2><?php echo htmlspecialchars($businessName); ?></h2>
                <p style="font-size:12px;color:#666;"><?php echo htmlspecialchars($businessAddr); ?></p>
                <h3 style="margin-top:8px;">Cashier Performance Report</h3>
                <p id="printPeriod" style="font-size:12px;"></p>
            </div>

            <!-- Filter -->
            <div class="filter-bar no-print">
                <div class="filter-group">
                    <label>From</label>
                    <input type="date" id="dateFrom" value="<?php echo date('Y-m-01'); ?>">
                </div>
                <div class="filter-group">
                    <label>To</label>
                    <input type="date" id="dateTo" value="<?php echo date('Y-m-d'); ?>">
                </div>
                <button class="btn btn-primary" onclick="loadReport()">Generate</button>
            </div>

            <!-- Cashier comparison table -->
            <p class="section-title">Performance by Cashier</p>
            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>Cashier</th>
                            <th style="text-align:right;">Transactions</th>
                            <th style="text-align:right;">Total Sales</th>
                            <th style="text-align:right;">Total Profit</th>
                            <th style="text-align:right;">Avg. Sale</th>
                            <th style="text-align:right;">Cash</th>
                            <th style="text-align:right;">Mobile Money</th>
                            <th style="text-align:center;">Share</th>
                        </tr>
                    </thead>
                    <tbody id="cashierBody">
                        <tr><td colspan="8"><div class="empty-state">Select a period and click Generate.</div></td></tr>
                    </tbody>
                </table>
            </div>

            <!-- Per-cashier transaction breakdown -->
            <div id="breakdownSection"></div>

        </div>
    </div>
</div>

<script>
const CURRENCY = '<?php echo CURRENCY_SYMBOL; ?>';
function fmt(n) { return CURRENCY + ' ' + Math.round(parseFloat(n)||0).toLocaleString('en-UG'); }

async function loadReport() {
    const from  = document.getElementById('dateFrom').value;
    const to    = document.getElementById('dateTo').value;
    const tbody = document.getElementById('cashierBody');
    document.getElementById('printPeriod').textContent = `Period: ${from} to ${to}`;
    tbody.innerHTML = '<tr><td colspan="8"><div class="loading-state"><span class="loading-dots">Loading</span></div></td></tr>';
    document.getElementById('breakdownSection').innerHTML = '';

    try {
        // Fetch all sales for the period + all users in parallel
        const [salesRes, usersRes] = await Promise.all([
            fetch(`../api/sales/get_by_date.php?start_date=${from}&end_date=${to}`),
            fetch(`../api/users/read.php`)
        ]);

        const salesData = await salesRes.json();
        const usersData = await usersRes.json();

        tbody.innerHTML = '';

        if (!salesData.success || !salesData.data || !salesData.data.length) {
            tbody.innerHTML = '<tr><td colspan="8"><div class="empty-state">No sales found for this period.</div></td></tr>';
            return;
        }

        // Build a map of user roles keyed by user_id
        const userRoles = {};
        if (usersData.success && usersData.data) {
            usersData.data.forEach(u => { userRoles[u.user_id] = u.role; });
        }

        // Aggregate sales by cashier — skip voided sales
        const cashierMap = {};
        salesData.data.forEach(sale => {
            if ((sale.status || '').toLowerCase() === 'voided') return;
            const id   = sale.cashier_id;
            const name = sale.cashier_name || 'Unknown';
            if (!cashierMap[id]) {
                cashierMap[id] = {
                    cashier_id:        id,
                    cashier_name:      name,
                    role:              userRoles[id] || 'Cashier',
                    transaction_count: 0,
                    total_sales:       0,
                    total_profit:      0,
                    cash_sales:        0,
                    mobile_sales:      0,
                };
            }
            const c = cashierMap[id];
            c.transaction_count++;
            c.total_sales  += parseFloat(sale.total_amount || 0);
            c.total_profit += parseFloat(sale.total_profit || 0);
            if (sale.payment_method === 'Cash')         c.cash_sales   += parseFloat(sale.total_amount || 0);
            if (sale.payment_method === 'Mobile Money') c.mobile_sales += parseFloat(sale.total_amount || 0);
        });

        const cashiers   = Object.values(cashierMap).sort((a, b) => b.total_sales - a.total_sales);
        const grandTotal  = cashiers.reduce((s, c) => s + c.total_sales,  0);
        const grandProfit = cashiers.reduce((s, c) => s + c.total_profit, 0);
        const grandCount  = cashiers.reduce((s, c) => s + c.transaction_count, 0);

        if (!cashiers.length) {
            tbody.innerHTML = '<tr><td colspan="8"><div class="empty-state">No cashier data found for this period.</div></td></tr>';
            return;
        }

        cashiers.forEach(c => {
            const share = grandTotal > 0 ? ((c.total_sales / grandTotal) * 100).toFixed(1) : 0;
            const avg   = c.transaction_count > 0 ? c.total_sales / c.transaction_count : 0;
            tbody.innerHTML += `<tr>
                <td>
                    <div style="display:flex;align-items:center;gap:9px;">
                        <div style="width:30px;height:30px;border-radius:50%;background:var(--accent-light);color:var(--accent);display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:600;flex-shrink:0;">${c.cashier_name.charAt(0).toUpperCase()}</div>
                        <div>
                            <div style="font-weight:500;">${c.cashier_name}</div>
                            <div style="font-size:11px;color:var(--gray-400);">${c.role}</div>
                        </div>
                    </div>
                </td>
                <td style="text-align:right;font-weight:600;">${c.transaction_count}</td>
                <td style="text-align:right;" class="amount-cell">${fmt(c.total_sales)}</td>
                <td style="text-align:right;color:var(--accent);font-weight:500;">${fmt(c.total_profit)}</td>
                <td style="text-align:right;color:var(--gray-600);">${fmt(avg)}</td>
                <td style="text-align:right;">${fmt(c.cash_sales)}</td>
                <td style="text-align:right;">${fmt(c.mobile_sales)}</td>
                <td style="text-align:center;">
                    <div style="display:flex;align-items:center;gap:6px;justify-content:center;">
                        <div style="width:60px;height:5px;background:var(--gray-100);border-radius:3px;overflow:hidden;">
                            <div style="width:${share}%;height:5px;background:var(--accent);border-radius:3px;"></div>
                        </div>
                        <span style="font-size:12px;font-weight:500;min-width:32px;">${share}%</span>
                    </div>
                </td>
            </tr>`;
        });

        // Grand total row
        tbody.innerHTML += `<tr style="background:var(--gray-50);">
            <td style="font-weight:600;">Total</td>
            <td style="text-align:right;font-weight:600;">${grandCount}</td>
            <td style="text-align:right;font-weight:700;" class="amount-cell">${fmt(grandTotal)}</td>
            <td style="text-align:right;font-weight:600;color:var(--accent);">${fmt(grandProfit)}</td>
            <td colspan="4"></td>
        </tr>`;

    } catch(e) {
        console.error('Cashier report error:', e);
        tbody.innerHTML = '<tr><td colspan="8"><div class="empty-state">Error loading report. Check console for details.</div></td></tr>';
    }
}

loadReport();
</script>
</body>
</html>
