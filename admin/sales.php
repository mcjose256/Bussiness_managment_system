<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireAdmin();

$user_name       = $_SESSION['name'];
$user_role       = $_SESSION['role'];
$currency_symbol = getCurrencySymbol();
$flash           = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Records &mdash; <?php echo htmlspecialchars(getSetting('business_name', BUSINESS_NAME)); ?></title>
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
        <div class="top-header">
            <div class="header-left">
                <h1>Sales Records</h1>
                <p>All sales transactions</p>
            </div>
            <div class="header-right">
                <span class="header-date"><?php echo date('l, d F Y'); ?></span>
                <a href="../pos/pos_terminal.php" class="btn btn-primary">+ New Sale</a>
            </div>
        </div>

        <div class="page-content">
            <?php if ($flash): ?>
                <div class="flash-message flash-<?php echo htmlspecialchars($flash['type']); ?>">
                    <?php echo htmlspecialchars($flash['message']); ?>
                </div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Today&rsquo;s Revenue</div>
                        <div class="stat-icon blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 0v20M17 8H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div>
                    </div>
                    <div class="stat-value" id="statToday">—</div>
                    <div class="stat-label">Sales today</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">This Month</div>
                        <div class="stat-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18M7 16l4-4 4 4 4-4"/></svg></div>
                    </div>
                    <div class="stat-value" id="statMonth">—</div>
                    <div class="stat-label">Monthly revenue</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Transactions</div>
                        <div class="stat-icon purple"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2"/></svg></div>
                    </div>
                    <div class="stat-value" id="statCount">—</div>
                    <div class="stat-label">Total today</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Voided Sales</div>
                        <div class="stat-icon red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M4.93 4.93l14.14 14.14"/></svg></div>
                    </div>
                    <div class="stat-value" id="statVoided">—</div>
                    <div class="stat-label">This month</div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-bar no-print">
                <div class="filter-group">
                    <label>Date From</label>
                    <input type="date" id="dateFrom" value="<?php echo date('Y-m-01'); ?>">
                </div>
                <div class="filter-group">
                    <label>Date To</label>
                    <input type="date" id="dateTo" value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="filter-group">
                    <label>Payment Method</label>
                    <select id="filterPayment">
                        <option value="">All Methods</option>
                        <option value="Cash">Cash</option>
                        <option value="Mobile Money">Mobile Money</option>
                        <option value="Card">Card</option>
                    </select>
                </div>
                <button class="btn btn-primary" onclick="loadSales()">Filter</button>
                <button class="btn btn-outline" onclick="resetFilters()">Reset</button>
                <button class="btn btn-outline no-print" onclick="window.print()">Print</button>
            </div>

            <!-- Table -->
            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>Sale ID</th>
                            <th>Date &amp; Time</th>
                            <th>Cashier</th>
                            <th>Items</th>
                            <th>Amount</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th class="no-print">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="salesTableBody">
                        <tr><td colspan="8"><div class="loading-state"><span class="loading-dots">Loading</span></div></td></tr>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</div>

<script>
const CURRENCY = '<?php echo CURRENCY_SYMBOL; ?>';
function fmt(n) { return CURRENCY + ' ' + Math.round(parseFloat(n)||0).toLocaleString('en-UG'); }
function fmtDate(d) { return new Date(d).toLocaleString('en-UG', {day:'2-digit',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'}); }

async function loadSales() {
    const from = document.getElementById('dateFrom').value;
    const to   = document.getElementById('dateTo').value;
    const pay  = document.getElementById('filterPayment').value;
    const tbody = document.getElementById('salesTableBody');
    tbody.innerHTML = '<tr><td colspan="8"><div class="loading-state"><span class="loading-dots">Loading</span></div></td></tr>';

    try {
        const r = await fetch(`../api/sales/get_by_date.php?start_date=${from}&end_date=${to}`);
        const d = await r.json();
        tbody.innerHTML = '';

        let rows = d.success && d.data ? d.data : [];
        if (pay) rows = rows.filter(s => s.payment_method === pay);

        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="8"><div class="empty-state">No sales found for the selected period.</div></td></tr>';
            return;
        }

        let todayTotal = 0, todayCount = 0;
        const today = new Date().toISOString().slice(0,10);

        rows.forEach(s => {
            if (s.sale_date && s.sale_date.startsWith(today) && s.status !== 'voided') {
                todayTotal += parseFloat(s.total_amount || 0);
                todayCount++;
            }
            const isVoided = (s.status || '').toLowerCase() === 'voided';
            const pmClass  = s.payment_method === 'Cash' ? 'payment-cash' : s.payment_method === 'Mobile Money' ? 'payment-mobile' : 'payment-card';
            const stClass  = isVoided ? 'status-voided' : 'status-completed';
            tbody.innerHTML += `
                <tr style="${isVoided ? 'background:var(--color-danger-bg);' : ''}">
                    <td><strong>#${s.sale_id}</strong></td>
                    <td>${fmtDate(s.sale_date)}</td>
                    <td>${s.cashier_name || 'N/A'}</td>
                    <td>
                        <div style="font-weight:500;font-size:12px;">${s.item_count || 0} item${s.item_count == 1 ? '' : 's'}</div>
                        <div style="font-size:11px;color:var(--gray-400);max-width:180px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="${s.items_summary || ''}">${s.items_summary || '—'}</div>
                    </td>
                    <td class="amount-red" style="${isVoided ? 'text-decoration:line-through;' : 'color:var(--color-success);'}">${fmt(s.total_amount)}</td>
                    <td><span class="badge ${pmClass}">${s.payment_method}</span></td>
                    <td><span class="badge ${stClass}">${s.status || 'completed'}</span></td>
                    <td class="no-print" style="white-space:nowrap;">
                        <a href="view_sale.php?id=${s.sale_id}" class="btn btn-outline btn-sm">View</a>
                        <a href="../pos/sale_receipt.php?id=${s.sale_id}" target="_blank" class="btn btn-outline btn-sm" style="margin-left:5px;">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="vertical-align:middle;margin-right:3px;"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>Receipt
                        </a>
                    </td>
                </tr>`;
        });

        document.getElementById('statToday').textContent  = fmt(todayTotal);
        document.getElementById('statCount').textContent  = todayCount;
    } catch(e) {
        tbody.innerHTML = '<tr><td colspan="8"><div class="empty-state">Error loading sales data.</div></td></tr>';
    }
}

function resetFilters() {
    document.getElementById('dateFrom').value = new Date().toISOString().slice(0,8) + '01';
    document.getElementById('dateTo').value   = new Date().toISOString().slice(0,10);
    document.getElementById('filterPayment').value = '';
    loadSales();
}

// Load monthly stats
async function loadStats() {
    try {
        const month = new Date().toISOString().slice(0,7);
        const r = await fetch(`../api/sales/get_by_date.php?start_date=${month}-01&end_date=${new Date().toISOString().slice(0,10)}`);
        const d = await r.json();
        if (d.success && d.data) {
            let total = 0, voided = 0;
            d.data.forEach(s => {
                if (s.status === 'voided') voided++;
                else total += parseFloat(s.total_amount || 0);
            });
            document.getElementById('statMonth').textContent  = fmt(total);
            document.getElementById('statVoided').textContent = voided;
        }
    } catch(e) {}
}

loadSales();
loadStats();
</script>
</body>
</html>
