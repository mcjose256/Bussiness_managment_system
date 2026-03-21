<?php
/**
 * Login Page - Joetech Business Management System
 * Root index.php — acts as the system entry point
 */

require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/session.php';
require_once 'config/database.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: ' . (isAdmin() ? 'admin/dashboard.php' : 'pos/pos_terminal.php'));
    exit();
}

$error   = isset($_GET['error'])   ? sanitize($_GET['error'])   : '';
$success = isset($_GET['success']) ? sanitize($_GET['success']) : '';
$businessName    = getBusinessName();
$businessLogo    = getSetting('business_logo', '');
$businessLogoUrl = $businessLogo ? rtrim(BASE_URL, '/') . '/' . ltrim($businessLogo, '/') : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In &mdash; <?php echo htmlspecialchars($businessName); ?></title>
    <link rel="icon" type="image/png" href="favicon.php">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600&family=Fraunces:opsz,wght@9..144,400;9..144,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body>

<div class="login-wrapper">
    <div class="login-card">

        <div class="login-brand">
            <?php if ($businessLogoUrl): ?>
            <div style="margin-bottom:16px;">
                <img src="<?php echo htmlspecialchars($businessLogoUrl); ?>"
                     alt="<?php echo htmlspecialchars($businessName); ?>"
                     style="max-height:64px;max-width:200px;width:auto;object-fit:contain;display:block;margin:0 auto;">
            </div>
            <?php else: ?>
            <div class="login-logo">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                    <polyline points="9 22 9 12 15 12 15 22"/>
                </svg>
            </div>
            <?php endif; ?>
            <h1><?php echo htmlspecialchars($businessName); ?></h1>
            <p>Sales &amp; Business Management System</p>
        </div>

        <?php if ($error): ?>
            <div class="login-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="login-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <div id="alertBox" style="display:none"></div>

        <form id="loginForm" autocomplete="on">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username"
                       placeholder="Enter your username"
                       autocomplete="username"
                       autofocus required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                       placeholder="Enter your password"
                       autocomplete="current-password"
                       required>
            </div>
            <button type="submit" class="btn-login" id="loginBtn">Sign in</button>
        </form>

    </div>

    <div class="login-footer">
        &copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($businessName); ?><br>
        Need help? <a href="tel:<?php echo BUSINESS_PHONE; ?>"><?php echo BUSINESS_PHONE; ?></a>
    </div>
</div>

<script>
    const form    = document.getElementById('loginForm');
    const btn     = document.getElementById('loginBtn');
    const alertBox = document.getElementById('alertBox');

    function showAlert(message, type) {
        alertBox.className = type === 'error' ? 'login-error' : 'login-success';
        alertBox.textContent = message;
        alertBox.style.display = 'block';
    }

    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        alertBox.style.display = 'none';
        btn.textContent  = 'Signing in…';
        btn.disabled     = true;

        const username = document.getElementById('username').value.trim();
        const password = document.getElementById('password').value;

        try {
            const res  = await fetch('api/auth/login.php', {
                method:  'POST',
                headers: { 'Content-Type': 'application/json' },
                body:    JSON.stringify({ username, password })
            });
            const data = await res.json();

            if (data.success) {
                btn.textContent = 'Redirecting…';
                const role = (data.data?.role || '').toLowerCase();
                window.location.href = role === 'admin'
                    ? 'admin/dashboard.php'
                    : 'pos/pos_terminal.php';
            } else {
                showAlert(data.message || 'Invalid username or password.', 'error');
                btn.textContent = 'Sign in';
                btn.disabled    = false;
                document.getElementById('password').value = '';
                document.getElementById('password').focus();
            }
        } catch (err) {
            showAlert('Connection error. Please check your network.', 'error');
            btn.textContent = 'Sign in';
            btn.disabled    = false;
        }
    });
</script>

</body>
</html>
