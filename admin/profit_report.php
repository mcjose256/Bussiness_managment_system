<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireAdmin();
$user_name        = $_SESSION['name'];
$user_role        = $_SESSION['role'];
$business_name    = getSetting('business_name', BUSINESS_NAME);
$business_address = getSetting('business_address', BUSINESS_ADDRESS);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profit Analysis &mdash; <?php echo htmlspecialchars($business_name); ?></title>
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
                <h1>Profit &amp; Loss Analysis</h1>
                <p>Monitor real business earnings</p>
            </div>
            <div class="header-right">
                <span class="header-date"><?php echo date('l, d F Y'); ?></span>
                <button class="btn btn-outline" onclick="window.print()">Print Report</button>
            </div>
        </div>

        <div class="page-content">

            <!-- Print header -->
            <div class="print-only">
                <h2><?php echo htmlspecialchars($business_name); ?></h2>
                <p><?php echo htmlspecialchars($business_address); ?></p>
                <hr style="margin:12px 0;">
                <h3>Profit &amp; Loss Statement</h3>
                <p id="printDateRange"></p>
            </div>

            <!-- Filter -->
            <div class="filter-bar no-print">
                <div class="filter-group">
                    <label>Start Date</label>
                    <input type="date" id="start_date" value="<?php echo date('Y-m-01'); ?>">
                </div>
                <div class="filter-group">
                    <label>End Date</label>
                    <input type="date" id="end_date" value="<?php echo date('Y-m-d'); ?>">
                </div>
                <button class="btn btn-primary" onclick="loadProfitReport()">Generate Analysis</button>
            </div>

            <!-- Summary cards -->
            <div class="report-grid">
                <div class="report-card card-revenue">
                    <h4>Gross Revenue</h4>
                    <div class="value" id="revVal">—</div>
                </div>
                <div class="report-card card-profit">
                    <h4>Gross Profit</h4>
                    <div class="value" id="grossVal">—</div>
                </div>
                <div class="report-card card-expenses">
                    <h4>Total Expenses</h4>
                    <div class="value" id="expVal">—</div>
                </div>
                <div class="report-card card-net">
                    <h4>Net Profit</h4>
                    <div class="value" id="netVal">—</div>
                    <small id="marginVal" style="font-size:12px;font-weight:500;color:var(--color-success)"></small>
                </div>
            </div>

            <!-- Breakdown table -->
            <p class="section-title">Profit Breakdown by Category</p>
            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Revenue</th>
                            <th>Direct Profit</th>
                            <th>Contribution</th>
                        </tr>
                    </thead>
                    <tbody id="categoryTable">
                        <tr><td colspan="4"><div class="empty-state">Click Generate Analysis to load data.</div></td></tr>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</div>

<script>
const CURRENCY = '<?php echo CURRENCY_SYMBOL; ?>';
function fmt(n) { return CURRENCY + ' ' + Math.round(parseFloat(n)||0).toLocaleString('en-UG'); }

document.addEventListener('DOMContentLoaded', loadProfitReport);

async function loadProfitReport() {
    const start = document.getElementById('start_date').value;
    const end   = document.getElementById('end_date').value;
    document.getElementById('printDateRange').textContent = `Period: ${start} to ${end}`;

    try {
        const r = await fetch(`../api/reports/profit_analysis.php?start_date=${start}&end_date=${end}`);
        const data = await r.json();

        if (data.success) {
            const s = data.data.summary;
            document.getElementById('revVal').textContent   = fmt(s.revenue);
            document.getElementById('grossVal').textContent = fmt(s.gross_profit);
            document.getElementById('expVal').textContent   = fmt(s.total_expenses);
            document.getElementById('netVal').textContent   = fmt(s.net_profit);
            document.getElementById('marginVal').textContent = s.margin + '% net margin';

            const tbody = document.getElementById('categoryTable');
            tbody.innerHTML = '';

            if (!data.data.categories.length) {
                tbody.innerHTML = '<tr><td colspan="4"><div class="empty-state">No transaction data found for this period.</div></td></tr>';
                return;
            }

            data.data.categories.forEach(c => {
                const contribution = s.gross_profit > 0
                    ? ((c.category_profit / s.gross_profit) * 100).toFixed(1) + '%'
                    : '0%';
                tbody.innerHTML += `
                    <tr>
                        <td><strong>${c.category || 'Uncategorized'}</strong></td>
                        <td>${fmt(c.category_revenue)}</td>
                        <td class="amount-cell">${fmt(c.category_profit)}</td>
                        <td><span class="badge badge-gray">${contribution}</span></td>
                    </tr>`;
            });
        }
    } catch(e) {
        console.error(e);
    }
}
</script>
</body>
</html>
