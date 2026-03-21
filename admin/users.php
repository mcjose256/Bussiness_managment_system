<?php
/**
 * User Management - Joetech BMS v2.0
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireAdmin();
$user_name       = $_SESSION['name'];
$user_role       = $_SESSION['role'];
$current_user_id = $_SESSION['user_id'];
$flash           = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users &mdash; <?php echo htmlspecialchars(getSetting('business_name', BUSINESS_NAME)); ?></title>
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
                <h1>Manage Users</h1>
                <p>System administrators and cashiers</p>
            </div>
            <div class="header-right">
                <span class="header-date"><?php echo date('l, d F Y'); ?></span>
                <button class="btn btn-primary" onclick="openAddModal()">+ Add New User</button>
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
                        <div class="stat-title">Total Users</div>
                        <div class="stat-icon blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
                    </div>
                    <div class="stat-value" id="totalUsers">—</div>
                    <div class="stat-label">All accounts</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Admins</div>
                        <div class="stat-icon purple"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></div>
                    </div>
                    <div class="stat-value" id="totalAdmins">—</div>
                    <div class="stat-label">Administrator accounts</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Cashiers</div>
                        <div class="stat-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg></div>
                    </div>
                    <div class="stat-value" id="totalCashiers">—</div>
                    <div class="stat-label">POS operators</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Active</div>
                        <div class="stat-icon orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></div>
                    </div>
                    <div class="stat-value" id="activeUsers">—</div>
                    <div class="stat-label">Active accounts</div>
                </div>
            </div>

            <!-- Table -->
            <div class="table-card">
                <div id="usersTableContainer">
                    <div class="loading-state"><span class="loading-dots">Loading users</span></div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Add / Edit User Modal -->
<div class="modal" id="userModal">
    <div class="modal-content">
        <div class="modal-header">
            <span class="modal-title" id="modalTitle">Add New User</span>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <form id="userForm">
            <input type="hidden" id="userId" name="user_id">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" id="userName" name="name" placeholder="e.g. John Mugisha" required>
            </div>
            <div class="form-group">
                <label>Username</label>
                <input type="text" id="username" name="username" placeholder="Login username" required>
            </div>
            <div class="form-group" id="passwordGroup">
                <label>Password</label>
                <input type="password" id="password" name="password" placeholder="Min. 6 characters" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Role</label>
                    <select id="role" name="role" required>
                        <option value="Cashier">Cashier</option>
                        <option value="Admin">Admin</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select id="isActive" name="is_active">
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
            </div>
        </form>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
            <button class="btn btn-primary" onclick="document.getElementById('userForm').dispatchEvent(new Event('submit'))">Save User</button>
        </div>
    </div>
</div>

<!-- Change Password Modal -->
<div class="modal" id="passwordModal">
    <div class="modal-content">
        <div class="modal-header">
            <span class="modal-title">Change Password</span>
            <button class="modal-close" onclick="closePasswordModal()">&times;</button>
        </div>
        <form id="passwordForm">
            <input type="hidden" id="passwordUserId">
            <div class="form-group">
                <label>New Password</label>
                <input type="password" id="newPassword" placeholder="Min. 6 characters" required minlength="6">
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" id="confirmPassword" placeholder="Repeat password" required minlength="6">
            </div>
        </form>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closePasswordModal()">Cancel</button>
            <button class="btn btn-primary" onclick="document.getElementById('passwordForm').dispatchEvent(new Event('submit'))">Change Password</button>
        </div>
    </div>
</div>

<script>
let allUsers = [];
const currentUserId = <?php echo (int)$current_user_id; ?>;

loadUsers();

async function loadUsers() {
    try {
        const r = await fetch('../api/users/read.php');
        const d = await r.json();
        if (d.success && d.data) {
            allUsers = d.data;
            renderUsers(allUsers);
            updateStats();
        } else {
            document.getElementById('usersTableContainer').innerHTML = '<div class="empty-state">No users found.</div>';
        }
    } catch(e) {
        document.getElementById('usersTableContainer').innerHTML = '<div class="empty-state">Error loading users.</div>';
    }
}

function renderUsers(users) {
    if (!users.length) {
        document.getElementById('usersTableContainer').innerHTML = '<div class="empty-state">No users found.</div>';
        return;
    }
    const rows = users.map(u => {
        const roleCls   = u.role === 'Admin' ? 'badge-purple' : 'badge-info';
        const statusCls = u.is_active == 1 ? 'badge-success' : 'badge-danger';
        const date      = new Date(u.created_at).toLocaleDateString('en-UG', {day:'2-digit',month:'short',year:'numeric'});
        const isSelf    = u.user_id == currentUserId;
        return `<tr>
            <td><strong>#${u.user_id}</strong></td>
            <td>
                <div style="display:flex;align-items:center;gap:9px;">
                    <div style="width:30px;height:30px;border-radius:50%;background:var(--accent-light);color:var(--accent);display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:600;flex-shrink:0;">${u.name.charAt(0).toUpperCase()}</div>
                    <span style="font-weight:500;">${u.name}</span>
                </div>
            </td>
            <td style="color:var(--gray-600)">${u.username}</td>
            <td><span class="badge ${roleCls}">${u.role}</span></td>
            <td><span class="badge ${statusCls}">${u.is_active == 1 ? 'Active' : 'Inactive'}</span></td>
            <td style="color:var(--gray-400);font-size:12px;">${date}</td>
            <td>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                    <button class="btn btn-outline btn-sm" onclick="editUser(${u.user_id})">Edit</button>
                    <button class="btn btn-warning btn-sm" onclick="changePassword(${u.user_id})">Password</button>
                    ${!isSelf ? `<button class="btn btn-danger btn-sm" onclick="deleteUser(${u.user_id},'${u.name.replace(/'/g,"\\'")}')">Delete</button>` : ''}
                </div>
            </td>
        </tr>`;
    }).join('');

    document.getElementById('usersTableContainer').innerHTML = `<table>
        <thead><tr>
            <th>#</th><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Created</th><th>Actions</th>
        </tr></thead>
        <tbody>${rows}</tbody>
    </table>`;
}

function updateStats() {
    document.getElementById('totalUsers').textContent    = allUsers.length;
    document.getElementById('totalAdmins').textContent   = allUsers.filter(u => u.role === 'Admin').length;
    document.getElementById('totalCashiers').textContent = allUsers.filter(u => u.role === 'Cashier').length;
    document.getElementById('activeUsers').textContent   = allUsers.filter(u => u.is_active == 1).length;
}

function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Add New User';
    document.getElementById('userForm').reset();
    document.getElementById('userId').value = '';
    document.getElementById('passwordGroup').style.display = '';
    document.getElementById('password').required = true;
    document.getElementById('userModal').classList.add('active');
}

function editUser(id) {
    const u = allUsers.find(u => u.user_id == id);
    if (!u) return;
    document.getElementById('modalTitle').textContent = 'Edit User';
    document.getElementById('userId').value   = u.user_id;
    document.getElementById('userName').value = u.name;
    document.getElementById('username').value = u.username;
    document.getElementById('role').value     = u.role;
    document.getElementById('isActive').value = u.is_active;
    document.getElementById('passwordGroup').style.display = 'none';
    document.getElementById('password').required = false;
    document.getElementById('userModal').classList.add('active');
}

function closeModal() { document.getElementById('userModal').classList.remove('active'); }

function changePassword(id) {
    document.getElementById('passwordUserId').value = id;
    document.getElementById('passwordForm').reset();
    document.getElementById('passwordModal').classList.add('active');
}

function closePasswordModal() { document.getElementById('passwordModal').classList.remove('active'); }

document.getElementById('userForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const id     = document.getElementById('userId').value;
    const isEdit = !!id;
    const data   = {
        name:      document.getElementById('userName').value,
        username:  document.getElementById('username').value,
        role:      document.getElementById('role').value,
        is_active: parseInt(document.getElementById('isActive').value)
    };
    if (!isEdit) data.password = document.getElementById('password').value;
    else         data.user_id  = parseInt(id);

    try {
        const r = await fetch(isEdit ? '../api/users/update.php' : '../api/users/create.php', {
            method: isEdit ? 'PUT' : 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify(data)
        });
        const res = await r.json();
        if (res.success) { closeModal(); loadUsers(); }
        else alert('Error: ' + res.message);
    } catch(e) { alert('Connection error.'); }
});

document.getElementById('passwordForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const np = document.getElementById('newPassword').value;
    const cp = document.getElementById('confirmPassword').value;
    if (np !== cp) { alert('Passwords do not match.'); return; }
    try {
        const r = await fetch('../api/users/change_password.php', {
            method: 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({ user_id: parseInt(document.getElementById('passwordUserId').value), new_password: np })
        });
        const d = await r.json();
        if (d.success) { closePasswordModal(); alert(d.message); }
        else alert('Error: ' + d.message);
    } catch(e) { alert('Connection error.'); }
});

async function deleteUser(id, name) {
    if (!confirm(`Delete user "${name}"? This cannot be undone.`)) return;
    try {
        const r = await fetch(`../api/users/delete.php?id=${id}`, { method:'DELETE' });
        const d = await r.json();
        if (d.success) loadUsers();
        else alert('Error: ' + d.message);
    } catch(e) { alert('Connection error.'); }
}

// Close modals on backdrop click
['userModal','passwordModal'].forEach(id => {
    document.getElementById(id).addEventListener('click', function(e) {
        if (e.target === this) this.classList.remove('active');
    });
});
</script>
</body>
</html>
