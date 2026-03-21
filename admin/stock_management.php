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
    <title>Stock Control &mdash; <?php echo htmlspecialchars(getSetting('business_name', BUSINESS_NAME)); ?></title>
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
                <h1>Stock Control</h1>
                <p>Monitor and adjust inventory levels</p>
            </div>
            <div class="header-right">
                <span class="header-date"><?php echo date('l, d F Y'); ?></span>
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
                        <div class="stat-title">Total Products</div>
                        <div class="stat-icon blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg></div>
                    </div>
                    <div class="stat-value" id="totalProducts">—</div>
                    <div class="stat-label">Physical products</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Stock Value</div>
                        <div class="stat-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 0v20M17 8H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div>
                    </div>
                    <div class="stat-value" id="stockValue">—</div>
                    <div class="stat-label">Total inventory value</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Low Stock</div>
                        <div class="stat-icon orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0zM12 9v4m0 4h.01"/></svg></div>
                    </div>
                    <div class="stat-value" id="lowStockCount">—</div>
                    <div class="stat-label">Need restocking</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Out of Stock</div>
                        <div class="stat-icon red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M4.93 4.93l14.14 14.14"/></svg></div>
                    </div>
                    <div class="stat-value" id="outOfStockCount">—</div>
                    <div class="stat-label">Zero stock items</div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs">
                <button class="tab active" onclick="switchTab('inventory', this)">Current Inventory</button>
                <button class="tab" onclick="switchTab('movements', this)">Stock Movements</button>
            </div>

            <!-- Inventory Table -->
            <div id="inventorySection" class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Current Stock</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="inventoryTableBody">
                        <tr><td colspan="5"><div class="loading-state"><span class="loading-dots">Loading</span></div></td></tr>
                    </tbody>
                </table>
            </div>

            <!-- Movements Table -->
            <div id="movementsSection" class="table-card" style="display:none;">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Product</th>
                            <th>Type</th>
                            <th>Quantity</th>
                            <th>Reference</th>
                        </tr>
                    </thead>
                    <tbody id="movementsTableBody">
                        <tr><td colspan="5"><div class="loading-state"><span class="loading-dots">Loading</span></div></td></tr>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</div>

<!-- Adjust Stock Modal -->
<div class="modal" id="adjustModal">
    <div class="modal-content">
        <div class="modal-header">
            <span class="modal-title">Adjust Stock</span>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <p id="adjustProductName" style="font-size:13px;color:var(--accent);font-weight:500;margin-bottom:14px;"></p>
        <form id="adjustForm">
            <input type="hidden" id="adjustProductId">
            <div class="form-group">
                <label>Adjustment Type</label>
                <select id="adjType">
                    <option value="add">Add Stock (Restock)</option>
                    <option value="subtract">Subtract Stock (Damage / Loss)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Quantity</label>
                <input type="number" id="adjQty" min="1" placeholder="Enter quantity" required>
            </div>
            <div class="form-group">
                <label>Notes</label>
                <input type="text" id="adjNotes" placeholder="e.g. Monthly restock from supplier">
            </div>
        </form>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
            <button class="btn btn-primary" onclick="submitAdjustment()">Update Stock</button>
        </div>
    </div>
</div>

<script>
const CURRENCY = '<?php echo CURRENCY_SYMBOL; ?>';
function fmt(n) { return CURRENCY + ' ' + Math.round(parseFloat(n)||0).toLocaleString('en-UG'); }
function fmtDate(d) { return new Date(d).toLocaleString('en-UG',{day:'2-digit',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'}); }

function switchTab(tab, btn) {
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('inventorySection').style.display = tab === 'inventory' ? '' : 'none';
    document.getElementById('movementsSection').style.display = tab === 'movements' ? '' : 'none';
    if (tab === 'movements') loadMovements();
}

async function loadStats() {
    try {
        const r = await fetch('../api/reports/stock_report.php');
        const d = await r.json();
        if (d.success) {
            const s = d.data;
            document.getElementById('totalProducts').textContent   = s.total_products || 0;
            document.getElementById('stockValue').textContent      = fmt(s.total_stock_value || 0);
            document.getElementById('lowStockCount').textContent   = s.low_stock_count || 0;
            document.getElementById('outOfStockCount').textContent = s.out_of_stock || 0;
        }
    } catch(e) {}
}

async function loadInventory() {
    const tbody = document.getElementById('inventoryTableBody');
    try {
        const r = await fetch('../api/products/read.php');
        const d = await r.json();
        tbody.innerHTML = '';
        const items = (d.data || []).filter(i => i.product_type === 'Product');
        if (!items.length) {
            tbody.innerHTML = '<tr><td colspan="5"><div class="empty-state">No physical products found.</div></td></tr>';
            return;
        }
        items.forEach(item => {
            let statusBadge = '<span class="badge badge-good">Good</span>';
            if (item.stock_quantity <= 0) statusBadge = '<span class="badge badge-out">Out of Stock</span>';
            else if (item.stock_quantity <= 10) statusBadge = '<span class="badge badge-low">Low Stock</span>';
            tbody.innerHTML += `
            <tr>
                <td><strong>${item.product_name}</strong></td>
                <td>${item.category || '—'}</td>
                <td>${item.stock_quantity}</td>
                <td>${statusBadge}</td>
                <td><button class="btn btn-outline btn-sm" onclick="openAdjustModal(${item.product_id}, '${item.product_name.replace(/'/g,"\\'")}')">Adjust</button></td>
            </tr>`;
        });
    } catch(e) {
        tbody.innerHTML = '<tr><td colspan="5"><div class="empty-state">Error loading inventory.</div></td></tr>';
    }
}

async function loadMovements() {
    const tbody = document.getElementById('movementsTableBody');
    tbody.innerHTML = '<tr><td colspan="5"><div class="loading-state"><span class="loading-dots">Loading</span></div></td></tr>';
    try {
        const r = await fetch('../api/products/get_movements.php');
        const d = await r.json();
        tbody.innerHTML = '';
        if (d.success && d.data.length) {
            d.data.forEach(m => {
                const cls = m.movement_type === 'IN' ? 'badge-good' : 'badge-out';
                tbody.innerHTML += `
                <tr>
                    <td>${fmtDate(m.movement_date)}</td>
                    <td><strong>${m.product_name}</strong></td>
                    <td><span class="badge ${cls}">${m.movement_type}</span></td>
                    <td>${m.quantity}</td>
                    <td>${m.reference || '—'}</td>
                </tr>`;
            });
        } else {
            tbody.innerHTML = '<tr><td colspan="5"><div class="empty-state">No movement history found.</div></td></tr>';
        }
    } catch(e) {
        tbody.innerHTML = '<tr><td colspan="5"><div class="empty-state">Error loading movements.</div></td></tr>';
    }
}

function openAdjustModal(id, name) {
    document.getElementById('adjustProductId').value = id;
    document.getElementById('adjustProductName').textContent = name;
    document.getElementById('adjQty').value = '';
    document.getElementById('adjNotes').value = '';
    document.getElementById('adjustModal').classList.add('active');
}

function closeModal() { document.getElementById('adjustModal').classList.remove('active'); }

async function submitAdjustment() {
    const payload = {
        product_id: document.getElementById('adjustProductId').value,
        quantity:   document.getElementById('adjQty').value,
        operation:  document.getElementById('adjType').value,
        notes:      document.getElementById('adjNotes').value,
    };
    const r = await fetch('../api/products/update_stock.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
    });
    const d = await r.json();
    if (d.success) {
        closeModal();
        loadInventory();
        loadStats();
    } else {
        alert('Error: ' + d.message);
    }
}

loadStats();
loadInventory();
</script>
</body>
</html>
