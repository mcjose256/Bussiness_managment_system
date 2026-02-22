<?php
/**
 * User Management Page
 * Manage system users (Admins & Cashiers)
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
$current_user_id = $_SESSION['user_id'];

// Get flash message if any
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - <?php echo APP_NAME; ?></title>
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

        /* Users Table */
        .users-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            overflow: hidden;
        }

        .users-table {
            width: 100%;
            border-collapse: collapse;
        }

        .users-table thead {
            background: #f8f9fa;
        }

        .users-table th {
            padding: 15px;
            text-align: left;
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
            border-bottom: 2px solid #e0e0e0;
        }

        .users-table td {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
            font-size: 14px;
            color: #333;
        }

        .users-table tr:hover {
            background: #f8f9fa;
        }

        .role-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .role-admin {
            background: #f3e5f5;
            color: #7b1fa2;
        }

        .role-cashier {
            background: #e3f2fd;
            color: #1976d2;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .status-active {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .status-inactive {
            background: #ffebee;
            color: #c62828;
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

        .btn-edit {
            background: #e3f2fd;
            color: #1976d2;
        }

        .btn-edit:hover {
            background: #1976d2;
            color: white;
        }

        .btn-delete {
            background: #ffebee;
            color: #c62828;
        }

        .btn-delete:hover {
            background: #c62828;
            color: white;
        }

        .btn-password {
            background: #fff3e0;
            color: #e65100;
        }

        .btn-password:hover {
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
            max-width: 500px;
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
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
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
                <a href="service_orders.php" class="menu-item">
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
                <a href="users.php" class="menu-item active">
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
                <h1>User Management</h1>
                <p>Manage system users and permissions</p>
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
                    <h2>All Users</h2>
                    <p>System administrators and cashiers</p>
                </div>
                <button class="btn-primary" onclick="openAddModal()">
                    ➕ Add New User
                </button>
            </div>

            <!-- Stats -->
            <div class="stats-row">
                <div class="stat-box">
                    <h4>Total Users</h4>
                    <div class="value" id="totalUsers">0</div>
                </div>
                <div class="stat-box">
                    <h4>Admins</h4>
                    <div class="value" id="totalAdmins">0</div>
                </div>
                <div class="stat-box">
                    <h4>Cashiers</h4>
                    <div class="value" id="totalCashiers">0</div>
                </div>
                <div class="stat-box">
                    <h4>Active Users</h4>
                    <div class="value" id="activeUsers">0</div>
                </div>
            </div>

            <!-- Users Table -->
            <div class="users-card">
                <div id="usersTableContainer">
                    <div class="loading">Loading users...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add/Edit User Modal -->
    <div class="modal" id="userModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Add New User</h3>
            </div>
            <form id="userForm">
                <input type="hidden" id="userId" name="user_id">
                
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" id="userName" name="name" required>
                </div>

                <div class="form-group">
                    <label>Username *</label>
                    <input type="text" id="username" name="username" required>
                </div>

                <div class="form-group" id="passwordGroup">
                    <label>Password *</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <div class="form-group">
                    <label>Role *</label>
                    <select id="role" name="role" required>
                        <option value="Cashier">Cashier</option>
                        <option value="Admin">Admin</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Status *</label>
                    <select id="isActive" name="is_active">
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn-save">Save</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Change Password Modal -->
    <div class="modal" id="passwordModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Change Password</h3>
            </div>
            <form id="passwordForm">
                <input type="hidden" id="passwordUserId">
                
                <div class="form-group">
                    <label>New Password *</label>
                    <input type="password" id="newPassword" required minlength="6">
                </div>

                <div class="form-group">
                    <label>Confirm Password *</label>
                    <input type="password" id="confirmPassword" required minlength="6">
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn-cancel" onclick="closePasswordModal()">Cancel</button>
                    <button type="submit" class="btn-save">Change Password</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let allUsers = [];
        const currentUserId = <?php echo $current_user_id; ?>;

        // Load users on page load
        loadUsers();

        function loadUsers() {
            fetch('../api/users/read.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data) {
                        allUsers = data.data;
                        displayUsers(allUsers);
                        updateStats();
                    } else {
                        document.getElementById('usersTableContainer').innerHTML = 
                            '<div class="empty-state"><div style="font-size: 64px;">👥</div><p>No users found</p></div>';
                    }
                })
                .catch(error => {
                    console.error('Error loading users:', error);
                    document.getElementById('usersTableContainer').innerHTML = 
                        '<div class="empty-state"><p>Error loading users</p></div>';
                });
        }

        function displayUsers(users) {
            if (users.length === 0) {
                document.getElementById('usersTableContainer').innerHTML = 
                    '<div class="empty-state"><div style="font-size: 64px;">👥</div><p>No users found</p></div>';
                return;
            }

            let html = `
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

            users.forEach(user => {
                const roleBadge = user.role === 'Admin' ? 'role-admin' : 'role-cashier';
                const statusBadge = user.is_active == 1 ? 'status-active' : 'status-inactive';
                const statusText = user.is_active == 1 ? 'Active' : 'Inactive';
                const createdDate = new Date(user.created_at).toLocaleDateString();
                
                const isCurrentUser = user.user_id == currentUserId;

                html += `
                    <tr>
                        <td>#${user.user_id}</td>
                        <td style="font-weight: 600;">${user.name}</td>
                        <td>${user.username}</td>
                        <td><span class="role-badge ${roleBadge}">${user.role}</span></td>
                        <td><span class="status-badge ${statusBadge}">${statusText}</span></td>
                        <td>${createdDate}</td>
                        <td class="actions">
                            <button class="btn-action btn-edit" onclick="editUser(${user.user_id})">Edit</button>
                            <button class="btn-action btn-password" onclick="changePassword(${user.user_id}, '${user.name}')">Password</button>
                            ${!isCurrentUser ? `<button class="btn-action btn-delete" onclick="deleteUser(${user.user_id}, '${user.name}')">Delete</button>` : ''}
                        </td>
                    </tr>
                `;
            });

            html += '</tbody></table>';
            document.getElementById('usersTableContainer').innerHTML = html;
        }

        function updateStats() {
            const totalUsers = allUsers.length;
            const totalAdmins = allUsers.filter(u => u.role === 'Admin').length;
            const totalCashiers = allUsers.filter(u => u.role === 'Cashier').length;
            const activeUsers = allUsers.filter(u => u.is_active == 1).length;

            document.getElementById('totalUsers').textContent = totalUsers;
            document.getElementById('totalAdmins').textContent = totalAdmins;
            document.getElementById('totalCashiers').textContent = totalCashiers;
            document.getElementById('activeUsers').textContent = activeUsers;
        }

        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Add New User';
            document.getElementById('userForm').reset();
            document.getElementById('userId').value = '';
            document.getElementById('passwordGroup').style.display = 'block';
            document.getElementById('password').required = true;
            document.getElementById('userModal').classList.add('active');
        }

        function editUser(userId) {
            const user = allUsers.find(u => u.user_id == userId);
            if (!user) return;

            document.getElementById('modalTitle').textContent = 'Edit User';
            document.getElementById('userId').value = user.user_id;
            document.getElementById('userName').value = user.name;
            document.getElementById('username').value = user.username;
            document.getElementById('role').value = user.role;
            document.getElementById('isActive').value = user.is_active;
            document.getElementById('passwordGroup').style.display = 'none';
            document.getElementById('password').required = false;

            document.getElementById('userModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('userModal').classList.remove('active');
        }

        function changePassword(userId, userName) {
            document.getElementById('passwordUserId').value = userId;
            document.getElementById('passwordForm').reset();
            document.getElementById('passwordModal').classList.add('active');
        }

        function closePasswordModal() {
            document.getElementById('passwordModal').classList.remove('active');
        }

        // Handle user form submission
        document.getElementById('userForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const userId = document.getElementById('userId').value;
            const isEdit = userId !== '';

            const formData = {
                name: document.getElementById('userName').value,
                username: document.getElementById('username').value,
                role: document.getElementById('role').value,
                is_active: parseInt(document.getElementById('isActive').value)
            };

            if (!isEdit) {
                formData.password = document.getElementById('password').value;
            } else {
                formData.user_id = parseInt(userId);
            }

            const url = isEdit ? '../api/users/update.php' : '../api/users/create.php';
            const method = isEdit ? 'PUT' : 'POST';

            fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(formData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    closeModal();
                    loadUsers();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while saving the user');
            });
        });

        // Handle password form submission
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;

            if (newPassword !== confirmPassword) {
                alert('Passwords do not match!');
                return;
            }

            const userId = document.getElementById('passwordUserId').value;

            fetch('../api/users/change_password.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    user_id: parseInt(userId),
                    new_password: newPassword
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    closePasswordModal();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while changing password');
            });
        });

        function deleteUser(userId, userName) {
            if (!confirm(`Are you sure you want to delete user "${userName}"?`)) {
                return;
            }

            fetch(`../api/users/delete.php?id=${userId}`, {
                method: 'DELETE'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    loadUsers();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while deleting the user');
            });
        }

        // Close modals when clicking outside
        document.getElementById('userModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });

        document.getElementById('passwordModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closePasswordModal();
            }
        });
    </script>
</body>
</html>