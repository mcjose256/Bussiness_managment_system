<?php
/**
 * Products & Services Management - Joetech Business
 * Clean, consolidated version with Category Dropdown and Fixed Edit/Save logic
 */

require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireAdmin();

$user_name = $_SESSION['name'];
$user_role = $_SESSION['role'];
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products & Services - <?php echo APP_NAME; ?></title>
    <style>
        /* General Styles */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f6fa; display: flex; min-height: 100vh; }
        
        /* Sidebar & Layout */
        .sidebar { width: 260px; background: linear-gradient(180deg, #667eea 0%, #764ba2 100%); color: white; position: fixed; height: 100vh; overflow-y: auto; box-shadow: 2px 0 10px rgba(0,0,0,0.1); }
        .sidebar-header { padding: 30px 20px; background: rgba(0,0,0,0.1); border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-menu { padding: 20px 0; }
        .menu-item { display: block; padding: 12px 20px; color: white; text-decoration: none; transition: all 0.3s; border-left: 3px solid transparent; }
        .menu-item:hover, .menu-item.active { background: rgba(255,255,255,0.1); border-left-color: white; font-weight: 600; }
        .main-content { flex: 1; margin-left: 260px; padding: 0; }
        .top-header { background: white; padding: 20px 40px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 100; }

        /* Page Elements */
        .page-content { padding: 40px; }
        .stats-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-box { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .stat-box h4 { font-size: 12px; color: #666; text-transform: uppercase; margin-bottom: 10px; }
        .stat-box .value { font-size: 28px; font-weight: 700; color: #333; }
        
        .filters { background: white; padding: 20px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 25px; display: flex; gap: 15px; align-items: center; flex-wrap: wrap; }
        .filter-group { flex: 1; min-width: 180px; }
        .filter-group label { display: block; font-size: 11px; color: #999; text-transform: uppercase; margin-bottom: 5px; font-weight: 700; }
        .filter-group input, .filter-group select { width: 100%; padding: 10px; border: 2px solid #e0e0e0; border-radius: 8px; }

        /* Table Styles */
        .products-card { background: white; border-radius: 15px; box-shadow: 0 2px 15px rgba(0,0,0,0.08); overflow: hidden; }
        .products-table { width: 100%; border-collapse: collapse; }
        .products-table th { padding: 15px; text-align: left; font-size: 12px; color: #666; background: #f8f9fa; border-bottom: 2px solid #e0e0e0; }
        .products-table td { padding: 15px; border-bottom: 1px solid #f0f0f0; font-size: 14px; }
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .type-service { background: #f3e5f5; color: #7b1fa2; }
        .type-product { background: #e3f2fd; color: #1976d2; }
        .stock-out { background: #ffebee; color: #c62828; }
        .stock-low { background: #fff3e0; color: #e65100; }
        .stock-good { background: #e8f5e9; color: #2e7d32; }

        .btn-action { padding: 6px 12px; border: none; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 600; text-decoration: none; margin-right: 5px; }
        .btn-edit { background: #e3f2fd; color: #1976d2; }
        .btn-delete { background: #ffebee; color: #c62828; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 12px 24px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; }

        /* Modal */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; justify-content: center; align-items: center; }
        .modal.active { display: flex; }
        .modal-content { background: white; padding: 30px; border-radius: 15px; max-width: 500px; width: 95%; max-height: 90vh; overflow-y: auto; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 14px; color: #333; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 8px; }
        .modal-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
        .btn-save { background: #4caf50; color: white; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; }
        .btn-cancel { background: #eee; color: #666; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="top-header">
            <div><h1>Inventory Management</h1><p>Manage what you sell and the services you provide</p></div>
            <div class="user-info">Logged in as: <strong><?php echo $user_name; ?></strong></div>
        </div>

        <div class="page-content">
            <!-- Stats -->
            <div class="stats-row">
                <div class="stat-box"><h4>Total Items</h4><div class="value" id="totalItems">0</div></div>
                <div class="stat-box"><h4>Products</h4><div class="value" id="totalProducts">0</div></div>
                <div class="stat-box"><h4>Services</h4><div class="value" id="totalServices">0</div></div>
                <div class="stat-box"><h4>Low Stock</h4><div class="value" id="lowStockItems">0</div></div>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2>All Products & Services</h2>
                <button class="btn-primary" onclick="openAddModal()">➕ Add New Item</button>
            </div>

            <!-- Filters -->
            <div class="filters">
                <div class="filter-group"><label>Search</label><input type="text" id="searchInput" placeholder="Name or barcode..." onkeyup="filterProducts()"></div>
                <div class="filter-group"><label>Type</label><select id="typeFilter" onchange="filterProducts()"><option value="">All</option><option value="Product">Products Only</option><option value="Service">Services Only</option></select></div>
                <div class="filter-group"><label>Category</label><select id="categoryFilter" onchange="filterProducts()"><option value="">All Categories</option></select></div>
            </div>

            <div class="products-card">
                <div id="productsTableContainer">
                    <div style="padding: 40px; text-align: center; color: #667eea;">Loading products...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add/Edit Modal -->
    <div class="modal" id="productModal">
        <div class="modal-content">
            <h3 id="modalTitle" style="margin-bottom: 20px;">Add New Item</h3>
            <form id="productForm">
                <input type="hidden" id="productId">
                
                <div class="form-group">
                    <label>Type *</label>
                    <select id="productType" required onchange="toggleStockField()">
                        <option value="Product">Product (Physical Item)</option>
                        <option value="Service">Service (Labor/Work)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Name *</label>
                    <input type="text" id="productName" required>
                </div>

                <div class="form-group">
                    <label>Category</label>
                    <select id="productCategory">
                        <option value="">-- Select Category --</option>
                    </select>
                    <small><a href="javascript:void(0)" onclick="addNewCategoryPrompt()" style="color: #667eea; text-decoration: none;">+ Add New Category</a></small>
                </div>

                <div class="form-group">
                    <label>Barcode/SKU</label>
                    <input type="text" id="barcode">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group"><label>Cost Price *</label><input type="number" id="costPrice" step="0.01" required></div>
                    <div class="form-group"><label>Selling Price *</label><input type="number" id="sellingPrice" step="0.01" required></div>
                </div>

                <div class="form-group" id="stockGroup">
                    <label>Initial Stock Quantity</label>
                    <input type="number" id="stockQuantity" value="0">
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea id="description" rows="2"></textarea>
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn-save">Save Item</button>
                </div>
            </form>
        </div>

        
    </div>
   

    <script>
        let allProducts = [];

        document.addEventListener('DOMContentLoaded', function() {
            loadProducts();
            loadCategoryDropdown();
        });

        function loadProducts() {
            fetch('../api/products/read.php')
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        allProducts = data.data;
                        displayProducts(allProducts);
                        updateStats();
                        updateCategoryFilter();
                    }
                });
        }

        function displayProducts(products) {
            const container = document.getElementById('productsTableContainer');
            if (products.length === 0) {
                container.innerHTML = '<div style="padding:40px; text-align:center;">No items found.</div>';
                return;
            }

            let html = `<table class="products-table"><thead><tr>
                <th>Type</th><th>Name</th><th>Category</th><th>Barcode</th><th>Cost</th><th>Selling</th><th>Stock</th><th>Actions</th>
            </tr></thead><tbody>`;

            products.forEach(p => {
                const typeBadge = p.product_type === 'Service' ? 'type-service' : 'type-product';
                const stock = parseInt(p.stock_quantity);
                const stockClass = stock <= 0 ? 'stock-out' : (stock <= 10 ? 'stock-low' : 'stock-good');
                
                html += `<tr>
                    <td><span class="badge ${typeBadge}">${p.product_type}</span></td>
                    <td style="font-weight:600;">${p.product_name}</td>
                    <td>${p.category || '-'}</td>
                    <td>${p.barcode || '-'}</td>
                    <td>UGX ${parseFloat(p.cost_price).toLocaleString()}</td>
                    <td>UGX ${parseFloat(p.selling_price).toLocaleString()}</td>
                    <td><span class="badge ${stockClass}">${p.product_type === 'Service' ? '∞' : stock}</span></td>
                    <td>
                        <button class="btn-action btn-edit" onclick="editProduct(${p.product_id})">Edit</button>
                        <button class="btn-action btn-delete" onclick="deleteProduct(${p.product_id}, '${p.product_name}')">Delete</button>
                    </td>
                </tr>`;
            });
            html += '</tbody></table>';
            container.innerHTML = html;
        }

        async function loadCategoryDropdown() {
            return fetch('../api/products/get_categories.php')
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        const select = document.getElementById('productCategory');
                        select.innerHTML = '<option value="">-- Select Category --</option>';
                        data.data.forEach(cat => {
                            select.innerHTML += `<option value="${cat}">${cat}</option>`;
                        });
                    }
                });
        }

        function addNewCategoryPrompt() {
            const name = prompt("Enter new category name:");
            if (name && name.trim() !== "") {
                const select = document.getElementById('productCategory');
                const option = document.createElement('option');
                option.value = option.textContent = name.trim();
                select.appendChild(option);
                select.value = name.trim();
            }
        }

        function toggleStockField() {
            const type = document.getElementById('productType').value;
            const group = document.getElementById('stockGroup');
            const qtyInput = document.getElementById('stockQuantity');
            if (type === 'Service') {
                group.style.display = 'none';
                qtyInput.value = 999; // Placeholder for services
            } else {
                group.style.display = 'block';
                if(qtyInput.value == 999) qtyInput.value = 0;
            }
        }

        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Add New Item';
            document.getElementById('productForm').reset();
            document.getElementById('productId').value = '';
            toggleStockField();
            document.getElementById('productModal').classList.add('active');
        }

        async function editProduct(id) {
            const p = allProducts.find(item => item.product_id == id);
            if (!p) return;

            document.getElementById('modalTitle').textContent = 'Edit Item';
            document.getElementById('productId').value = p.product_id;
            document.getElementById('productType').value = p.product_type;
            document.getElementById('productName').value = p.product_name;
            
            await loadCategoryDropdown();
            document.getElementById('productCategory').value = p.category || '';
            
            document.getElementById('barcode').value = p.barcode || '';
            document.getElementById('costPrice').value = p.cost_price;
            document.getElementById('sellingPrice').value = p.selling_price;
            document.getElementById('stockQuantity').value = p.stock_quantity;
            document.getElementById('description').value = p.description || '';
            
            toggleStockField();
            document.getElementById('productModal').classList.add('active');
        }

        document.getElementById('productForm').onsubmit = function(e) {
            e.preventDefault();
            const id = document.getElementById('productId').value;
            const isEdit = id !== '';
            
            const payload = {
                product_id: id,
                product_type: document.getElementById('productType').value,
                product_name: document.getElementById('productName').value,
                category: document.getElementById('productCategory').value,
                barcode: document.getElementById('barcode').value,
                cost_price: document.getElementById('costPrice').value,
                selling_price: document.getElementById('sellingPrice').value,
                stock_quantity: document.getElementById('stockQuantity').value,
                description: document.getElementById('description').value,
                is_active: 1
            };

            const url = isEdit ? '../api/products/update.php' : '../api/products/create.php';
            
            fetch(url, {
                method: 'POST', // Using POST for compatibility
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(payload)
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    closeModal();
                    loadProducts();
                    alert(data.message);
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(err => alert("Server Error. Check database connection."));
        };

        function deleteProduct(id, name) {
            if (!confirm(`Delete "${name}"? This cannot be undone.`)) return;
            fetch(`../api/products/delete.php?id=${id}`)
                .then(r => r.json())
                .then(data => {
                    if (data.success) { loadProducts(); alert(data.message); }
                    else alert(data.message);
                });
        }

        function filterProducts() {
            const search = document.getElementById('searchInput').value.toLowerCase();
            const type = document.getElementById('typeFilter').value;
            const cat = document.getElementById('categoryFilter').value;

            const filtered = allProducts.filter(p => {
                return (p.product_name.toLowerCase().includes(search) || (p.barcode && p.barcode.includes(search))) &&
                       (!type || p.product_type === type) &&
                       (!cat || p.category === cat);
            });
            displayProducts(filtered);
        }

        function updateCategoryFilter() {
            const cats = [...new Set(allProducts.map(p => p.category).filter(c => c))];
            const filter = document.getElementById('categoryFilter');
            filter.innerHTML = '<option value="">All Categories</option>';
            cats.forEach(c => { filter.innerHTML += `<option value="${c}">${c}</option>`; });
        }

        function updateStats() {
            document.getElementById('totalItems').textContent = allProducts.length;
            document.getElementById('totalProducts').textContent = allProducts.filter(p => p.product_type === 'Product').length;
            document.getElementById('totalServices').textContent = allProducts.filter(p => p.product_type === 'Service').length;
            document.getElementById('lowStockItems').textContent = allProducts.filter(p => p.product_type === 'Product' && p.stock_quantity <= 10).length;
        }

        function closeModal() { document.getElementById('productModal').classList.remove('active'); }
    </script>
</body>
</html>