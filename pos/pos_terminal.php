<?php
/**
 * POS Terminal - Point of Sale Interface
 * For cashiers to process sales
 */

require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

// Require login (cashiers and admins can access)
requireLogin();

// Get current user info
$user_name = $_SESSION['name'];
$user_role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS Terminal - <?php echo APP_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f6fa;
            height: 100vh;
            overflow: hidden;
        }

        /* Header */
        .pos-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .header-left h1 {
            font-size: 20px;
            margin-bottom: 3px;
        }

        .header-left p {
            font-size: 12px;
            opacity: 0.9;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-badge {
            background: rgba(255,255,255,0.2);
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }

        .btn-logout {
            background: #f44336;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            font-size: 14px;
        }

        .btn-admin {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            font-size: 14px;
        }

        /* Main Container */
        .pos-container {
            display: flex;
            height: calc(100vh - 70px);
            gap: 0;
        }

        /* Left Side - Product Search & Cart */
        .pos-left {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: white;
        }

        /* Search Section */
        .search-section {
            padding: 20px;
            border-bottom: 2px solid #e0e0e0;
        }

        .search-box {
            position: relative;
        }

        .search-input {
            width: 100%;
            padding: 15px 50px 15px 20px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s;
        }

        .search-input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .search-icon {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 20px;
            color: #999;
        }

        .search-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 2px solid #e0e0e0;
            border-top: none;
            border-radius: 0 0 12px 12px;
            max-height: 300px;
            overflow-y: auto;
            z-index: 100;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .search-result-item {
            padding: 15px 20px;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            transition: all 0.2s;
        }

        .search-result-item:hover {
            background: #f8f9fa;
        }

        .search-result-item:last-child {
            border-bottom: none;
        }

        .result-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }

        .result-info {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            color: #666;
        }

        .result-price {
            font-weight: 700;
            color: #667eea;
        }

        /* Cart Section */
        .cart-section {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
        }

        .cart-empty {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .cart-empty-icon {
            font-size: 64px;
            margin-bottom: 15px;
            opacity: 0.3;
        }

        .cart-item {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 10px;
            display: flex;
            gap: 15px;
            align-items: center;
            transition: all 0.3s;
        }

        .cart-item:hover {
            background: #e3f2fd;
        }

        .cart-item-info {
            flex: 1;
        }

        .cart-item-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }

        .cart-item-price {
            color: #666;
            font-size: 14px;
        }

        .cart-item-quantity {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .qty-btn {
            width: 32px;
            height: 32px;
            border: none;
            border-radius: 8px;
            background: #667eea;
            color: white;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
        }

        .qty-btn:hover {
            background: #5568d3;
            transform: scale(1.1);
        }

        .qty-display {
            min-width: 40px;
            text-align: center;
            font-weight: 700;
            font-size: 16px;
        }

        .cart-item-total {
            font-weight: 700;
            color: #333;
            font-size: 16px;
            min-width: 100px;
            text-align: right;
        }

        .btn-remove {
            background: #ffebee;
            color: #f44336;
            border: none;
            padding: 8px 12px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 12px;
        }

        .btn-remove:hover {
            background: #f44336;
            color: white;
        }

        /* Right Side - Summary & Payment */
        .pos-right {
            width: 400px;
            background: #f8f9fa;
            display: flex;
            flex-direction: column;
        }

        /* Summary Section */
        .summary-section {
            padding: 20px;
            background: white;
            border-bottom: 2px solid #e0e0e0;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            font-size: 15px;
        }

        .summary-row.total {
            border-top: 2px solid #e0e0e0;
            margin-top: 10px;
            padding-top: 15px;
            font-size: 24px;
            font-weight: 700;
            color: #667eea;
        }

        .summary-label {
            color: #666;
        }

        .summary-value {
            font-weight: 600;
            color: #333;
        }

        /* Payment Section */
        .payment-section {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
        }

        .payment-section h3 {
            font-size: 16px;
            color: #333;
            margin-bottom: 15px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .payment-methods {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 20px;
        }

        .payment-method {
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: white;
        }

        .payment-method:hover {
            border-color: #667eea;
            background: #f8f9fa;
        }

        .payment-method.active {
            border-color: #667eea;
            background: #e3f2fd;
        }

        .payment-method-icon {
            font-size: 32px;
            margin-bottom: 8px;
        }

        .payment-method-name {
            font-weight: 600;
            font-size: 14px;
            color: #333;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }

        /* Action Buttons */
        .action-buttons {
            padding: 20px;
            background: white;
            border-top: 2px solid #e0e0e0;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .btn-action {
            padding: 15px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-complete-sale {
            background: linear-gradient(135deg, #4caf50 0%, #45a049 100%);
            color: white;
        }

        .btn-complete-sale:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(76, 175, 80, 0.4);
        }

        .btn-complete-sale:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .btn-clear-cart {
            background: #ffebee;
            color: #f44336;
        }

        .btn-clear-cart:hover {
            background: #f44336;
            color: white;
        }

        /* Receipt Modal */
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

        .receipt-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            max-width: 400px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .receipt-header {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 2px dashed #e0e0e0;
        }

        .receipt-header h2 {
            font-size: 24px;
            color: #333;
            margin-bottom: 5px;
        }

        .receipt-header p {
            font-size: 12px;
            color: #666;
        }

        .receipt-items {
            margin-bottom: 20px;
        }

        .receipt-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            font-size: 14px;
        }

        .receipt-summary {
            border-top: 2px dashed #e0e0e0;
            padding-top: 15px;
            margin-bottom: 20px;
        }

        .receipt-total {
            display: flex;
            justify-content: space-between;
            font-size: 20px;
            font-weight: 700;
            color: #667eea;
            margin-top: 10px;
        }

        .receipt-footer {
            text-align: center;
            padding-top: 20px;
            border-top: 2px dashed #e0e0e0;
            color: #666;
            font-size: 12px;
        }

        .receipt-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .btn-receipt {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-print {
            background: #667eea;
            color: white;
        }

        .btn-new-sale {
            background: #4caf50;
            color: white;
        }

        /* Loading */
        .loading-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            z-index: 3000;
            justify-content: center;
            align-items: center;
        }

        .loading-overlay.active {
            display: flex;
        }

        .loading-spinner {
            background: white;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 15px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @media print {
            body * {
                visibility: hidden;
            }
            .receipt-content, .receipt-content * {
                visibility: visible;
            }
            .receipt-content {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
            .receipt-buttons {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="pos-header">
        <div class="header-left">
            <h1>🛒 POS Terminal</h1>
            <p><?php echo APP_NAME; ?></p>
        </div>
        <div class="header-right">
            <div class="user-badge">
                👤 <?php echo $user_name; ?> (<?php echo $user_role; ?>)
            </div>
            <?php if (isAdmin()): ?>
                <a href="../admin/dashboard.php" class="btn-admin">📊 Admin</a>
            <?php endif; ?>
            <a href="../api/auth/logout.php" class="btn-logout">Logout</a>
        </div>
    </div>

    <!-- Main POS Container -->
    <div class="pos-container">
        <!-- Left Side - Products & Cart -->
        <div class="pos-left">
            <!-- Search Section -->
            <div class="search-section">
                <div class="search-box">
                    <input 
                        type="text" 
                        id="productSearch" 
                        class="search-input" 
                        placeholder="🔍 Search products by name or scan barcode..."
                        autocomplete="off"
                    >
                    <span class="search-icon">🔍</span>
                    <div id="searchResults" class="search-results" style="display: none;"></div>
                </div>
            </div>

            <!-- Cart Section -->
            <div class="cart-section" id="cartSection">
                <div class="cart-empty">
                    <div class="cart-empty-icon">🛒</div>
                    <h3>Cart is Empty</h3>
                    <p>Search and add products to start a sale</p>
                </div>
            </div>
        </div>

        <!-- Right Side - Summary & Payment -->
        <div class="pos-right">
            <!-- Summary -->
            <div class="summary-section">
                <div class="summary-row">
                    <span class="summary-label">Subtotal:</span>
                    <span class="summary-value" id="subtotal"><?php echo CURRENCY_SYMBOL; ?> 0</span>
                </div>
                <div class="summary-row">
                    <span class="summary-label">Items:</span>
                    <span class="summary-value" id="itemCount">0</span>
                </div>
                <div class="summary-row total">
                    <span>TOTAL:</span>
                    <span id="total"><?php echo CURRENCY_SYMBOL; ?> 0</span>
                </div>
            </div>

            <!-- Payment -->
            <div class="payment-section">
                <h3>💳 Payment Method</h3>
                <div class="payment-methods">
                    <div class="payment-method active" data-method="Cash" onclick="selectPaymentMethod('Cash')">
                        <div class="payment-method-icon">💵</div>
                        <div class="payment-method-name">Cash</div>
                    </div>
                    <div class="payment-method" data-method="Mobile Money" onclick="selectPaymentMethod('Mobile Money')">
                        <div class="payment-method-icon">📱</div>
                        <div class="payment-method-name">Mobile Money</div>
                    </div>
                    <div class="payment-method" data-method="Card" onclick="selectPaymentMethod('Card')">
                        <div class="payment-method-icon">💳</div>
                        <div class="payment-method-name">Card</div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Customer Name (Optional)</label>
                    <input type="text" id="customerName" placeholder="Enter customer name">
                </div>

                <div class="form-group">
                    <label>Notes (Optional)</label>
                    <input type="text" id="saleNotes" placeholder="Any special notes">
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="action-buttons">
                <button class="btn-action btn-complete-sale" id="btnCompleteSale" onclick="completeSale()" disabled>
                    ✓ Complete Sale
                </button>
                <button class="btn-action btn-clear-cart" onclick="clearCart()">
                    🗑️ Clear Cart
                </button>
            </div>
        </div>
    </div>

    <!-- Receipt Modal -->
    <div class="modal" id="receiptModal">
        <div class="receipt-content" id="receiptContent">
            <div class="receipt-header">
                <h2><?php echo BUSINESS_NAME; ?></h2>
                <p><?php echo BUSINESS_ADDRESS; ?></p>
                <p><?php echo BUSINESS_PHONE; ?></p>
                <p style="margin-top: 10px; font-weight: 600;">RECEIPT</p>
                <p id="receiptDate"></p>
                <p id="receiptNumber"></p>
            </div>

            <div class="receipt-items" id="receiptItems">
                <!-- Items will be inserted here -->
            </div>

            <div class="receipt-summary">
                <div class="receipt-item">
                    <span>Subtotal:</span>
                    <span id="receiptSubtotal"></span>
                </div>
                <div class="receipt-total">
                    <span>TOTAL:</span>
                    <span id="receiptTotal"></span>
                </div>
                <div class="receipt-item" style="margin-top: 10px;">
                    <span>Payment Method:</span>
                    <span id="receiptPayment"></span>
                </div>
                <div class="receipt-item">
                    <span>Served by:</span>
                    <span><?php echo $user_name; ?></span>
                </div>
            </div>

            <div class="receipt-footer">
                <p><?php echo RECEIPT_FOOTER; ?></p>
                <p><?php echo RECEIPT_TERMS; ?></p>
            </div>

            <div class="receipt-buttons">
    <button class="btn-receipt btn-print" onclick="printReceipt()">🖨️ Print</button>
    <!-- New Void Button -->
    <button class="btn-receipt" onclick="voidSale()" style="background: #f44336; color: white;">❌ Void Sale</button>
    <button class="btn-receipt btn-new-sale" onclick="newSale()">➕ New Sale</button>
</div>
        </div>
    </div>

    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner">
            <div class="spinner"></div>
            <p>Processing sale...</p>
        </div>
    </div>

   <script>
    let cart = [];
    let products = [];
    let selectedPaymentMethod = 'Cash';
    let searchTimeout;

    // Load products on page load
    loadProducts();

    function loadProducts() {
        console.log('Loading products...'); // Debug log
        
        fetch('../api/products/read.php')
            .then(response => {
    return response.text().then(text => {
        try {
            return JSON.parse(text);
        } catch (err) {
            console.error("SERVER CRASHED! Here is the actual error:");
            console.error(text); // This will print the PHP error in the console
            throw new Error("Invalid JSON response from server");
        }
    });
})
            .then(data => {
                console.log('Products data:', data); // Debug log
                
                if (data.success && data.data) {
                    // Filter products: active and either has stock OR is a service
                    products = data.data.filter(p => {
                        const isActive = p.is_active == 1;
                        const isService = p.product_type === 'Service';
                        const hasStock = p.stock_quantity > 0;
                        
                        return isActive && (isService || hasStock);
                    });
                    
                    console.log('Filtered products count:', products.length); // Debug log
                    console.log('Products:', products); // Debug log
                    
                    if (products.length === 0) {
                        console.warn('No products available!');
                    }
                } else {
                    console.error('Failed to load products:', data.message);
                }
            })
            .catch(error => {
                console.error('Error loading products:', error);
                alert('Error loading products. Please check console for details.');
            });
    }

    // Product Search
    document.getElementById('productSearch').addEventListener('input', function(e) {
        clearTimeout(searchTimeout);
        const searchTerm = e.target.value.trim();

        if (searchTerm.length < 2) {
            document.getElementById('searchResults').style.display = 'none';
            return;
        }

        searchTimeout = setTimeout(() => {
            searchProducts(searchTerm);
        }, 300);
    });

    function searchProducts(searchTerm) {
        console.log('Searching for:', searchTerm); // Debug log
        console.log('Available products:', products.length); // Debug log
        
        const searchLower = searchTerm.toLowerCase();
        const results = products.filter(product => {
            const nameMatch = product.product_name.toLowerCase().includes(searchLower);
            const barcodeMatch = product.barcode && product.barcode.toLowerCase().includes(searchLower);
            const categoryMatch = product.category && product.category.toLowerCase().includes(searchLower);
            
            return nameMatch || barcodeMatch || categoryMatch;
        }).slice(0, 10);

        console.log('Search results:', results); // Debug log
        displaySearchResults(results);
    }

    function displaySearchResults(results) {
        const resultsDiv = document.getElementById('searchResults');

        if (results.length === 0) {
            resultsDiv.innerHTML = `
                <div class="search-result-item">
                    <div class="result-name">No products found</div>
                    <div class="result-info">
                        <span>Try a different search term</span>
                    </div>
                </div>
            `;
            resultsDiv.style.display = 'block';
            return;
        }

        let html = '';
        results.forEach(product => {
            const stockDisplay = product.product_type === 'Service' ? 'Service' : `Stock: ${product.stock_quantity}`;
            
            html += `
                <div class="search-result-item" onclick="addToCart(${product.product_id})">
                    <div class="result-name">${product.product_name}</div>
                    <div class="result-info">
                        <span>${stockDisplay}</span>
                        <span class="result-price">${formatCurrency(product.selling_price)}</span>
                    </div>
                </div>
            `;
        });

        resultsDiv.innerHTML = html;
        resultsDiv.style.display = 'block';
    }

    // Hide search results when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.search-box')) {
            document.getElementById('searchResults').style.display = 'none';
        }
    });

    function addToCart(productId) {
        const product = products.find(p => p.product_id == productId);
        if (!product) {
            console.error('Product not found:', productId);
            return;
        }

        console.log('Adding to cart:', product); // Debug log

        // Check if already in cart
        const existingItem = cart.find(item => item.product_id == productId);

        if (existingItem) {
            // For services, allow unlimited quantity
            // For products, check stock
            if (product.product_type !== 'Service' && existingItem.quantity >= product.stock_quantity) {
                alert('Not enough stock available');
                return;
            }
            existingItem.quantity++;
        } else {
            cart.push({
                product_id: product.product_id,
                product_name: product.product_name,
                product_type: product.product_type || 'Product',
                selling_price: parseFloat(product.selling_price),
                cost_price: parseFloat(product.cost_price),
                quantity: 1,
                max_stock: product.product_type === 'Service' ? 999999 : parseInt(product.stock_quantity)
            });
        }

        updateCart();
        document.getElementById('productSearch').value = '';
        document.getElementById('searchResults').style.display = 'none';
    }

    function updateQuantity(productId, change) {
        const item = cart.find(i => i.product_id == productId);
        if (!item) return;

        item.quantity += change;

        if (item.quantity <= 0) {
            removeFromCart(productId);
        } else if (item.quantity > item.max_stock) {
            alert('Not enough stock available');
            item.quantity = item.max_stock;
        }

        updateCart();
    }

    function removeFromCart(productId) {
        cart = cart.filter(item => item.product_id != productId);
        updateCart();
    }

    function updateCart() {
        const cartSection = document.getElementById('cartSection');

        if (cart.length === 0) {
            cartSection.innerHTML = `
                <div class="cart-empty">
                    <div class="cart-empty-icon">🛒</div>
                    <h3>Cart is Empty</h3>
                    <p>Search and add products to start a sale</p>
                </div>
            `;
            document.getElementById('btnCompleteSale').disabled = true;
        } else {
        let html = '';
        cart.forEach((item, index) => {
            const itemTotal = item.selling_price * item.quantity;
            html += `
                <div class="cart-item">
                    <div class="cart-item-info">
                        <div class="cart-item-name">${item.product_name}</div>
                        <!-- PRICE IS NOW AN INPUT -->
                        <div class="cart-item-price">
                            Unit Price: <input type="number" 
                                class="edit-price-input" 
                                value="${item.selling_price}" 
                                onchange="updateItemPrice(${index}, this.value)"
                                style="width: 100px; padding: 5px; border-radius: 5px; border: 1px solid #ccc;">
                        </div>
                    </div>
                    <div class="cart-item-quantity">
                        <button class="qty-btn" onclick="updateQuantity(${item.product_id}, -1)">−</button>
                        <span class="qty-display">${item.quantity}</span>
                        <button class="qty-btn" onclick="updateQuantity(${item.product_id}, 1)">+</button>
                    </div>
                    <div class="cart-item-total">${formatCurrency(itemTotal)}</div>
                    <button class="btn-remove" onclick="removeFromCart(${item.product_id})">Remove</button>
                </div>
            `;
        });
        cartSection.innerHTML = html;
        document.getElementById('btnCompleteSale').disabled = false;
    }
    updateSummary();
}

// Add this function to handle the bargaining
function updateItemPrice(index, newPrice) {
    if(newPrice < 0) return;
    cart[index].selling_price = parseFloat(newPrice);
    updateSummary();
    // No need to call updateCart() here to avoid losing focus on the input
    document.querySelectorAll('.cart-item-total')[index].textContent = formatCurrency(cart[index].selling_price * cart[index].quantity);
    
    // Update the subtotal and total at the bottom
    const total = cart.reduce((sum, item) => sum + (item.selling_price * item.quantity), 0);
    document.getElementById('subtotal').textContent = formatCurrency(total);
    document.getElementById('total').textContent = formatCurrency(total);
}
    function updateSummary() {
        const subtotal = cart.reduce((sum, item) => sum + (item.selling_price * item.quantity), 0);
        const itemCount = cart.reduce((sum, item) => sum + item.quantity, 0);

        document.getElementById('subtotal').textContent = formatCurrency(subtotal);
        document.getElementById('itemCount').textContent = itemCount;
        document.getElementById('total').textContent = formatCurrency(subtotal);
    }

    function selectPaymentMethod(method) {
        selectedPaymentMethod = method;
        
        document.querySelectorAll('.payment-method').forEach(el => {
            el.classList.remove('active');
        });
        
        document.querySelector(`.payment-method[data-method="${method}"]`).classList.add('active');
    }

    function clearCart() {
        if (cart.length === 0) return;
        
        if (confirm('Are you sure you want to clear the cart?')) {
            cart = [];
            updateCart();
        }
    }

    function completeSale() {
        if (cart.length === 0) {
            alert('Cart is empty!');
            return;
        }

        console.log('Completing sale with cart:', cart); // Debug log

        // Show loading
        document.getElementById('loadingOverlay').classList.add('active');

        // Calculate totals
        const totalAmount = cart.reduce((sum, item) => sum + (item.selling_price * item.quantity), 0);
        const totalProfit = cart.reduce((sum, item) => sum + ((item.selling_price - item.cost_price) * item.quantity), 0);

        // Prepare sale data
        const saleData = {
            cashier_id: <?php echo $user_id; ?>,
            total_amount: totalAmount,
            total_profit: totalProfit,
            payment_method: selectedPaymentMethod,
            items: cart.map(item => ({
                product_id: item.product_id,
                quantity: item.quantity,
                selling_price: item.selling_price,
                cost_price: item.cost_price
            }))
        };

        console.log('Sale data:', saleData); // Debug log

        // Submit sale
        fetch('../api/sales/create.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(saleData)
        })
        .then(response => response.json())
        .then(data => {
            console.log('Sale response:', data); // Debug log
            document.getElementById('loadingOverlay').classList.remove('active');
            
            if (data.success) {
                showReceipt(data.data.sale_id, saleData);
            } else {
                alert('Error: ' + data.message);
            }
        })
       .catch(error => {
    document.getElementById('loadingOverlay').classList.remove('active');
    console.error('Raw Error:', error);
    // This will help us see the actual text causing the crash
    alert('System Error. Check the console (F12) -> Network -> Response to see the PHP error.');
});
    }

    function showReceipt(saleId, saleData) {
        // Update receipt content
        const now = new Date();
        document.getElementById('receiptDate').textContent = now.toLocaleString();
        document.getElementById('receiptNumber').textContent = `Receipt #${saleId}`;
        
        // Items
        let itemsHtml = '';
        cart.forEach(item => {
            const itemTotal = item.selling_price * item.quantity;
            itemsHtml += `
                <div class="receipt-item">
                    <span>${item.product_name} x${item.quantity}</span>
                    <span>${formatCurrency(itemTotal)}</span>
                </div>
            `;
        });
        document.getElementById('receiptItems').innerHTML = itemsHtml;
        
        // Summary
        document.getElementById('receiptSubtotal').textContent = formatCurrency(saleData.total_amount);
        document.getElementById('receiptTotal').textContent = formatCurrency(saleData.total_amount);
        document.getElementById('receiptPayment').textContent = selectedPaymentMethod;
        
        // Show modal
        document.getElementById('receiptModal').classList.add('active');
    }

    function printReceipt() {
        window.print();
    }

    function newSale() {
        document.getElementById('receiptModal').classList.remove('active');
        cart = [];
        updateCart();
        document.getElementById('productSearch').value = '';
        document.getElementById('customerName').value = '';
        document.getElementById('saleNotes').value = '';
        selectPaymentMethod('Cash');
        loadProducts(); // Refresh product list
    }

    function formatCurrency(amount) {
        return '<?php echo CURRENCY_SYMBOL; ?> ' + parseFloat(amount).toLocaleString('en-US', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        });
    }

    // Keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // F2 - Focus search
        if (e.key === 'F2') {
            e.preventDefault();
            document.getElementById('productSearch').focus();
        }
        
        // F9 - Complete sale
        if (e.key === 'F9' && cart.length > 0) {
            e.preventDefault();
            completeSale();
        }
        
        // ESC - Clear search or close modal
        if (e.key === 'Escape') {
            document.getElementById('searchResults').style.display = 'none';
            document.getElementById('productSearch').value = '';
        }
    });

    // Auto-focus search on load
    window.addEventListener('load', function() {
        document.getElementById('productSearch').focus();
        
        // Show initial message if no products
        setTimeout(function() {
            if (products.length === 0) {
                console.error('⚠️ NO PRODUCTS LOADED!');
                console.log('Please check:');
                console.log('1. Database has products with is_active = 1');
                console.log('2. Products have stock_quantity > 0 OR product_type = "Service"');
                console.log('3. API endpoint ../api/products/read.php is accessible');
            } else {
                console.log('✅ Products loaded successfully:', products.length);
            }
        }, 1000);
    });
    function voidSale() {
    // Get the ID from the receipt text (e.g., "Receipt #14")
    const receiptText = document.getElementById('receiptNumber').textContent;
    const saleId = receiptText.replace('Receipt #', '');

    if (confirm("Voiding this sale will delete the record and return all items to stock. Are you sure?")) {
        fetch(`../api/sales/void.php?id=${saleId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert("Sale has been cancelled and stock restored.");
                    newSale(); // Clear the screen and start over
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert("Critical system error while voiding sale.");
            });
    }
}
</script>
</body>
</html>