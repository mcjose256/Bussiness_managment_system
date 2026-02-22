<?php
/**
 * Login Page
 * Joetech Business System
 */

// 1. Include configuration and functions FIRST
require_once 'config/config.php';
require_once 'includes/functions.php'; // <--- THIS WAS MISSING
require_once 'includes/session.php';
require_once 'config/database.php';

// If already logged in, redirect to appropriate dashboard
if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: pos/pos_terminal.php');
    }
    exit();
}

// 2. Get error/success messages (sanitize now works because functions.php is included)
$error = isset($_GET['error']) ? sanitize($_GET['error']) : '';
$success = isset($_GET['success']) ? sanitize($_GET['success']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo APP_NAME; ?></title>
    <style>
        /* Keep your existing CSS styles here */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; justify-content: center; align-items: center; padding: 20px; }
        .login-container { background: white; border-radius: 20px; box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3); overflow: hidden; max-width: 450px; width: 100%; }
        .login-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 40px 30px; text-align: center; }
        .login-body { padding: 40px 30px; }
        .alert { padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; }
        .alert-error { background-color: #fee; color: #c33; border: 1px solid #fcc; }
        .alert-success { background-color: #efe; color: #3c3; border: 1px solid #cfc; }
        .form-group { margin-bottom: 25px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; color: #333; }
        .form-group input { width: 100%; padding: 14px 16px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 15px; }
        .btn-login { width: 100%; padding: 15px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 10px; font-size: 16px; font-weight: 600; cursor: pointer; text-transform: uppercase; }
        .login-footer { text-align: center; padding: 20px 30px; background-color: #f8f9fa; border-top: 1px solid #e0e0e0; font-size: 13px; }
        .loading { display: none; text-align: center; margin-top: 10px; color: #667eea; }
        .loading.active { display: block; }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1><h1><?php echo getSetting('business_name', APP_NAME); ?></h1></h1>
            <p>Sales & Profit Monitoring System</p>
        </div>

        <div class="login-body">
            <!-- Alert Messages -->
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <form id="loginForm">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" id="username" required autofocus placeholder="Enter username">
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input type="password" id="password" required placeholder="Enter password">
                </div>

                <button type="submit" class="btn-login">Login</button>
                <div class="loading" id="loading">Verifying credentials...</div>
            </form>
        </div>

        <div class="login-footer">
            <p>&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?></p>
        </div>
    </div>
    

    <script>
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const loadingEl = document.getElementById('loading');
            const submitBtn = document.querySelector('.btn-login');
            
            loadingEl.classList.add('active');
            submitBtn.disabled = true;
            
            const username = document.getElementById('username').value;
            const password = document.getElementById('password').value;
            
            fetch('api/auth/login.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ username: username, password: password })
            })
            .then(response => response.json())
            .then(data => {
                loadingEl.classList.remove('active');
                submitBtn.disabled = false;
                
                if (data.success) {
                    // Redirect based on role returned from API
                    if (data.data.role === 'Admin') {
                        window.location.href = 'admin/dashboard.php';
                    } else {
                        window.location.href = 'pos/pos_terminal.php';
                    }
                } else {
                    alert(data.message || 'Login failed');
                }
            })
            .catch(error => {
                loadingEl.classList.remove('active');
                submitBtn.disabled = false;
                alert('Connection error. Please check your network.');
            });
        });
    </script>
</body>
</html>