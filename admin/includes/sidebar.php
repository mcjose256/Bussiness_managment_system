<?php
/**
 * Master Sidebar - Joetech Business Management System v2.0
 * Clean light professional design
 */

$currentPage = basename($_SERVER['PHP_SELF']);
$businessName = getSetting('business_name', BUSINESS_NAME);
$userName = $_SESSION['name'] ?? 'Admin';
$userRole = $_SESSION['role'] ?? 'Administrator';
$userInitials = strtoupper(implode('', array_map(fn($w) => $w[0], explode(' ', trim($userName)))));
$userInitials = substr($userInitials, 0, 2);

// SVG icon helper — returns inline SVG
function navIcon(string $name): string {
    $icons = [
        'dashboard'  => '<path d="M3 3h6v6H3V3zm0 8h6v6H3v-6zm8-8h6v6h-6V3zm0 8h6v6h-6v-6z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>',
        'sales'      => '<path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2m-6 9l2 2 4-4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>',
        'reports'    => '<path d="M3 3v18h18M7 16l4-4 4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>',
        'products'   => '<path d="M20 7H4a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1V8a1 1 0 0 0-1-1zm-9 8H7v-2h4v2zm6-4H7v-2h10v2z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>',
        'stock'      => '<path d="M20 12V22H4V12M22 7H2v5h20V7zM12 22V7M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7zm0 0h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>',
        'expenses'   => '<path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 0v20M17 8H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>',
        'profit'     => '<path d="M3 21l9-18 9 18M6 15h12" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>',
        'users'      => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm8 4a3 3 0 0 1 3 3v2m-3-9a4 4 0 0 0 0-8" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>',
        'settings'   => '<path d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z" fill="none" stroke="currentColor" stroke-width="1.5"/>',
        'logout'     => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>',
        'service'    => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>',
    ];
    $path = $icons[$name] ?? $icons['dashboard'];
    return '<svg class="menu-icon" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">' . $path . '</svg>';
}
?>

<button type="button" class="mobile-nav-toggle" aria-label="Open navigation" aria-controls="adminSidebar" aria-expanded="false">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
        <line x1="4" y1="7" x2="20" y2="7"></line>
        <line x1="4" y1="12" x2="20" y2="12"></line>
        <line x1="4" y1="17" x2="20" y2="17"></line>
    </svg>
</button>
<div class="mobile-nav-backdrop" hidden></div>

<div class="sidebar" id="adminSidebar">
    <div class="sidebar-header">
        <?php
        $sidebarLogo = getSetting('business_logo', '');
        if ($sidebarLogo):
            $sidebarLogoUrl = rtrim(BASE_URL, '/') . '/' . ltrim($sidebarLogo, '/');
        ?>
        <div style="margin-bottom:10px;">
            <img src="<?php echo htmlspecialchars($sidebarLogoUrl); ?>" alt="<?php echo htmlspecialchars($businessName); ?>"
                 style="max-height:40px;max-width:160px;width:auto;object-fit:contain;display:block;">
        </div>
        <?php endif; ?>
        <div class="sidebar-brand"><?php echo htmlspecialchars($businessName); ?></div>
        <div class="sidebar-brand-tag">Business Management</div>
    </div>

    <div class="sidebar-menu">

        <div class="menu-section">
            <div class="menu-section-title">Main</div>

            <a href="dashboard.php" class="menu-item <?php echo ($currentPage === 'dashboard.php') ? 'active' : ''; ?>">
                <?php echo navIcon('dashboard'); ?>
                <span>Dashboard</span>
            </a>

            <a href="sales.php" class="menu-item <?php echo ($currentPage === 'sales.php') ? 'active' : ''; ?>">
                <?php echo navIcon('sales'); ?>
                <span>Sales Records</span>
            </a>

            <a href="service_orders.php" class="menu-item <?php echo ($currentPage === 'service_orders.php') ? 'active' : ''; ?>">
                <?php echo navIcon('service'); ?>
                <span>Service Orders</span>
            </a>

            <a href="reports.php" class="menu-item <?php echo ($currentPage === 'reports.php') ? 'active' : ''; ?>">
                <?php echo navIcon('reports'); ?>
                <span>Analytics &amp; Reports</span>
            </a>
        </div>

        <div class="menu-section">
            <div class="menu-section-title">Inventory</div>

            <a href="products.php" class="menu-item <?php echo ($currentPage === 'products.php') ? 'active' : ''; ?>">
                <?php echo navIcon('products'); ?>
                <span>Products &amp; Services</span>
            </a>

            <a href="stock_management.php" class="menu-item <?php echo ($currentPage === 'stock_management.php') ? 'active' : ''; ?>">
                <?php echo navIcon('stock'); ?>
                <span>Stock Control</span>
            </a>
        </div>

        <div class="menu-section">
            <div class="menu-section-title">Finance</div>

            <a href="expenses.php" class="menu-item <?php echo ($currentPage === 'expenses.php') ? 'active' : ''; ?>">
                <?php echo navIcon('expenses'); ?>
                <span>Business Expenses</span>
            </a>

            <a href="profit_report.php" class="menu-item <?php echo ($currentPage === 'profit_report.php') ? 'active' : ''; ?>">
                <?php echo navIcon('profit'); ?>
                <span>Profit Analysis</span>
            </a>
        </div>

        <div class="menu-section">
            <div class="menu-section-title">System</div>

            <a href="users.php" class="menu-item <?php echo ($currentPage === 'users.php') ? 'active' : ''; ?>">
                <?php echo navIcon('users'); ?>
                <span>Manage Users</span>
            </a>

            <a href="settings.php"
               class="menu-item <?php echo ($currentPage === 'settings.php') ? 'active' : ''; ?> <?php echo isDeveloper() ? 'developer-mode' : ''; ?>">
                <?php echo navIcon('settings'); ?>
                <span><?php echo isDeveloper() ? 'Developer Settings' : 'Settings'; ?></span>
            </a>

            <a href="../api/auth/logout.php" class="menu-item danger">
                <?php echo navIcon('logout'); ?>
                <span>Logout</span>
            </a>
        </div>

    </div>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-avatar"><?php echo htmlspecialchars($userInitials); ?></div>
            <div>
                <div class="sidebar-user-name"><?php echo htmlspecialchars($userName); ?></div>
                <div class="sidebar-user-role"><?php echo htmlspecialchars(ucfirst($userRole)); ?></div>
            </div>
        </div>
        <div class="sidebar-version">
            v<?php echo APP_VERSION; ?> &middot; &copy; <?php echo date('Y'); ?> Joetech Solutions<br>
            <a href="tel:<?php echo BUSINESS_PHONE; ?>">Support: <?php echo BUSINESS_PHONE; ?></a>
        </div>
    </div>
</div>

<script>
(() => {
    const toggle = document.querySelector('.mobile-nav-toggle');
    const backdrop = document.querySelector('.mobile-nav-backdrop');
    if (!toggle || !backdrop) return;

    const setOpen = (open) => {
        document.body.classList.toggle('admin-nav-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        backdrop.hidden = !open;
    };

    toggle.addEventListener('click', () => {
        setOpen(!document.body.classList.contains('admin-nav-open'));
    });

    backdrop.addEventListener('click', () => setOpen(false));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setOpen(false);
        }
    });

    document.querySelectorAll('.sidebar a').forEach((link) => {
        link.addEventListener('click', () => {
            if (window.innerWidth <= 900) {
                setOpen(false);
            }
        });
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 900) {
            setOpen(false);
        }
    });
})();
</script>
