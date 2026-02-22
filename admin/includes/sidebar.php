<?php
/**
 * Master Sidebar - Joetech Business
 * Features: Developer-locking, Dynamic Active Tabs, and Branding
 */

// Get current filename to highlight active menu item
$currentPage = basename($_SERVER['PHP_SELF']);
$masterUser = 'joetech'; // Your specific developer username
?>

<!-- Sidebar -->
<div class="sidebar" style="display: flex; flex-direction: column; height: 100vh;">
    <div class="sidebar-header">
        <!-- Pulls the Business Name from Database, falls back to Joetech if empty -->
        <h2><?php echo getSetting('business_name', BUSINESS_NAME); ?></h2>
        <p>Admin Panel</p>
    </div>

    <div class="sidebar-menu" style="flex: 1; overflow-y: auto;">
        <!-- MAIN SECTION -->
        <div class="menu-section">
            <div class="menu-section-title" style="padding: 0 20px; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; opacity: 0.6; margin-bottom: 10px;">Main</div>
            
            <a href="dashboard.php" class="menu-item <?php echo ($currentPage == 'dashboard.php') ? 'active' : ''; ?>">
                <span>📊 Dashboard</span>
            </a>
            
            <a href="sales.php" class="menu-item <?php echo ($currentPage == 'sales.php') ? 'active' : ''; ?>">
                <span>💰 Sales Records</span>
            </a>
            
            <a href="reports.php" class="menu-item <?php echo ($currentPage == 'reports.php') ? 'active' : ''; ?>">
                <span>📈 Analytics Reports</span>
            </a>
        </div>

        <!-- INVENTORY SECTION -->
        <div class="menu-section">
            <div class="menu-section-title" style="padding: 0 20px; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; opacity: 0.6; margin-bottom: 10px;">Inventory</div>
            
            <a href="products.php" class="menu-item <?php echo ($currentPage == 'products.php') ? 'active' : ''; ?>">
                <span>📦 Products & Services</span>
            </a>
            
            <a href="stock_management.php" class="menu-item <?php echo ($currentPage == 'stock_management.php') ? 'active' : ''; ?>">
                <span>📋 Stock Control</span>
            </a>
        </div>

        <!-- FINANCE SECTION -->
        <div class="menu-section">
            <div class="menu-section-title" style="padding: 0 20px; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; opacity: 0.6; margin-bottom: 10px;">Finance</div>
            
            <a href="expenses.php" class="menu-item <?php echo ($currentPage == 'expenses.php') ? 'active' : ''; ?>">
                <span>💸 Business Expenses</span>
            </a>
            
            <a href="profit_report.php" class="menu-item <?php echo ($currentPage == 'profit_report.php') ? 'active' : ''; ?>">
                <span>💵 Profit Analysis</span>
            </a>
        </div>

        <!-- SYSTEM SECTION -->
        <div class="menu-section">
            <div class="menu-section-title" style="padding: 0 20px; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; opacity: 0.6; margin-bottom: 10px;">System</div>
            
            <a href="users.php" class="menu-item <?php echo ($currentPage == 'users.php') ? 'active' : ''; ?>">
                <span>👥 Manage Users</span>
            </a>
            
            <!-- DEVELOPER LOCK: Only 'joetech' can see this link -->
            <?php if (isset($_SESSION['username']) && $_SESSION['username'] === $masterUser): ?>
                <a href="settings.php" class="menu-item <?php echo ($currentPage == 'settings.php') ? 'active' : ''; ?>" style="background: rgba(0,0,0,0.2); border-left-color: #ffeb3b;">
                    <span>⚙️ Developer Settings</span>
                </a>
            <?php endif; ?>

            <a href="../api/auth/logout.php" class="menu-item" style="color: #ff9b9b; margin-top: 10px;">
                <span>🚪 Logout</span>
            </a>
        </div>
    </div>

    <!-- PERMANENT BRANDING FOOTER (Protects your system) -->
    <div class="sidebar-footer" style="padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.1);">
        <div style="font-size: 10px; color: rgba(255,255,255,0.5); line-height: 1.4;">
            <strong>Joetech Solutions Managment System</strong><br>
            Version 1.0.0 <br>
            <span style="color: rgba(255,255,255,0.3);">© <?php echo date('Y'); ?> All Rights Reserved.</span>
            <br><br>
            <a href="tel:+256756884382" style="color: #fff; text-decoration: none; font-weight: 600;">Support: +256 756 884382</a>
        </div>
    </div>
</div>