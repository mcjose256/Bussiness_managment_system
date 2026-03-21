<?php
/**
 * Products & Services Management - Joetech BMS v2.0
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireAdmin();
$user_name = $_SESSION['name'];
$user_role = $_SESSION['role'];
$flash     = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products &amp; Services &mdash; <?php echo htmlspecialchars(getSetting('business_name', BUSINESS_NAME)); ?></title>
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
                <h1>Products &amp; Services</h1>
                <p>Manage your inventory and service catalogue</p>
            </div>
            <div class="header-right">
                <span class="header-date"><?php echo date('l, d F Y'); ?></span>
                <button class="btn btn-primary" onclick="openAddModal()">+ Add New Item</button>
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
                        <div class="stat-title">Total Items</div>
                        <div class="stat-icon blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg></div>
                    </div>
                    <div class="stat-value" id="totalItems">—</div>
                    <div class="stat-label">Products &amp; services</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Products</div>
                        <div class="stat-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/></svg></div>
                    </div>
                    <div class="stat-value" id="totalProducts">—</div>
                    <div class="stat-label">Physical items</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Services</div>
                        <div class="stat-icon purple"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg></div>
                    </div>
                    <div class="stat-value" id="totalServices">—</div>
                    <div class="stat-label">Labour &amp; work</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">Low Stock</div>
                        <div class="stat-icon orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0zM12 9v4m0 4h.01"/></svg></div>
                    </div>
                    <div class="stat-value" id="lowStockItems">—</div>
                    <div class="stat-label">Need restocking</div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-bar">
                <div class="filter-group">
                    <label>Search</label>
                    <input type="text" id="searchInput" placeholder="Name or barcode…" oninput="filterProducts()">
                </div>
                <div class="filter-group">
                    <label>Type</label>
                    <select id="typeFilter" onchange="filterProducts()">
                        <option value="">All Types</option>
                        <option value="Product">Products Only</option>
                        <option value="Service">Services Only</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Category</label>
                    <select id="categoryFilter" onchange="filterProducts()">
                        <option value="">All Categories</option>
                    </select>
                </div>
            </div>

            <!-- Table -->
            <div class="table-card" id="productsTableContainer">
                <div class="loading-state"><span class="loading-dots">Loading products</span></div>
            </div>

        </div>
    </div>
</div>

<!-- Add / Edit Modal -->
<div class="modal" id="productModal">
    <div class="modal-content" style="max-width:520px;max-height:90vh;overflow-y:auto;">
        <div class="modal-header">
            <span class="modal-title" id="modalTitle">Add New Item</span>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <form id="productForm">
            <input type="hidden" id="productId">
            <div class="form-group">
                <label>Type</label>
                <select id="productType" required onchange="toggleStockField()">
                    <option value="Product">Product (Physical Item)</option>
                    <option value="Service">Service (Labour / Work)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Name</label>
                <input type="text" id="productName" placeholder="Item name" required>
            </div>
            <div class="form-group">
                <label>Category</label>
                <select id="productCategory">
                    <option value="">— Select Category —</option>
                </select>
                <small style="font-size:11px;color:var(--accent);cursor:pointer;margin-top:4px;display:inline-block;" onclick="addNewCategoryPrompt()">+ Add new category</small>
            </div>
            <div class="form-group">
                <label>Barcode / SKU</label>
                <input type="text" id="barcode" placeholder="Optional">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Cost Price (<?php echo CURRENCY_SYMBOL; ?>)</label>
                    <input type="number" id="costPrice" step="100" min="0" required>
                </div>
                <div class="form-group">
                    <label>Selling Price (<?php echo CURRENCY_SYMBOL; ?>)</label>
                    <input type="number" id="sellingPrice" step="100" min="0" required>
                </div>
            </div>
            <div class="form-group" id="stockGroup">
                <label>Initial Stock Quantity</label>
                <input type="number" id="stockQuantity" value="0" min="0">
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea id="description" placeholder="Optional description…"></textarea>
            </div>
        </form>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
            <button class="btn btn-primary" onclick="submitProduct()">Save Item</button>
        </div>
    </div>
</div>

<script>
const CURRENCY = '<?php echo CURRENCY_SYMBOL; ?>';
function fmt(n) { return CURRENCY + ' ' + Math.round(parseFloat(n)||0).toLocaleString('en-UG'); }

let allProducts = [];

document.addEventListener('DOMContentLoaded', () => {
    loadProducts();
    loadCategoryDropdown();
});

async function loadProducts() {
    try {
        const r = await fetch('../api/products/read.php');
        const d = await r.json();
        if (d.success) {
            allProducts = d.data;
            renderTable(allProducts);
            updateStats();
            updateCategoryFilter();
        }
    } catch(e) {
        document.getElementById('productsTableContainer').innerHTML = '<div class="empty-state">Error loading products.</div>';
    }
}

function renderTable(products) {
    const container = document.getElementById('productsTableContainer');
    if (!products.length) {
        container.innerHTML = '<div class="empty-state">No items found.</div>';
        return;
    }
    const rows = products.map(p => {
        const typeCls  = p.product_type === 'Service' ? 'type-service' : 'type-product';
        const stock    = parseInt(p.stock_quantity);
        const stockCls = stock <= 0 ? 'badge-out' : (stock <= 10 ? 'badge-low' : 'badge-good');
        const stockTxt = p.product_type === 'Service' ? '∞' : stock;
        return `<tr>
            <td><span class="badge ${typeCls}">${p.product_type}</span></td>
            <td><strong>${p.product_name}</strong></td>
            <td>${p.category || '—'}</td>
            <td style="font-size:12px;color:var(--gray-400)">${p.barcode || '—'}</td>
            <td>${fmt(p.cost_price)}</td>
            <td>${fmt(p.selling_price)}</td>
            <td><span class="badge ${stockCls}">${stockTxt}</span></td>
            <td>
                <button class="btn btn-outline btn-sm" onclick="editProduct(${p.product_id})">Edit</button>
                <button class="btn btn-danger btn-sm" onclick="deleteProduct(${p.product_id},'${p.product_name.replace(/'/g,"\\'")}')">Delete</button>
            </td>
        </tr>`;
    }).join('');

    container.innerHTML = `<table>
        <thead><tr>
            <th>Type</th><th>Name</th><th>Category</th><th>Barcode</th>
            <th>Cost</th><th>Selling</th><th>Stock</th><th>Actions</th>
        </tr></thead>
        <tbody>${rows}</tbody>
    </table>`;
}

async function loadCategoryDropdown() {
    try {
        const r = await fetch('../api/products/get_categories.php');
        const d = await r.json();
        if (d.success) {
            const sel = document.getElementById('productCategory');
            sel.innerHTML = '<option value="">— Select Category —</option>';
            d.data.forEach(c => sel.innerHTML += `<option value="${c}">${c}</option>`);
        }
    } catch(e) {}
}

function addNewCategoryPrompt() {
    const name = prompt('Enter new category name:');
    if (name && name.trim()) {
        const sel = document.getElementById('productCategory');
        const opt = document.createElement('option');
        opt.value = opt.textContent = name.trim();
        sel.appendChild(opt);
        sel.value = name.trim();
    }
}

function toggleStockField() {
    const isService = document.getElementById('productType').value === 'Service';
    document.getElementById('stockGroup').style.display = isService ? 'none' : '';
    if (isService) document.getElementById('stockQuantity').value = 999;
    else if (document.getElementById('stockQuantity').value == 999) document.getElementById('stockQuantity').value = 0;
}

function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Add New Item';
    document.getElementById('productForm').reset();
    document.getElementById('productId').value = '';
    toggleStockField();
    document.getElementById('productModal').classList.add('active');
}

async function editProduct(id) {
    const p = allProducts.find(i => i.product_id == id);
    if (!p) return;
    document.getElementById('modalTitle').textContent = 'Edit Item';
    document.getElementById('productId').value     = p.product_id;
    document.getElementById('productType').value   = p.product_type;
    document.getElementById('productName').value   = p.product_name;
    document.getElementById('barcode').value       = p.barcode || '';
    document.getElementById('costPrice').value     = p.cost_price;
    document.getElementById('sellingPrice').value  = p.selling_price;
    document.getElementById('stockQuantity').value = p.stock_quantity;
    document.getElementById('description').value   = p.description || '';
    await loadCategoryDropdown();
    document.getElementById('productCategory').value = p.category || '';
    toggleStockField();
    document.getElementById('productModal').classList.add('active');
}

async function submitProduct() {
    const id      = document.getElementById('productId').value;
    const payload = {
        product_id:     id,
        product_type:   document.getElementById('productType').value,
        product_name:   document.getElementById('productName').value,
        category:       document.getElementById('productCategory').value,
        barcode:        document.getElementById('barcode').value,
        cost_price:     document.getElementById('costPrice').value,
        selling_price:  document.getElementById('sellingPrice').value,
        stock_quantity: document.getElementById('stockQuantity').value,
        description:    document.getElementById('description').value,
        is_active:      1
    };
    const url = id ? '../api/products/update.php' : '../api/products/create.php';
    try {
        const r = await fetch(url, { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) });
        const d = await r.json();
        if (d.success) { closeModal(); loadProducts(); }
        else alert('Error: ' + d.message);
    } catch(e) { alert('Server error. Check connection.'); }
}

async function deleteProduct(id, name) {
    if (!confirm(`Delete "${name}"? This cannot be undone.`)) return;
    try {
        const r = await fetch(`../api/products/delete.php?id=${id}`);
        const d = await r.json();
        if (d.success) loadProducts();
        else alert(d.message);
    } catch(e) {}
}

function filterProducts() {
    const search = document.getElementById('searchInput').value.toLowerCase();
    const type   = document.getElementById('typeFilter').value;
    const cat    = document.getElementById('categoryFilter').value;
    renderTable(allProducts.filter(p =>
        (p.product_name.toLowerCase().includes(search) || (p.barcode||'').includes(search)) &&
        (!type || p.product_type === type) &&
        (!cat  || p.category === cat)
    ));
}

function updateCategoryFilter() {
    const cats   = [...new Set(allProducts.map(p => p.category).filter(Boolean))];
    const filter = document.getElementById('categoryFilter');
    filter.innerHTML = '<option value="">All Categories</option>';
    cats.forEach(c => filter.innerHTML += `<option value="${c}">${c}</option>`);
}

function updateStats() {
    document.getElementById('totalItems').textContent    = allProducts.length;
    document.getElementById('totalProducts').textContent = allProducts.filter(p => p.product_type === 'Product').length;
    document.getElementById('totalServices').textContent = allProducts.filter(p => p.product_type === 'Service').length;
    document.getElementById('lowStockItems').textContent = allProducts.filter(p => p.product_type === 'Product' && p.stock_quantity <= 10).length;
}

function closeModal() { document.getElementById('productModal').classList.remove('active'); }
document.getElementById('productModal').addEventListener('click', e => { if (e.target === document.getElementById('productModal')) closeModal(); });
</script>
</body>
</html>
