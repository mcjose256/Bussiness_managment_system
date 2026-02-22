<?php
/**
 * Service Orders Management
 * Track and manage service projects
 */

require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

// Require admin access
requireAdmin();

// Get current user info
$user_name = $_SESSION['name'];
$user_role = $_SESSION['role'];

// Get flash message if any
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Orders - <?php echo APP_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f6fa;
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }

        .sidebar-header {
            padding: 30px 20px;
            background: rgba(0,0,0,0.1);
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header h2 {
            font-size: 20px;
            margin-bottom: 5px;
        }

        .sidebar-header p {
            font-size: 12px;
            opacity: 0.8;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .menu-section {
            margin-bottom: 30px;
        }

        .menu-section-title {
            padding: 0 20px;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.6;
            margin-bottom: 10px;
        }

        .menu-item {
            display: block;
            padding: 12px 20px;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }

        .menu-item:hover {
            background: rgba(255,255,255,0.1);
            border-left-color: white;
        }

        .menu-item.active {
            background: rgba(255,255,255,0.15);
            border-left-color: white;
            font-weight: 600;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 0;
        }

        .top-header {
            background: white;
            padding: 20px 40px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-left h1 {
            font-size: 24px;
            color: #333;
            margin-bottom: 5px;
        }

        .header-left p {
            color: #666;
            font-size: 14px;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }

        .logout-btn {
            background: #f44336;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            font-size: 14px;
        }

        .logout-btn:hover {
            background: #d32f2f;
        }

        /* Page Content */
        .page-content {
            padding: 40px;
        }

        .flash-message {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            animation: slideIn 0.3s ease-out;
        }

        .flash-success {
            background: #e8f5e9;
            color: #2e7d32;
            border-left: 4px solid #4caf50;
        }

        .flash-error {
            background: #ffebee;
            color: #c62828;
            border-left: 4px solid #f44336;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .page-title h2 {
            font-size: 28px;
            color: #333;
            margin-bottom: 5px;
        }

        .page-title p {
            color: #666;
            font-size: 14px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        /* Stats */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-box {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .stat-box h4 {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .stat-box .value {
            font-size: 28px;
            font-weight: 700;
            color: #333;
        }

        /* Tabs */
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #e0e0e0;
        }

        .tab {
            padding: 12px 24px;
            background: none;
            border: none;
            border-bottom: 3px solid transparent;
            cursor: pointer;
            font-weight: 600;
            color: #666;
            transition: all 0.3s;
        }

        .tab.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }

        .tab:hover {
            color: #667eea;
        }

        /* Orders Table */
        .orders-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            overflow: hidden;
        }

        .orders-table {
            width: 100%;
            border-collapse: collapse;
        }

        .orders-table thead {
            background: #f8f9fa;
        }

        .orders-table th {
            padding: 15px;
            text-align: left;
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
            border-bottom: 2px solid #e0e0e0;
        }

        .orders-table td {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
            font-size: 14px;
            color: #333;
        }

        .orders-table tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .status-pending {
            background: #fff3e0;
            color: #e65100;
        }

        .status-in-progress {
            background: #e3f2fd;
            color: #1976d2;
        }

        .status-review {
            background: #f3e5f5;
            color: #7b1fa2;
        }

        .status-completed {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .status-cancelled {
            background: #ffebee;
            color: #c62828;
        }

        .payment-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .payment-unpaid {
            background: #ffebee;
            color: #c62828;
        }

        .payment-partial {
            background: #fff3e0;
            color: #e65100;
        }

        .payment-paid {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .actions {
            display: flex;
            gap: 8px;
        }

        .btn-action {
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-view {
            background: #e3f2fd;
            color: #1976d2;
        }

        .btn-view:hover {
            background: #1976d2;
            color: white;
        }

        .btn-edit {
            background: #fff3e0;
            color: #e65100;
        }

        .btn-edit:hover {
            background: #e65100;
            color: white;
        }

        .loading {
            text-align: center;
            padding: 40px;
            color: #667eea;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            margin-bottom: 20px;
        }

        .modal-header h3 {
            font-size: 20px;
            color: #333;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 25px;
        }

        .btn-cancel {
            background: #f5f5f5;
            color: #666;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-save {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h2><?php echo APP_NAME; ?></h2>
            <p>Admin Panel</p>
        </div>

        <div class="sidebar-menu">
            <div class="menu-section">
                <div class="menu-section-title">Main</div>
                <a href="dashboard.php" class="menu-item">
                    <span>📊 Dashboard</span>
                </a>
                <a href="sales.php" class="menu-item">
                    <span>💰 Sales</span>
                </a>
                <a href="reports.php" class="menu-item">
                    <span>📈 Reports</span>
                </a>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">Inventory</div>
                <a href="products.php" class="menu-item">
                    <span>📦 Products & Services</span>
                </a>
                <a href="stock_management.php" class="menu-item">
                    <span>📋 Stock Management</span>
                </a>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">Services</div>
                <a href="service_orders.php" class="menu-item active">
                    <span>🛠️ Service Orders</span>
                </a>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">Finance</div>
                <a href="expenses.php" class="menu-item">
                    <span>💸 Expenses</span>
                </a>
                <a href="profit_report.php" class="menu-item">
                    <span>💵 Profit Report</span>
                </a>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">System</div>
                <a href="users.php" class="menu-item">
                    <span>👥 Users</span>
                </a>
                <a href="settings.php" class="menu-item">
                    <span>⚙️ Settings</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Header -->
        <div class="top-header">
            <div class="header-left">
                <h1>Service Orders</h1>
                <p>Track and manage service projects</p>
            </div>
            <div class="header-right">
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                    </div>
                    <div>
                        <div style="font-weight: 600; font-size: 14px;"><?php echo $user_name; ?></div>
                        <div style="font-size: 12px; color: #666;"><?php echo $user_role; ?></div>
                    </div>
                </div>
                <a href="../api/auth/logout.php" class="logout-btn">Logout</a>
            </div>
        </div>

        <!-- Page Content -->
        <div class="page-content">
            <?php if ($flash): ?>
                <div class="flash-message flash-<?php echo $flash['type']; ?>">
                    <?php echo $flash['message']; ?>
                </div>
            <?php endif; ?>

            <!-- Page Header -->
            <div class="page-header">
                <div class="page-title">
                    <h2>All Service Orders</h2>
                    <p>Manage project workflows</p>
                </div>
                <button class="btn-primary" onclick="openCreateModal()">
                    ➕ New Service Order
                </button>
            </div>

            <!-- Stats -->
            <div class="stats-row">
                <div class="stat-box">
                    <h4>Total Orders</h4>
                    <div class="value" id="totalOrders">0</div>
                </div>
                <div class="stat-box">
                    <h4>In Progress</h4>
                    <div class="value" id="inProgressOrders">0</div>
                </div>
                <div class="stat-box">
                    <h4>Completed</h4>
                    <div class="value" id="completedOrders">0</div>
                </div>
                <div class="stat-box">
                    <h4>Total Revenue</h4>
                    <div class="value" id="totalRevenue"><?php echo CURRENCY_SYMBOL; ?> 0</div>
                </div>
                <div class="stat-box">
                    <h4>Outstanding Balance</h4>
                    <div class="value" id="outstandingBalance"><?php echo CURRENCY_SYMBOL; ?> 0</div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs">
                <button class="tab active" onclick="filterByStatus('all')">All Orders</button>
                <button class="tab" onclick="filterByStatus('Pending')">Pending</button>
                <button class="tab" onclick="filterByStatus('In Progress')">In Progress</button>
                <button class="tab" onclick="filterByStatus('Review')">Review</button>
                <button class="tab" onclick="filterByStatus('Completed')">Completed</button>
            </div>

            <!-- Orders Table -->
            <div class="orders-card">
                <div id="ordersTableContainer">
                    <div class="loading">Loading service orders...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Create Service Order Modal -->
    <div class="modal" id="createOrderModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>New Service Order</h3>
            </div>
            <form id="createOrderForm">
                <div class="form-group">
                    <label>Service Type *</label>
                    <select id="serviceType" name="product_id" required>
                        <option value="">Select Service...</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Client Name *</label>
                    <input type="text" id="clientName" name="client_name" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Client Phone *</label>
                        <input type="tel" id="clientPhone" name="client_phone" required>
                    </div>
                    <div class="form-group">
                        <label>Client Email</label>
                        <input type="email" id="clientEmail" name="client_email">
                    </div>
                </div>

                <div class="form-group">
                    <label>Project Details *</label>
                    <textarea id="orderDetails" name="order_details" rows="4" required placeholder="Describe the project requirements..."></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Total Amount (<?php echo CURRENCY_SYMBOL; ?>) *</label>
                        <input type="number" id="totalAmount" name="total_amount" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label>Deposit Amount (<?php echo CURRENCY_SYMBOL; ?>)</label>
                        <input type="number" id="depositAmount" name="deposit_amount" step="0.01" value="0">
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
                        <option value="">Select Staff...</option>
                    </select>
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn-cancel" onclick="closeCreateModal()">Cancel</button>
                    <button type="submit" class="btn-save">Create Order</button>
                </div>
            </form>
        </div>
    </div>

   <script>
    let allOrders = [];
    let services = [];
    let users = [];
    let currentFilter = 'all';

    // Load data on page load
    loadServices();
    loadUsers();
    loadOrders();
    loadStatistics();

    function loadServices() {
        fetch('../api/products/read.php')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.data) {
                    services = data.data.filter(p => p.product_type === 'Service');
                    
                    let html = '<option value="">Select Service...</option>';
                    services.forEach(service => {
                        html += `<option value="${service.product_id}">${service.product_name} - ${formatCurrency(service.selling_price)}</option>`;
                    });
                    document.getElementById('serviceType').innerHTML = html;
                }
            });
    }

    function loadUsers() {
        fetch('../api/users/read.php')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.data) {
                    users = data.data.filter(u => u.is_active == 1);
                    
                    let html = '<option value="">Select Staff...</option>';
                    users.forEach(user => {
                        html += `<option value="${user.user_id}">${user.name} (${user.role})</option>`;
                    });
                    document.getElementById('assignedTo').innerHTML = html;
                }
            });
    }

    function loadOrders() {
        const url = currentFilter === 'all' 
            ? '../api/service_orders/read.php' 
            : `../api/service_orders/read.php?status=${encodeURIComponent(currentFilter)}`;

        fetch(url)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.data) {
                    allOrders = data.data;
                    displayOrders(allOrders);
                } else {
                    document.getElementById('ordersTableContainer').innerHTML = 
                        '<div class="empty-state"><div style="font-size: 64px;">🛠️</div><p>No service orders found</p></div>';
                }
            })
            .catch(error => {
                console.error('Error loading orders:', error);
                document.getElementById('ordersTableContainer').innerHTML = 
                    '<div class="empty-state"><p>Error loading service orders</p></div>';
            });
    }

    function loadStatistics() {
        fetch('../api/service_orders/statistics.php')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.data) {
                    const stats = data.data;
                    document.getElementById('totalOrders').textContent = stats.total_orders || 0;
                    document.getElementById('inProgressOrders').textContent = stats.in_progress_orders || 0;
                    document.getElementById('completedOrders').textContent = stats.completed_orders || 0;
                    document.getElementById('totalRevenue').textContent = formatCurrency(stats.total_revenue || 0);
                    document.getElementById('outstandingBalance').textContent = formatCurrency(stats.total_outstanding || 0);
                }
            })
            .catch(error => {
                console.error('Error loading statistics:', error);
            });
    }

    function displayOrders(orders) {
        if (orders.length === 0) {
            document.getElementById('ordersTableContainer').innerHTML = 
                '<div class="empty-state"><div style="font-size: 64px;">🛠️</div><p>No service orders match your filter</p></div>';
            return;
        }

        let html = `
            <table class="orders-table">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Service</th>
                        <th>Client</th>
                        <th>Total</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th>Due Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
        `;

        orders.forEach(order => {
            const statusClass = getStatusClass(order.order_status);
            const paymentClass = getPaymentClass(order.payment_status);
            const dueDate = order.due_date ? new Date(order.due_date).toLocaleDateString() : '-';
            const isOverdue = order.due_date && new Date(order.due_date) < new Date() && order.order_status !== 'Completed';

            html += `
                <tr ${isOverdue ? 'style="background: #fff3e0;"' : ''}>
                    <td style="font-weight: 600;">#${order.service_order_id}</td>
                    <td>${order.service_name || 'N/A'}</td>
                    <td>
                        <div style="font-weight: 600;">${order.client_name}</div>
                        <div style="font-size: 12px; color: #666;">${order.client_phone}</div>
                    </td>
                    <td>${formatCurrency(order.total_amount)}</td>
                    <td>${formatCurrency(order.deposit_amount)}</td>
                    <td style="font-weight: 600; ${order.balance_due > 0 ? 'color: #f44336;' : 'color: #4caf50;'}">
                        ${formatCurrency(order.balance_due)}
                    </td>
                    <td><span class="status-badge status-${statusClass}">${order.order_status}</span></td>
                    <td><span class="payment-badge payment-${paymentClass}">${order.payment_status}</span></td>
                    <td>${dueDate} ${isOverdue ? '⚠️' : ''}</td>
                    <td class="actions">
                        <button class="btn-action btn-view" onclick="viewOrder(${order.service_order_id})">View</button>
                        <button class="btn-action btn-edit" onclick="updateStatus(${order.service_order_id}, '${order.order_status}')">Status</button>
                    </td>
                </tr>
            `;
        });

        html += '</tbody></table>';
        document.getElementById('ordersTableContainer').innerHTML = html;
    }

    function getStatusClass(status) {
        const statusMap = {
            'Pending': 'pending',
            'In Progress': 'in-progress',
            'Review': 'review',
            'Completed': 'completed',
            'Cancelled': 'cancelled'
        };
        return statusMap[status] || 'pending';
    }

    function getPaymentClass(status) {
        const paymentMap = {
            'Unpaid': 'unpaid',
            'Partial': 'partial',
            'Paid': 'paid'
        };
        return paymentMap[status] || 'unpaid';
    }

    function filterByStatus(status) {
        currentFilter = status;
        
        // Update active tab
        document.querySelectorAll('.tab').forEach(tab => {
            tab.classList.remove('active');
        });
        event.target.classList.add('active');
        
        loadOrders();
    }

    function viewOrder(orderId) {
        window.location.href = `view_service_order.php?id=${orderId}`;
    }

    function updateStatus(orderId, currentStatus) {
        const statuses = ['Pending', 'In Progress', 'Review', 'Completed', 'Cancelled'];
        const newStatus = prompt(`Current Status: ${currentStatus}\n\nSelect new status:\n${statuses.join('\n')}`, currentStatus);
        
        if (newStatus && statuses.includes(newStatus)) {
            fetch('../api/service_orders/update_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    service_order_id: orderId,
                    status: newStatus
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    loadOrders();
                    loadStatistics();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while updating status');
            });
        }
    }

    function openCreateModal() {
        document.getElementById('createOrderForm').reset();
        document.getElementById('createOrderModal').classList.add('active');
    }

    function closeCreateModal() {
        document.getElementById('createOrderModal').classList.remove('active');
    }

    // Auto-fill amount when service is selected
    document.getElementById('serviceType').addEventListener('change', function() {
        const serviceId = this.value;
        if (serviceId) {
            const service = services.find(s => s.product_id == serviceId);
            if (service) {
                document.getElementById('totalAmount').value = service.selling_price;
            }
        }
    });

    // Handle form submission
    document.getElementById('createOrderForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = {
            product_id: parseInt(document.getElementById('serviceType').value),
            client_name: document.getElementById('clientName').value,
            client_phone: document.getElementById('clientPhone').value,
            client_email: document.getElementById('clientEmail').value,
            order_details: document.getElementById('orderDetails').value,
            total_amount: parseFloat(document.getElementById('totalAmount').value),
            deposit_amount: parseFloat(document.getElementById('depositAmount').value) || 0,
            start_date: document.getElementById('startDate').value || null,
            due_date: document.getElementById('dueDate').value || null,
            assigned_to: document.getElementById('assignedTo').value ? parseInt(document.getElementById('assignedTo').value) : null
        };

        fetch('../api/service_orders/create.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(formData)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                closeCreateModal();
                loadOrders();
                loadStatistics();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while creating service order');
        });
    });

    function formatCurrency(amount) {
        return '<?php echo CURRENCY_SYMBOL; ?> ' + parseFloat(amount).toLocaleString('en-US', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        });
    }

    // Close modal when clicking outside
    document.getElementById('createOrderModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeCreateModal();
        }
    });

    // Auto-refresh every 60 seconds
    setInterval(function() {
        loadOrders();
        loadStatistics();
    }, 60000);
</script>
</body>
</html>