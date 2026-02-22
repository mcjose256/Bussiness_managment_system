<?php
/**
 * Stock Management - Joetech Business
 * Add, adjust, and track inventory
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
    <title>Stock Management - <?php echo APP_NAME; ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f6fa; display: flex; min-height: 100vh; }

        /* Sidebar */
        .sidebar { width: 260px; background: linear-gradient(180deg, #667eea 0%, #764ba2 100%); color: white; position: fixed; height: 100vh; overflow-y: auto; box-shadow: 2px 0 10px rgba(0,0,0,0.1); }
        .sidebar-header { padding: 30px 20px; background: rgba(0,0,0,0.1); border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-menu { padding: 20px 0; }
        .menu-item { display: block; padding: 12px 20px; color: white; text-decoration: none; transition: all 0.3s; border-left: 3px solid transparent; }
        .menu-item:hover, .menu-item.active { background: rgba(255,255,255,0.1); border-left-color: white; }

        /* Main Content */
        .main-content { flex: 1; margin-left: 260px; padding: 0; }
        .top-header { background: white; padding: 20px 40px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 100; }
        .page-content { padding: 40px; }

        /* Stats */
        .stats-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-box { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .stat-box h4 { font-size: 12px; color: #666; text-transform: uppercase; margin-bottom: 10px; }
        .stat-box .value { font-size: 28px; font-weight: 700; color: #333; }

        /* Tabs */
        .tabs { display: flex; gap: 10px; margin-bottom: 20px; border-bottom: 2px solid #e0e0e0; }
        .tab { padding: 12px 24px; background: none; border: none; border-bottom: 3px solid transparent; cursor: pointer; font-weight: 600; color: #666; transition: all 0.3s; }
        .tab.active { color: #667eea; border-bottom-color: #667eea; }

        /* Table */
        .stock-card { background: white; border-radius: 15px; box-shadow: 0 2px 15px rgba(0,0,0,0.08); overflow: hidden; margin-bottom: 30px; }
        .stock-table { width: 100%; border-collapse: collapse; }
        .stock-table th { padding: 15px; text-align: left; font-size: 12px; color: #666; background: #f8f9fa; border-bottom: 2px solid #e0e0e0; }
        .stock-table td { padding: 15px; border-bottom: 1px solid #f0f0f0; font-size: 14px; }
        
        .badge { padding: 4px 8px; border-radius: 4px; font-weight: 600; font-size: 11px; }
        .badge-out { background: #ffebee; color: #f44336; }
        .badge-low { background: #fff3e0; color: #ff9800; }
        .badge-good { background: #e8f5e9; color: #4caf50; }

        .btn-adjust { background: #667eea; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 12px; }

        /* Modal */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; justify-content: center; align-items: center; }
        .modal.active { display: flex; }
        .modal-content { background: white; padding: 30px; border-radius: 15px; width: 400px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 14px; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; }
        .modal-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
        .btn-save { background: #4caf50; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; }
        .btn-close { background: #999; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="top-header">
            <h1>Stock Management</h1>
            <div class="user-info">Logged in as: <strong><?php echo $user_name; ?></strong></div>
        </div>

        <div class="page-content">
            <div class="stats-row">
                <div class="stat-box"><h4>Total Products</h4><div class="value" id="totalProducts">0</div></div>
                <div class="stat-box"><h4>Stock Value</h4><div class="value" id="stockValue">UGX 0</div></div>
                <div class="stat-box"><h4>Low Stock</h4><div class="value" id="lowStockCount">0</div></div>
                <div class="stat-box"><h4>Out of Stock</h4><div class="value" id="outOfStockCount">0</div></div>
            </div>

            <div class="tabs">
                <button class="tab active" onclick="switchTab('inventory')">Current Inventory</button>
                <button class="tab" onclick="switchTab('movements')">Stock Movements</button>
            </div>

            <div id="inventorySection" class="stock-card">
                <table class="stock-table">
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
                        <!-- Data will be loaded here -->
                    </tbody>
                </table>
            </div>

            <div id="movementsSection" class="stock-card" style="display:none;">
                <table class="stock-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Product</th>
                            <th>Type</th>
                            <th>Qty</th>
                            <th>Reference</th>
                        </tr>
                    </thead>
                    <tbody id="movementsTableBody">
                        <!-- Data will be loaded here -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Stock Adjustment Modal -->
    <div class="modal" id="adjustModal">
        <div class="modal-content">
            <h3>Adjust Stock</h3>
            <p id="adjustProductName" style="margin-bottom: 15px; font-weight: bold; color: #667eea;"></p>
            <form id="adjustForm">
                <input type="hidden" id="adjustProductId">
                <div class="form-group">
                    <label>Adjustment Type</label>
                    <select id="adjType">
                        <option value="add">Add Stock (Restock)</option>
                        <option value="subtract">Subtract Stock (Damage/Loss)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Quantity</label>
                    <input type="number" id="adjQty" min="1" required>
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <input type="text" id="adjNotes" placeholder="e.g. Monthly Restock">
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-close" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn-save">Update Stock</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // ON PAGE LOAD
        document.addEventListener('DOMContentLoaded', function() {
            loadStockStats();
            loadInventoryList();
        });

        function switchTab(tab) {
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            event.target.classList.add('active');
            
            if(tab === 'inventory') {
                document.getElementById('inventorySection').style.display = 'block';
                document.getElementById('movementsSection').style.display = 'none';
                loadInventoryList();
            } else {
                document.getElementById('inventorySection').style.display = 'none';
                document.getElementById('movementsSection').style.display = 'block';
                loadMovementsList();
            }
        }

        // LOAD THE TOP 4 CARDS
        function loadStockStats() {
            fetch('../api/reports/stock_report.php')
                .then(r => r.json())
                .then(data => {
                    if(data.success) {
                        const s = data.data;
                        document.getElementById('totalProducts').textContent = s.total_products || 0;
                        document.getElementById('stockValue').textContent = formatCurrency(s.total_stock_value || 0);
                        document.getElementById('lowStockCount').textContent = s.low_stock_count || 0;
                        document.getElementById('outOfStockCount').textContent = s.out_of_stock || 0;
                    }
                });
        }

        // LOAD THE PRODUCT TABLE
        function loadInventoryList() {
            fetch('../api/products/read.php')
                .then(r => r.json())
                .then(data => {
                    const tbody = document.getElementById('inventoryTableBody');
                    tbody.innerHTML = '';
                    
                    // Filter: Only physical products, not services
                    const physicalItems = data.data.filter(i => i.product_type === 'Product');

                    physicalItems.forEach(item => {
                        let status = '<span class="badge badge-good">Good</span>';
                        if(item.stock_quantity <= 0) status = '<span class="badge badge-out">Out of Stock</span>';
                        else if(item.stock_quantity <= 10) status = '<span class="badge badge-low">Low Stock</span>';

                        tbody.innerHTML += `
                            <tr>
                                <td>${item.product_name}</td>
                                <td>${item.category}</td>
                                <td><strong>${item.stock_quantity}</strong></td>
                                <td>${status}</td>
                                <td><button class="btn-adjust" onclick="openAdjustModal(${item.product_id}, '${item.product_name}')">Adjust</button></td>
                            </tr>
                        `;
                    });
                });
        }

        function openAdjustModal(id, name) {
            document.getElementById('adjustProductId').value = id;
            document.getElementById('adjustProductName').textContent = name;
            document.getElementById('adjustModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('adjustModal').classList.remove('active');
        }

        // HANDLE ADJUSTMENT SUBMISSION
        document.getElementById('adjustForm').onsubmit = function(e) {
            e.preventDefault();
            const id = document.getElementById('adjustProductId').value;
            const type = document.getElementById('adjType').value;
            const qty = document.getElementById('adjQty').value;
            const notes = document.getElementById('adjNotes').value;

            // Simple POST to a stock update endpoint
            fetch('../api/products/update_stock.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ product_id: id, quantity: qty, operation: type, notes: notes })
            })
            .then(r => r.json())
            .then(data => {
                if(data.success) {
                    closeModal();
                    loadStockStats();
                    loadInventoryList();
                    alert('Stock updated successfully!');
                }
            });
        };

        function formatCurrency(amount) {
            return 'UGX ' + parseFloat(amount).toLocaleString('en-US');
        }

        function loadMovementsList() {
    const tbody = document.getElementById('movementsTableBody');
    tbody.innerHTML = '<tr><td colspan="5" class="loading">Loading history...</td></tr>';

    fetch('../api/products/get_movements.php')
        .then(r => r.json())
        .then(data => {
            tbody.innerHTML = '';
            if (data.success && data.data.length > 0) {
                data.data.forEach(m => {
                    const typeClass = m.movement_type === 'IN' ? 'badge-good' : 'badge-out';
                    const date = new Date(m.movement_date).toLocaleString();
                    
                    tbody.innerHTML += `
                        <tr>
                            <td>${date}</td>
                            <td><strong>${m.product_name}</strong></td>
                            <td><span class="badge ${typeClass}">${m.movement_type}</span></td>
                            <td>${m.quantity}</td>
                            <td>${m.reference || 'N/A'}</td>
                        </tr>
                    `;
                });
            } else {
                tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding:20px;">No movement history found.</td></tr>';
            }
        })
        .catch(err => {
            tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; color:red;">Error loading history.</td></tr>';
        });
}
    </script>
</body>
</html>