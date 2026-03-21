<?php
/**
 * Service Orders - Joetech BMS v2.0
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
    <title>Service Orders &mdash; <?php echo htmlspecialchars(getSetting('business_name', BUSINESS_NAME)); ?></title>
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
                <h1>Service Orders</h1>
                <p>Track and manage service projects</p>
            </div>
            <div class="header-right">
                <span class="header-date"><?php echo date('l, d F Y'); ?></span>
                <button class="btn btn-primary" onclick="openCreateModal()">+ New Order</button>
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
                        <div class="stat-title">Total Orders</div>
                        <div class="stat-icon blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2"/></svg></div>
                    </div>
                    <div class="stat-value" id="totalOrders">—</div>
                    <div class="stat-label">All time</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">In Progress</div>
                        <div class="stat-icon orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg></div>
                    </div>
                    <div class="stat-value" id="inProgressOrders">—</div>
                    <div class="stat-label">Active now</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Completed</div>
                        <div class="stat-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></div>
                    </div>
                    <div class="stat-value" id="completedOrders">—</div>
                    <div class="stat-label">Delivered</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Total Revenue</div>
                        <div class="stat-icon purple"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 0v20M17 8H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div>
                    </div>
                    <div class="stat-value" id="totalRevenue">—</div>
                    <div class="stat-label">From all orders</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Outstanding</div>
                        <div class="stat-icon red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg></div>
                    </div>
                    <div class="stat-value" id="outstandingBalance">—</div>
                    <div class="stat-label">Unpaid balance</div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs">
                <button class="tab active" onclick="filterByStatus('all', this)">All Orders</button>
                <button class="tab" onclick="filterByStatus('Pending', this)">Pending</button>
                <button class="tab" onclick="filterByStatus('In Progress', this)">In Progress</button>
                <button class="tab" onclick="filterByStatus('Review', this)">Review</button>
                <button class="tab" onclick="filterByStatus('Completed', this)">Completed</button>
            </div>

            <!-- Table -->
            <div class="table-card">
                <div id="ordersTableContainer">
                    <div class="loading-state"><span class="loading-dots">Loading orders</span></div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Create Order Modal -->
<div class="modal" id="createOrderModal">
    <div class="modal-content" style="max-width:560px;max-height:90vh;overflow-y:auto;">
        <div class="modal-header">
            <span class="modal-title">New Service Order</span>
            <button class="modal-close" onclick="closeCreateModal()">&times;</button>
        </div>
        <form id="createOrderForm">
            <div class="form-group">
                <label>Service Type</label>
                <select id="serviceType" name="product_id" required>
                    <option value="">Select service…</option>
                </select>
            </div>
            <div class="form-group">
                <label>Client Name</label>
                <input type="text" id="clientName" name="client_name" placeholder="Full name" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Client Phone</label>
                    <input type="tel" id="clientPhone" name="client_phone" placeholder="+256…" required>
                </div>
                <div class="form-group">
                    <label>Client Email</label>
                    <input type="email" id="clientEmail" name="client_email" placeholder="Optional">
                </div>
            </div>
            <div class="form-group">
                <label>Project Details</label>
                <textarea id="orderDetails" name="order_details" rows="3" placeholder="Describe the project requirements…" required></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Total Amount (<?php echo CURRENCY_SYMBOL; ?>)</label>
                    <input type="number" id="totalAmount" name="total_amount" step="100" min="0" required>
                </div>
                <div class="form-group">
                    <label>Deposit Amount (<?php echo CURRENCY_SYMBOL; ?>)</label>
                    <input type="number" id="depositAmount" name="deposit_amount" step="100" min="0" value="0">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Start Date</label>
                    <input type="date" id="startDate" name="start_date">
                </div>
                <div class="form-group">
                    <label>Due Date</label>
                    <input type="date" id="dueDate" name="due_date">
                </div>
            </div>
            <div class="form-group">
                <label>Assign To</label>
                <select id="assignedTo" name="assigned_to">
                    <option value="">Select staff…</option>
                </select>
            </div>
        </form>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeCreateModal()">Cancel</button>
            <button class="btn btn-primary" onclick="document.getElementById('createOrderForm').dispatchEvent(new Event('submit'))">Create Order</button>
        </div>
    </div>
</div>

<script>
const CURRENCY = '<?php echo CURRENCY_SYMBOL; ?>';
function fmt(n) { return CURRENCY + ' ' + Math.round(parseFloat(n)||0).toLocaleString('en-UG'); }
function fmtDate(d) { return d ? new Date(d).toLocaleDateString('en-UG',{day:'2-digit',month:'short',year:'numeric'}) : '—'; }

let allOrders  = [];
let services   = [];
let users      = [];
let currentFilter = 'all';

loadServices();
loadUsers();
loadOrders();
loadStatistics();
setInterval(() => { loadOrders(); loadStatistics(); }, 60000);

async function loadServices() {
    try {
        const r = await fetch('../api/products/read.php');
        const d = await r.json();
        if (d.success && d.data) {
            services = d.data.filter(p => p.product_type === 'Service');
            const sel = document.getElementById('serviceType');
            sel.innerHTML = '<option value="">Select service…</option>';
            services.forEach(s => sel.innerHTML += `<option value="${s.product_id}">${s.product_name} — ${fmt(s.selling_price)}</option>`);
        }
    } catch(e) {}
}

async function loadUsers() {
    try {
        const r = await fetch('../api/users/read.php');
        const d = await r.json();
        if (d.success && d.data) {
            users = d.data.filter(u => u.is_active == 1);
            const sel = document.getElementById('assignedTo');
            sel.innerHTML = '<option value="">Select staff…</option>';
            users.forEach(u => sel.innerHTML += `<option value="${u.user_id}">${u.name} (${u.role})</option>`);
        }
    } catch(e) {}
}

async function loadOrders() {
    const url = currentFilter === 'all'
        ? '../api/service_orders/read.php'
        : `../api/service_orders/read.php?status=${encodeURIComponent(currentFilter)}`;
    try {
        const r = await fetch(url);
        const d = await r.json();
        if (d.success && d.data) { allOrders = d.data; renderOrders(allOrders); }
        else document.getElementById('ordersTableContainer').innerHTML = '<div class="empty-state">No service orders found.</div>';
    } catch(e) {
        document.getElementById('ordersTableContainer').innerHTML = '<div class="empty-state">Error loading orders.</div>';
    }
}

async function loadStatistics() {
    try {
        const r = await fetch('../api/service_orders/statistics.php');
        const d = await r.json();
        if (d.success && d.data) {
            const s = d.data;
            document.getElementById('totalOrders').textContent       = s.total_orders || 0;
            document.getElementById('inProgressOrders').textContent  = s.in_progress_orders || 0;
            document.getElementById('completedOrders').textContent   = s.completed_orders || 0;
            document.getElementById('totalRevenue').textContent      = fmt(s.total_revenue || 0);
            document.getElementById('outstandingBalance').textContent = fmt(s.total_outstanding || 0);
        }
    } catch(e) {}
}

function renderOrders(orders) {
    if (!orders.length) {
        document.getElementById('ordersTableContainer').innerHTML = '<div class="empty-state">No service orders match this filter.</div>';
        return;
    }
    const rows = orders.map(o => {
        const statusMap  = { 'Pending':'status-pending', 'In Progress':'status-inprogress', 'Review':'badge-purple', 'Completed':'status-completed', 'Cancelled':'status-cancelled' };
        const payMap     = { 'Unpaid':'badge-danger', 'Partial':'badge-warning', 'Paid':'badge-success' };
        const sCls       = statusMap[o.order_status]  || 'badge-gray';
        const pCls       = payMap[o.payment_status]   || 'badge-gray';
        const isOverdue  = o.due_date && new Date(o.due_date) < new Date() && o.order_status !== 'Completed';
        return `<tr${isOverdue ? ' style="background:var(--color-warning-bg)"' : ''}>
            <td><strong>#${o.service_order_id}</strong></td>
            <td>${o.service_name || '—'}</td>
            <td>
                <div style="font-weight:500">${o.client_name}</div>
                <div style="font-size:11px;color:var(--gray-400)">${o.client_phone}</div>
            </td>
            <td>${fmt(o.total_amount)}</td>
            <td>${fmt(o.deposit_amount)}</td>
            <td class="${o.balance_due > 0 ? 'amount-red' : 'amount-cell'}">${fmt(o.balance_due)}</td>
            <td><span class="badge ${sCls}">${o.order_status}</span></td>
            <td><span class="badge ${pCls}">${o.payment_status}</span></td>
            <td style="font-size:12px;${isOverdue?'color:var(--color-danger);font-weight:500':''}">${fmtDate(o.due_date)}${isOverdue?' ⚠':''}
            </td>
            <td>
                <div style="display:flex;gap:6px;">
                    <button class="btn btn-outline btn-sm" onclick="viewOrder(${o.service_order_id})">View</button>
                    <button class="btn btn-warning btn-sm" onclick="updateStatus(${o.service_order_id},'${o.order_status}')">Status</button>
                </div>
            </td>
        </tr>`;
    }).join('');

    document.getElementById('ordersTableContainer').innerHTML = `<table>
        <thead><tr>
            <th>Order #</th><th>Service</th><th>Client</th><th>Total</th>
            <th>Paid</th><th>Balance</th><th>Status</th><th>Payment</th><th>Due</th><th>Actions</th>
        </tr></thead>
        <tbody>${rows}</tbody>
    </table>`;
}

function filterByStatus(status, btn) {
    currentFilter = status;
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    loadOrders();
}

function viewOrder(id) { window.location.href = `view_service_order.php?id=${id}`; }

async function updateStatus(id, current) {
    const statuses = ['Pending','In Progress','Review','Completed','Cancelled'];
    const next = prompt(`Current: ${current}\n\nNew status (type exactly):\n${statuses.join('\n')}`, current);
    if (!next || !statuses.includes(next)) return;
    try {
        const r = await fetch('../api/service_orders/update_status.php', {
            method:'POST', headers:{'Content-Type':'application/json'},
            body: JSON.stringify({ service_order_id: id, status: next })
        });
        const d = await r.json();
        if (d.success) { loadOrders(); loadStatistics(); }
        else alert('Error: ' + d.message);
    } catch(e) { alert('Connection error.'); }
}

function openCreateModal() {
    document.getElementById('createOrderForm').reset();
    document.getElementById('createOrderModal').classList.add('active');
}

function closeCreateModal() { document.getElementById('createOrderModal').classList.remove('active'); }

document.getElementById('serviceType').addEventListener('change', function() {
    const svc = services.find(s => s.product_id == this.value);
    if (svc) document.getElementById('totalAmount').value = svc.selling_price;
});

document.getElementById('createOrderForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const payload = {
        product_id:     parseInt(document.getElementById('serviceType').value),
        client_name:    document.getElementById('clientName').value,
        client_phone:   document.getElementById('clientPhone').value,
        client_email:   document.getElementById('clientEmail').value,
        order_details:  document.getElementById('orderDetails').value,
        total_amount:   parseFloat(document.getElementById('totalAmount').value),
        deposit_amount: parseFloat(document.getElementById('depositAmount').value) || 0,
        start_date:     document.getElementById('startDate').value || null,
        due_date:       document.getElementById('dueDate').value   || null,
        assigned_to:    document.getElementById('assignedTo').value ? parseInt(document.getElementById('assignedTo').value) : null
    };
    try {
        const r = await fetch('../api/service_orders/create.php', {
            method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload)
        });
        const d = await r.json();
        if (d.success) { closeCreateModal(); loadOrders(); loadStatistics(); }
        else alert('Error: ' + d.message);
    } catch(e) { alert('Connection error.'); }
});

document.getElementById('createOrderModal').addEventListener('click', function(e) {
    if (e.target === this) closeCreateModal();
});
</script>
</body>
</html>
