<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireAdmin();
$user_name = $_SESSION['name'];
$user_role = $_SESSION['role'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Settings - <?php echo APP_NAME; ?></title>
    <style>
        /* Pro CSS to match your brand */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f6fa; display: flex; min-height: 100vh; }

        /* Sidebar Styles (Matching Dashboard) */
        .sidebar { width: 260px; background: linear-gradient(180deg, #667eea 0%, #764ba2 100%); color: white; position: fixed; height: 100vh; overflow-y: auto; box-shadow: 2px 0 10px rgba(0,0,0,0.1); }
        .sidebar-header { padding: 30px 20px; background: rgba(0,0,0,0.1); border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-menu { padding: 20px 0; }
        .menu-item { display: block; padding: 12px 20px; color: white; text-decoration: none; transition: all 0.3s; border-left: 3px solid transparent; font-size: 14px; }
        .menu-item:hover, .menu-item.active { background: rgba(255,255,255,0.1); border-left-color: white; font-weight: 600; }

        .main-content { flex: 1; margin-left: 260px; padding: 0; }
        .top-header { background: white; padding: 20px 40px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 100; }
        .page-content { padding: 40px; }

        /* Settings Card */
        .settings-card { background: white; padding: 35px; border-radius: 15px; box-shadow: 0 2px 15px rgba(0,0,0,0.08); max-width: 900px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; font-size: 14px; }
        .form-group input, .form-group textarea { width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px; transition: 0.3s; }
        .form-group input:focus { border-color: #667eea; outline: none; }
        
        .btn-save { background: #4caf50; color: white; padding: 14px 30px; border: none; border-radius: 8px; cursor: pointer; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; transition: 0.3s; }
        .btn-save:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(76, 175, 80, 0.4); }

        .danger-zone { margin-top: 40px; border: 2px dashed #f44336; padding: 25px; border-radius: 15px; background: #fff5f5; max-width: 900px; }
        .btn-reset { background: #f44336; color: white; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; margin-top: 10px; }
    </style>
</head>
<body>
    
    <!-- Using the Master Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="top-header">
            <div>
                <h1>System Settings</h1>
                <p style="color: #666; font-size: 14px;">Update business details and branding</p>
            </div>
            <div style="text-align: right;">
                <div style="font-weight: 600;"><?php echo $user_name; ?></div>
                <div style="font-size: 12px; color: #999;"><?php echo $user_role; ?></div>
            </div>
        </div>

        <div class="page-content">
            <div class="settings-card">
                <form id="settingsForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Business Name</label>
                            <input type="text" name="business_name" id="business_name" placeholder="Joetech Solutions">
                        </div>
                        <div class="form-group">
                            <label>Business Phone</label>
                            <input type="text" name="business_phone" id="business_phone" placeholder="+256...">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Business Address</label>
                        <input type="text" name="business_address" id="business_address" placeholder="Physical location">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Currency Symbol</label>
                            <input type="text" name="currency_symbol" id="currency_symbol" value="UGX">
                        </div>
                        <div class="form-group">
                            <label>Low Stock Threshold</label>
                            <input type="number" name="low_stock_threshold" id="low_stock_threshold" value="10">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Receipt Footer Message</label>
                        <textarea name="receipt_footer" id="receipt_footer" rows="2" placeholder="Thank you message..."></textarea>
                    </div>

                    <button type="submit" class="btn-save" id="saveBtn">✓ Save All Settings</button>
                </form>
            </div>

            <div class="danger-zone">
                <h3 style="color: #d32f2f; margin-bottom: 5px;">Danger Zone: Factory Reset</h3>
                <p style="font-size: 13px; color: #666;">Clears all Sales, Expenses, and Stock history. Only use this for fresh shop setups.</p>
                <button class="btn-reset" onclick="resetSystem()">Wipe All Transactional Data</button>
            </div>
        </div>
    </div>

    <script>
        // Load Settings on Page Load
        document.addEventListener('DOMContentLoaded', function() {
            fetch('../api/settings/read.php')
                .then(r => r.json())
                .then(data => {
                    if(data.success && data.data) {
                        for (const [key, value] of Object.entries(data.data)) {
                            const field = document.getElementById(key);
                            if(field) field.value = value;
                        }
                    }
                })
                .catch(err => console.log("Note: Settings table might be empty."));
        });

        // Handle Save Button
        document.getElementById('settingsForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const saveBtn = document.getElementById('saveBtn');
            saveBtn.textContent = 'Saving...';
            saveBtn.disabled = true;

            const formData = new FormData(this);
            const data = Object.fromEntries(formData.entries());

            fetch('../api/settings/update.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(r => r.json())
            .then(res => {
                alert(res.message);
                saveBtn.textContent = '✓ Save All Settings';
                saveBtn.disabled = false;
            })
            .catch(err => {
                alert("Error connecting to server.");
                saveBtn.textContent = '✓ Save All Settings';
                saveBtn.disabled = false;
            });
        });

        function resetSystem() {
    if(confirm("DANGER! This will delete ALL sales, expenses, and history. Are you 100% sure?")) {
        const check = prompt("Type 'CONFIRM' to delete all data:");
        
        if(check === 'CONFIRM') {
            // Ensure this path is correct! 
            // If the file is in api/admin/reset_system.php, use this:
            fetch('../api/admin/reset_system.php') 
                .then(r => r.json())
                .then(res => {
                    if(data.success) {
                        alert(res.message);
                        window.location.reload(); // Refresh to see the zeros
                    } else {
                        alert("Error: " + res.message);
                    }
                })
                .catch(err => alert("Server connection error during reset."));
        }
    }
}
    </script>
</body>
</html>