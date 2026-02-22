<?php
/**
 * Expenses Management - Joetech Solutions
 */

require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireAdmin();

$user_name = $_SESSION['name'];
$user_role = $_SESSION['role'];
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expenses - <?php echo APP_NAME; ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f6fa; display: flex; min-height: 100vh; }

        /* Sidebar & Layout */
        .sidebar { width: 260px; background: linear-gradient(180deg, #667eea 0%, #764ba2 100%); color: white; position: fixed; height: 100vh; overflow-y: auto; box-shadow: 2px 0 10px rgba(0,0,0,0.1); }
        .sidebar-header { padding: 30px 20px; background: rgba(0,0,0,0.1); border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-menu { padding: 20px 0; }
        .menu-item { display: block; padding: 12px 20px; color: white; text-decoration: none; transition: all 0.3s; border-left: 3px solid transparent; }
        .menu-item:hover, .menu-item.active { background: rgba(255,255,255,0.1); border-left-color: white; font-weight: 600; }
        .main-content { flex: 1; margin-left: 260px; padding: 0; }
        .top-header { background: white; padding: 20px 40px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 100; }
        .page-content { padding: 40px; }

        /* Summary Cards */
        .stats-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-box { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .stat-box h4 { font-size: 12px; color: #666; text-transform: uppercase; margin-bottom: 10px; }
        .stat-box .value { font-size: 24px; font-weight: 700; color: #333; }

        /* Filter bar */
        .filters { background: white; padding: 20px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 25px; display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap; }
        .filter-group { flex: 1; min-width: 150px; }
        .filter-group label { display: block; font-size: 11px; color: #999; text-transform: uppercase; margin-bottom: 5px; font-weight: 700; }
        .filter-group input, .filter-group select { width: 100%; padding: 10px; border: 2px solid #e0e0e0; border-radius: 8px; }

        /* Table */
        .expenses-card { background: white; border-radius: 15px; box-shadow: 0 2px 15px rgba(0,0,0,0.08); overflow: hidden; }
        .expenses-table { width: 100%; border-collapse: collapse; }
        .expenses-table th { padding: 15px; text-align: left; font-size: 12px; color: #666; background: #f8f9fa; border-bottom: 2px solid #e0e0e0; }
        .expenses-table td { padding: 15px; border-bottom: 1px solid #f0f0f0; font-size: 14px; color: #333; }
        .category-badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; background: #e3f2fd; color: #1976d2; }
        
        .btn-action { padding: 6px 12px; border: none; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 600; }
        .btn-edit { background: #e3f2fd; color: #1976d2; margin-right: 5px; }
        .btn-delete { background: #ffebee; color: #c62828; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 12px 24px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; }

        /* Modal */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; justify-content: center; align-items: center; }
        .modal.active { display: flex; }
        .modal-content { background: white; padding: 30px; border-radius: 15px; max-width: 450px; width: 90%; }
        .modal-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
        .btn-save { background: #4caf50; color: white; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; }
    </style>
</head>
<body>
    
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="top-header">
            <div><h1>Expense Tracking</h1><p>Monitor where your money is going</p></div>
            <div class="user-info">Logged in: <strong><?php echo $user_name; ?></strong></div>
        </div>

        <div class="page-content">
            <!-- Summary Stats -->
            <div class="stats-row">
                <div class="stat-box"><h4>Today</h4><div class="value" id="todayExpenses">UGX 0</div></div>
                <div class="stat-box"><h4>This Week</h4><div class="value" id="weekExpenses">UGX 0</div></div>
                <div class="stat-box"><h4>This Month</h4><div class="value" id="monthExpenses">UGX 0</div></div>
                <div class="stat-box"><h4>Records</h4><div class="value" id="totalExpenses">0</div></div>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2>Expense Records</h2>
                <button class="btn-primary" onclick="openAddModal()">➕ Record Expense</button>
            </div>

            <!-- Filter Bar -->
            <div class="filters">
                <div class="filter-group"><label>Start Date</label><input type="date" id="startDate" value="<?php echo date('Y-m-01'); ?>"></div>
                <div class="filter-group"><label>End Date</label><input type="date" id="endDate" value="<?php echo date('Y-m-d'); ?>"></div>
                <div class="filter-group">
                    <label>Category</label>
                    <select id="categoryFilter"><option value="">All Categories</option></select>
                </div>
                <button class="btn-primary" onclick="filterExpenses()">🔍 Filter</button>
            </div>

            <div class="expenses-card">
                <div id="expensesTableContainer">
                    <div style="padding: 40px; text-align: center;">Loading...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div class="modal" id="expenseModal">
        <div class="modal-content">
            <h3 id="modalTitle" style="margin-bottom: 20px;">Record Expense</h3>
            <form id="expenseForm">
                <input type="hidden" id="expenseId">
                <div style="margin-bottom: 15px;">
                    <label style="display:block; font-weight:600; font-size:14px; margin-bottom:5px;">Description *</label>
                    <input type="text" id="description" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;">
                </div>
                <div style="margin-bottom: 15px;">
                    <label style="display:block; font-weight:600; font-size:14px; margin-bottom:5px;">Amount (UGX) *</label>
                    <input type="number" id="amount" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;">
                </div>
                <div style="margin-bottom: 15px;">
                    <label style="display:block; font-weight:600; font-size:14px; margin-bottom:5px;">Category</label>
                    <select id="expenseCategory" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;">
                        <option value="">-- Select Category --</option>
                        <option value="Rent">Rent</option>
                        <option value="Utilities">Utilities</option>
                        <option value="Internet/Data">Internet/Data</option>
                        <option value="Salaries & Wages">Salaries & Wages</option>
                        <option value="Inventory Purchase">Inventory Purchase</option>
                        <option value="Transport/Fuel">Transport/Fuel</option>
                        <option value="Marketing">Marketing</option>
                        <option value="Repairs">Repairs</option>
                        <option value="Miscellaneous">Miscellaneous</option>
                    </select>
                    <small><a href="javascript:void(0)" onclick="addNewCategoryPrompt()" style="color:#667eea;">+ New Category</a></small>
                </div>
                <div style="margin-bottom: 15px;">
                    <label style="display:block; font-weight:600; font-size:14px; margin-bottom:5px;">Date</label>
                    <input type="date" id="expenseDate" value="<?php echo date('Y-m-d'); ?>" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;">
                </div>
                <div class="modal-actions">
                    <button type="button" onclick="closeModal()" style="padding:10px 20px; border:none; border-radius:8px; cursor:pointer;">Cancel</button>
                    <button type="submit" class="btn-save" style="padding:10px 20px; border:none; border-radius:8px; cursor:pointer;">Save Record</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let allExpenses = [];

        document.addEventListener('DOMContentLoaded', loadExpenses);

        function loadExpenses() {
            fetch('../api/expenses/read.php')
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        allExpenses = data.data;
                        filterExpenses();
                        loadCategoryList();
                        calculateStats();
                    }
                })
                .catch(err => {
                    document.getElementById('expensesTableContainer').innerHTML = '<div style="padding:40px; text-align:center; color:red;">System Error: Failed to load expenses.</div>';
                });
        }

        function calculateStats() {
            const today = new Date().toISOString().split('T')[0];
            let tTotal = 0, wTotal = 0, mTotal = 0;
            const weekAgo = new Date(Date.now() - 7 * 86400000).toISOString().split('T')[0];

            allExpenses.forEach(e => {
                const amt = parseFloat(e.amount);
                if (e.expense_date === today) tTotal += amt;
                if (e.expense_date >= weekAgo) wTotal += amt;
                mTotal += amt; // Total for this month (from allExpenses)
            });

            document.getElementById('todayExpenses').textContent = formatCurrency(tTotal);
            document.getElementById('weekExpenses').textContent = formatCurrency(wTotal);
            document.getElementById('monthExpenses').textContent = formatCurrency(mTotal);
            document.getElementById('totalExpenses').textContent = allExpenses.length;
        }

        function loadCategoryList() {
            const cats = [...new Set(allExpenses.map(e => e.category).filter(c => c))];
            const filter = document.getElementById('categoryFilter');
            filter.innerHTML = '<option value="">All Categories</option>';
            cats.forEach(c => { filter.innerHTML += `<option value="${c}">${c}</option>`; });
        }

        function filterExpenses() {
            const start = document.getElementById('startDate').value;
            const end = document.getElementById('endDate').value;
            const cat = document.getElementById('categoryFilter').value;

            const filtered = allExpenses.filter(e => {
                return (!start || e.expense_date >= start) &&
                       (!end || e.expense_date <= end) &&
                       (!cat || e.category === cat);
            });
            displayExpenses(filtered);
        }

        function displayExpenses(expenses) {
            const container = document.getElementById('expensesTableContainer');
            if (expenses.length === 0) {
                container.innerHTML = '<div style="padding:40px; text-align:center;">No records found.</div>';
                return;
            }

            let html = '<table class="expenses-table"><thead><tr><th>ID</th><th>Date</th><th>Description</th><th>Category</th><th>Amount</th><th>Actions</th></tr></thead><tbody>';
            expenses.forEach(e => {
                html += `<tr>
                    <td>#${e.expense_id}</td>
                    <td>${e.expense_date}</td>
                    <td style="font-weight:600;">${e.description}</td>
                    <td><span class="category-badge">${e.category || '-'}</span></td>
                    <td style="font-weight:700; color:#f44336;">${formatCurrency(e.amount)}</td>
                    <td>
                        <button class="btn-action btn-edit" onclick="editExpense(${e.expense_id})">Edit</button>
                        <button class="btn-action btn-delete" onclick="deleteExpense(${e.expense_id})">Delete</button>
                    </td>
                </tr>`;
            });
            container.innerHTML = html + '</tbody></table>';
        }

        function openAddModal() {
            document.getElementById('expenseForm').reset();
            document.getElementById('expenseId').value = '';
            document.getElementById('modalTitle').textContent = 'Record Expense';
            document.getElementById('expenseModal').classList.add('active');
        }

        function addNewCategoryPrompt() {
            const name = prompt("New Category Name:");
            if (name) {
                const sel = document.getElementById('expenseCategory');
                const opt = document.createElement('option');
                opt.value = opt.textContent = name.trim();
                sel.appendChild(opt);
                sel.value = name.trim();
            }
        }

        function editExpense(id) {
            const e = allExpenses.find(item => item.expense_id == id);
            if (!e) return;
            document.getElementById('modalTitle').textContent = 'Edit Expense';
            document.getElementById('expenseId').value = e.expense_id;
            document.getElementById('description').value = e.description;
            document.getElementById('amount').value = e.amount;
            
            const sel = document.getElementById('expenseCategory');
            if(e.category && !Array.from(sel.options).some(o => o.value === e.category)) {
                const opt = document.createElement('option');
                opt.value = opt.textContent = e.category;
                sel.appendChild(opt);
            }
            sel.value = e.category || '';
            document.getElementById('expenseDate').value = e.expense_date;
            document.getElementById('expenseModal').classList.add('active');
        }

        document.getElementById('expenseForm').onsubmit = function(event) {
            event.preventDefault();
            const id = document.getElementById('expenseId').value;
            const payload = {
                expense_id: id,
                description: document.getElementById('description').value,
                amount: document.getElementById('amount').value,
                category: document.getElementById('expenseCategory').value,
                expense_date: document.getElementById('expenseDate').value
            };

            const url = id ? '../api/expenses/update.php' : '../api/expenses/create.php';
            fetch(url, {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(payload)
            }).then(r => r.json()).then(data => {
                if (data.success) { closeModal(); loadExpenses(); alert(data.message); }
            });
        };

        function deleteExpense(id) {
            if (!confirm("Delete this expense record?")) return;
            fetch(`../api/expenses/delete.php?id=${id}`).then(r => r.json()).then(data => {
                if (data.success) loadExpenses();
            });
        }

        function formatCurrency(amt) {
            return 'UGX ' + parseFloat(amt).toLocaleString('en-US');
        }

        function closeModal() { document.getElementById('expenseModal').classList.remove('active'); }
    </script>
</body>
</html>