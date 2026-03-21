<?php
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
    <title>Expenses &mdash; <?php echo htmlspecialchars(getSetting('business_name', BUSINESS_NAME)); ?></title>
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
                <h1>Business Expenses</h1>
                <p>Track and manage all expenditures</p>
            </div>
            <div class="header-right">
                <span class="header-date"><?php echo date('l, d F Y'); ?></span>
                <button class="btn btn-primary" onclick="openModal()">+ Record Expense</button>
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
                        <div class="stat-title">Today</div>
                        <div class="stat-icon red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg></div>
                    </div>
                    <div class="stat-value" id="statToday">—</div>
                    <div class="stat-label">Expenses today</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">This Month</div>
                        <div class="stat-icon orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/></svg></div>
                    </div>
                    <div class="stat-value" id="statMonth">—</div>
                    <div class="stat-label">Monthly total</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Transactions</div>
                        <div class="stat-icon purple"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2"/></svg></div>
                    </div>
                    <div class="stat-value" id="statCount">—</div>
                    <div class="stat-label">Records this month</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Top Category</div>
                        <div class="stat-icon blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3h18v18H3zM3 9h18M9 21V9"/></svg></div>
                    </div>
                    <div class="stat-value" id="statCategory" style="font-size:16px">—</div>
                    <div class="stat-label">Highest spend category</div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-bar">
                <div class="filter-group">
                    <label>Date From</label>
                    <input type="date" id="dateFrom" value="<?php echo date('Y-m-01'); ?>">
                </div>
                <div class="filter-group">
                    <label>Date To</label>
                    <input type="date" id="dateTo" value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="filter-group">
                    <label>Category</label>
                    <select id="filterCategory">
                        <option value="">All Categories</option>
                        <option>Rent</option>
                        <option>Utilities</option>
                        <option>Salaries</option>
                        <option>Stock Purchase</option>
                        <option>Transport</option>
                        <option>Marketing</option>
                        <option>Other</option>
                    </select>
                </div>
                <button class="btn btn-primary" onclick="loadExpenses()">Filter</button>
                <button class="btn btn-outline" onclick="resetFilters()">Reset</button>
            </div>

            <!-- Table -->
            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Date</th>
                            <th>Description</th>
                            <th>Category</th>
                            <th>Amount</th>
                            <th>Recorded By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="expensesTableBody">
                        <tr><td colspan="7"><div class="loading-state"><span class="loading-dots">Loading</span></div></td></tr>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</div>

<!-- Add/Edit Modal -->
<div class="modal" id="expenseModal">
    <div class="modal-content">
        <div class="modal-header">
            <span class="modal-title" id="modalTitle">Record Expense</span>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <form id="expenseForm">
            <input type="hidden" id="expenseId">
            <div class="form-group">
                <label>Description</label>
                <input type="text" id="expDesc" placeholder="e.g. Monthly rent payment" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Amount (<?php echo CURRENCY_SYMBOL; ?>)</label>
                    <input type="number" id="expAmount" min="0" step="100" required>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select id="expCategory">
                        <option>Rent</option>
                        <option>Utilities</option>
                        <option>Salaries</option>
                        <option>Stock Purchase</option>
                        <option>Transport</option>
                        <option>Marketing</option>
                        <option>Other</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Date</label>
                <input type="date" id="expDate" value="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="form-group">
                <label>Notes (optional)</label>
                <textarea id="expNotes" placeholder="Additional notes..."></textarea>
            </div>
        </form>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
            <button class="btn btn-primary" onclick="saveExpense()">Save Expense</button>
        </div>
    </div>
</div>

<script>
const CURRENCY = '<?php echo CURRENCY_SYMBOL; ?>';
function fmt(n) { return CURRENCY + ' ' + Math.round(parseFloat(n)||0).toLocaleString('en-UG'); }
function fmtDate(d) { return new Date(d).toLocaleDateString('en-UG',{day:'2-digit',month:'short',year:'numeric'}); }

function openModal(id = null) {
    document.getElementById('expenseId').value = id || '';
    document.getElementById('modalTitle').textContent = id ? 'Edit Expense' : 'Record Expense';
    if (!id) document.getElementById('expenseForm').reset();
    document.getElementById('expenseModal').classList.add('active');
}

function closeModal() { document.getElementById('expenseModal').classList.remove('active'); }

async function saveExpense() {
    const id     = document.getElementById('expenseId').value;
    const payload = {
        description: document.getElementById('expDesc').value,
        amount:      document.getElementById('expAmount').value,
        category:    document.getElementById('expCategory').value,
        expense_date:document.getElementById('expDate').value,
        notes:       document.getElementById('expNotes').value,
    };
    if (id) payload.expense_id = id;

    const url    = id ? '../api/expenses/update.php' : '../api/expenses/create.php';
    const r      = await fetch(url, { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) });
    const d      = await r.json();
    if (d.success) { closeModal(); loadExpenses(); loadStats(); }
    else alert('Error: ' + d.message);
}

async function deleteExpense(id) {
    if (!confirm('Delete this expense?')) return;
    const r = await fetch('../api/expenses/delete.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({expense_id:id}) });
    const d = await r.json();
    if (d.success) { loadExpenses(); loadStats(); }
    else alert('Error: ' + d.message);
}

async function loadExpenses() {
    const from  = document.getElementById('dateFrom').value;
    const to    = document.getElementById('dateTo').value;
    const cat   = document.getElementById('filterCategory').value;
    const tbody = document.getElementById('expensesTableBody');
    tbody.innerHTML = '<tr><td colspan="7"><div class="loading-state"><span class="loading-dots">Loading</span></div></td></tr>';

    try {
        const r = await fetch(`../api/expenses/read.php?start_date=${from}&end_date=${to}`);
        const d = await r.json();
        tbody.innerHTML = '';
        let rows = d.success && d.data ? d.data : [];
        if (cat) rows = rows.filter(e => e.category === cat);
        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="7"><div class="empty-state">No expenses found.</div></td></tr>';
            return;
        }
        rows.forEach((e, i) => {
            tbody.innerHTML += `
            <tr>
                <td>${i+1}</td>
                <td>${fmtDate(e.expense_date || e.created_at)}</td>
                <td>${e.description}</td>
                <td><span class="badge badge-info">${e.category || 'Other'}</span></td>
                <td class="amount-red">${fmt(e.amount)}</td>
                <td>${e.recorded_by || '—'}</td>
                <td>
                    <button class="btn btn-outline btn-sm" onclick="openModal(${e.expense_id})">Edit</button>
                    <button class="btn btn-danger btn-sm" onclick="deleteExpense(${e.expense_id})">Delete</button>
                </td>
            </tr>`;
        });
    } catch(err) {
        tbody.innerHTML = '<tr><td colspan="7"><div class="empty-state">Error loading data.</div></td></tr>';
    }
}

async function loadStats() {
    const today = new Date().toISOString().slice(0,10);
    const month = new Date().toISOString().slice(0,8)+'01';
    try {
        const r = await fetch(`../api/expenses/read.php?start_date=${month}&end_date=${today}`);
        const d = await r.json();
        if (d.success && d.data) {
            let todayTotal = 0, monthTotal = 0;
            const catTotals = {};
            d.data.forEach(e => {
                const amt = parseFloat(e.amount||0);
                monthTotal += amt;
                if ((e.expense_date||'').startsWith(today)) todayTotal += amt;
                const cat = e.category || 'Other';
                catTotals[cat] = (catTotals[cat]||0) + amt;
            });
            document.getElementById('statToday').textContent   = fmt(todayTotal);
            document.getElementById('statMonth').textContent   = fmt(monthTotal);
            document.getElementById('statCount').textContent   = d.data.length;
            const topCat = Object.entries(catTotals).sort((a,b) => b[1]-a[1])[0];
            document.getElementById('statCategory').textContent = topCat ? topCat[0] : '—';
        }
    } catch(e) {}
}

function resetFilters() {
    document.getElementById('dateFrom').value = new Date().toISOString().slice(0,8)+'01';
    document.getElementById('dateTo').value   = new Date().toISOString().slice(0,10);
    document.getElementById('filterCategory').value = '';
    loadExpenses();
}

loadExpenses();
loadStats();
</script>
</body>
</html>
