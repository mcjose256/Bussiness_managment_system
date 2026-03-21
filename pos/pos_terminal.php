<?php
/**
 * POS Terminal - Joetech Business Management System v2.0
 * For cashiers and admins to process sales
 */

require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireLogin();

$user_name = $_SESSION['name'];
$user_role = $_SESSION['role'];
$user_id   = $_SESSION['user_id'];

$businessName    = getBusinessName();
$businessLogo    = getSetting('business_logo', '');
$businessLogoUrl = $businessLogo ? rtrim(BASE_URL, '/') . '/' . ltrim($businessLogo, '/') : '';
$businessAddress = getBusinessAddress();
$businessPhone   = getBusinessPhone();
$receiptFooter   = getReceiptFooter();
$receiptTerms    = getReceiptTerms();
$currency        = getCurrencySymbol();

// Initials for user badge
$initials = strtoupper(implode('', array_map(fn($w) => $w[0], explode(' ', trim($user_name)))));
$initials = substr($initials, 0, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS Terminal &mdash; <?php echo htmlspecialchars($businessName); ?></title>
    <link rel="icon" type="image/png" href="../favicon.php">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600&family=Fraunces:opsz,wght@9..144,400;9..144,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/pos.css">
</head>
<body>

<!-- ── POS Header ─────────────────────────────────────────── -->
<div class="pos-header">
    <div class="pos-header-brand">
        <?php if ($businessLogoUrl): ?>
        <img src="<?php echo htmlspecialchars($businessLogoUrl); ?>" alt="<?php echo htmlspecialchars($businessName); ?>"
             style="max-height:36px;max-width:120px;width:auto;object-fit:contain;">
        <?php else: ?>
        <div class="brand-dot"></div>
        <?php endif; ?>
        <div>
            <div class="pos-header-name"><?php echo htmlspecialchars($businessName); ?></div>
            <div class="pos-header-sub">Point of Sale Terminal</div>
        </div>
    </div>
    <div class="pos-header-right">
        <span class="pos-kbd">F2 Search</span>
        <span class="pos-kbd">F9 Pay</span>
        <div class="pos-user-badge">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
            <strong><?php echo htmlspecialchars($user_name); ?></strong>
            <span style="color:var(--gray-400)"><?php echo htmlspecialchars($user_role); ?></span>
        </div>
        <?php if (isAdmin()): ?>
        <a href="../admin/dashboard.php" style="display:inline-flex;align-items:center;gap:6px;padding:7px 13px;background:var(--gray-50);border:0.5px solid var(--gray-200);border-radius:8px;font-size:12px;font-weight:500;color:var(--gray-600);text-decoration:none;">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
            Admin
        </a>
        <?php endif; ?>
        <a href="../api/auth/logout.php" style="display:inline-flex;align-items:center;gap:6px;padding:7px 13px;background:var(--danger-bg);border:0.5px solid #E24B4A;border-radius:8px;font-size:12px;font-weight:500;color:var(--danger);text-decoration:none;">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
            Logout
        </a>
    </div>
</div>

<!-- ── POS Body ───────────────────────────────────────────── -->
<div class="pos-container">

    <!-- Left: Search + Cart -->
    <div class="pos-left">

        <!-- Search -->
        <div class="search-section">
            <div style="position:relative;">
                <input
                    type="text"
                    id="productSearch"
                    class="search-input"
                    placeholder="Search products by name or scan barcode…"
                    autocomplete="off"
                >
                <span class="search-icon">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                </span>
                <div id="searchResults" class="search-results" style="display:none;"></div>
            </div>
        </div>

        <!-- Cart -->
        <div class="cart-section" id="cartSection">
            <div class="cart-empty">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                <p>Cart is empty — search for a product above</p>
                <p style="font-size:11px;opacity:0.6;margin-top:4px;">Press F2 to focus the search bar</p>
            </div>
        </div>

    </div><!-- /.pos-left -->

    <!-- Right: Customer + Summary + Payment + Actions -->
    <div class="pos-right">

        <!-- Customer -->
        <div class="customer-section">
            <h4>Customer (optional)</h4>
            <input type="text" class="customer-input" id="customerName" placeholder="Customer name…">
        </div>

        <!-- Summary -->
        <div class="summary-section">
            <div class="summary-row">
                <span>Items</span>
                <span id="itemCount" style="font-weight:500">0</span>
            </div>
            <div class="summary-row">
                <span>Subtotal</span>
                <span id="subtotal" style="font-weight:500"><?php echo $currency; ?> 0</span>
            </div>
            <div class="summary-row total">
                <span>Total</span>
                <span id="total"><?php echo $currency; ?> 0</span>
            </div>
        </div>

        <!-- Payment method -->
        <div class="payment-section">
            <h4>Payment Method</h4>
            <div class="payment-methods">
                <button class="payment-method active" data-method="Cash" onclick="selectPaymentMethod('Cash')">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><rect x="2" y="6" width="20" height="12" rx="2"/><path d="M12 12a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm-6 0H2m16 0h4"/></svg>
                    <div style="margin-top:4px;">Cash</div>
                </button>
                <button class="payment-method" data-method="Mobile Money" onclick="selectPaymentMethod('Mobile Money')">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><rect x="5" y="2" width="14" height="20" rx="2"/><path d="M12 18h.01"/></svg>
                    <div style="margin-top:4px;">Mobile Money</div>
                </button>
                <button class="payment-method" data-method="Card" onclick="selectPaymentMethod('Card')">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><rect x="1" y="4" width="22" height="16" rx="2"/><path d="M1 10h22"/></svg>
                    <div style="margin-top:4px;">Card</div>
                </button>
            </div>
        </div>

        <!-- Notes + backdate -->
        <div class="notes-section">
            <?php if (isAdmin()): ?>
            <div style="margin-bottom:8px;">
                <label style="font-size:11px;font-weight:500;color:var(--gray-400);text-transform:uppercase;letter-spacing:0.5px;display:block;margin-bottom:4px;">Sale Date (Backdate)</label>
                <input type="datetime-local" id="backdate" value="<?php echo date('Y-m-d\TH:i'); ?>" style="width:100%;padding:7px 10px;border:0.5px solid var(--gray-200);border-radius:7px;font-size:12px;font-family:var(--font);color:var(--gray-800);background:var(--gray-50);outline:none;">
                <small style="font-size:10px;color:var(--danger);margin-top:2px;display:block;">Leave as is for real-time sales.</small>
            </div>
            <?php endif; ?>
            <label style="font-size:11px;font-weight:500;color:var(--gray-400);text-transform:uppercase;letter-spacing:0.5px;display:block;margin-bottom:4px;">Notes (optional)</label>
            <textarea id="saleNotes" placeholder="Any special notes…"></textarea>
        </div>

        <!-- Action buttons -->
        <div class="action-section">
            <button class="btn-complete" id="btnCompleteSale" onclick="completeSale()" disabled>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
                Complete Sale &nbsp;<span style="opacity:0.7;font-size:12px;">(F9)</span>
            </button>
            <button class="btn-clear-cart" onclick="clearCart()">Clear Cart</button>
        </div>

    </div><!-- /.pos-right -->

</div><!-- /.pos-container -->

<!-- ── Receipt Modal ─────────────────────────────────────── -->
<div class="modal" id="receiptModal">
    <div class="receipt-modal" id="receiptContent">

        <div class="receipt-header">
            <h2><?php echo htmlspecialchars($businessName); ?></h2>
            <p><?php echo htmlspecialchars($businessAddress); ?></p>
            <p><?php echo htmlspecialchars($businessPhone); ?></p>
            <div class="receipt-number" id="receiptNumber">Receipt #—</div>
            <p style="font-size:12px;color:var(--gray-400);margin-top:4px;" id="receiptDate"></p>
        </div>

        <div class="receipt-items" id="receiptItems"></div>

        <div class="receipt-totals">
            <div class="receipt-row">
                <span>Subtotal</span>
                <span id="receiptSubtotal"></span>
            </div>
            <div class="receipt-row" id="receiptCustomerRow" style="display:none;">
                <span>Customer</span>
                <span id="receiptCustomer"></span>
            </div>
            <div class="receipt-row">
                <span>Payment method</span>
                <span id="receiptPayment"></span>
            </div>
            <div class="receipt-row">
                <span>Served by</span>
                <span><?php echo htmlspecialchars($user_name); ?></span>
            </div>
            <div class="receipt-row total">
                <span>Total</span>
                <span id="receiptTotal"></span>
            </div>
        </div>

        <p style="text-align:center;font-size:11px;color:var(--gray-400);margin-bottom:16px;">
            <?php echo htmlspecialchars($receiptFooter); ?><br>
            <span style="font-size:10px;"><?php echo htmlspecialchars($receiptTerms); ?></span>
        </p>

        <div class="receipt-actions">
            <button class="btn-complete" onclick="printReceipt()" style="font-size:13px;padding:10px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                Print Receipt
            </button>
            <?php if (isAdmin()): ?>
            <button onclick="voidSale()" style="width:100%;padding:9px;background:var(--danger-bg);color:var(--danger);border:0.5px solid #E24B4A;border-radius:8px;font-size:13px;font-weight:500;font-family:var(--font);cursor:pointer;">
                Void Sale
            </button>
            <?php endif; ?>
            <button onclick="newSale()" style="width:100%;padding:9px;background:var(--success-bg);color:var(--success);border:0.5px solid #639922;border-radius:8px;font-size:13px;font-weight:500;font-family:var(--font);cursor:pointer;">
                New Sale
            </button>
        </div>

    </div>
</div>

<!-- ── Loading Overlay ────────────────────────────────────── -->
<div class="loading-overlay" id="loadingOverlay">
    <div class="loading-spinner"></div>
    <p>Processing sale…</p>
</div>

<script>
// ── State ──────────────────────────────────────────────────
let cart                  = [];
let products              = [];
let selectedPaymentMethod = 'Cash';
let searchTimeout;

const CURRENCY = '<?php echo $currency; ?>';
const CASHIER_ID = <?php echo (int)$user_id; ?>;

function fmt(amount) {
    return CURRENCY + ' ' + Math.round(parseFloat(amount) || 0).toLocaleString('en-UG');
}

// ── Load Products ──────────────────────────────────────────
function loadProducts() {
    fetch('../api/products/read.php')
        .then(r => r.text().then(text => {
            try { return JSON.parse(text); }
            catch(e) { console.error('PHP error:', text); throw new Error('Invalid JSON'); }
        }))
        .then(data => {
            if (data.success && data.data) {
                products = data.data.filter(p =>
                    p.is_active == 1 && (p.product_type === 'Service' || p.stock_quantity > 0)
                );
            }
        })
        .catch(e => { console.error(e); alert('Error loading products. Check console.'); });
}

// ── Search ─────────────────────────────────────────────────
document.getElementById('productSearch').addEventListener('input', function(e) {
    clearTimeout(searchTimeout);
    const term = e.target.value.trim();
    if (term.length < 2) { document.getElementById('searchResults').style.display = 'none'; return; }
    searchTimeout = setTimeout(() => searchProducts(term), 300);
});

function searchProducts(term) {
    const lo      = term.toLowerCase();
    const results = products.filter(p =>
        p.product_name.toLowerCase().includes(lo) ||
        (p.barcode && p.barcode.toLowerCase().includes(lo)) ||
        (p.category && p.category.toLowerCase().includes(lo))
    ).slice(0, 10);
    displaySearchResults(results);
}

function displaySearchResults(results) {
    const div = document.getElementById('searchResults');
    if (!results.length) {
        div.innerHTML = `<div class="search-result-item"><div class="result-name">No products found</div><div class="result-info"><span>Try a different search term</span></div></div>`;
        div.style.display = 'block';
        return;
    }
    div.innerHTML = results.map(p => {
        const stockTxt = p.product_type === 'Service' ? 'Service' : `Stock: ${p.stock_quantity}`;
        return `<div class="search-result-item" onclick="addToCart(${p.product_id})">
            <div class="result-name">${p.product_name}</div>
            <div class="result-info"><span>${stockTxt}</span><span class="result-price">${fmt(p.selling_price)}</span></div>
        </div>`;
    }).join('');
    div.style.display = 'block';
}

document.addEventListener('click', function(e) {
    if (!e.target.closest('.search-section')) {
        document.getElementById('searchResults').style.display = 'none';
    }
});

// ── Cart Logic ─────────────────────────────────────────────
function addToCart(productId) {
    const product = products.find(p => p.product_id == productId);
    if (!product) return;

    const existing = cart.find(i => i.product_id == productId);
    if (existing) {
        if (product.product_type !== 'Service' && existing.quantity >= product.stock_quantity) {
            alert('Not enough stock available'); return;
        }
        existing.quantity++;
    } else {
        cart.push({
            product_id:   product.product_id,
            product_name: product.product_name,
            product_type: product.product_type || 'Product',
            selling_price: parseFloat(product.selling_price),
            cost_price:    parseFloat(product.cost_price),
            quantity:      1,
            max_stock:     product.product_type === 'Service' ? 999999 : parseInt(product.stock_quantity)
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
    if (item.quantity <= 0) removeFromCart(productId);
    else if (item.quantity > item.max_stock) { alert('Not enough stock'); item.quantity = item.max_stock; }
    updateCart();
}

function removeFromCart(productId) {
    cart = cart.filter(i => i.product_id != productId);
    updateCart();
}

function updateItemPrice(index, newPrice) {
    if (newPrice < 0) return;
    cart[index].selling_price = parseFloat(newPrice);
    updateSummary();
    const totals = document.querySelectorAll('.cart-item-total');
    if (totals[index]) totals[index].textContent = fmt(cart[index].selling_price * cart[index].quantity);
}

function updateCart() {
    const section = document.getElementById('cartSection');
    const btn     = document.getElementById('btnCompleteSale');

    if (!cart.length) {
        section.innerHTML = `<div class="cart-empty">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
            <p>Cart is empty — search for a product above</p>
        </div>`;
        btn.disabled = true;
    } else {
        section.innerHTML = cart.map((item, i) => {
            const total = item.selling_price * item.quantity;
            return `<div class="cart-item">
                <div class="cart-item-info">
                    <div class="cart-item-name">${item.product_name}</div>
                    <div class="cart-item-price" style="display:flex;align-items:center;gap:6px;font-size:12px;color:var(--gray-400);">
                        Unit:
                        <input type="number" value="${item.selling_price}" min="0" step="100"
                            onchange="updateItemPrice(${i}, this.value)"
                            style="width:90px;padding:3px 7px;border:0.5px solid var(--gray-200);border-radius:5px;font-size:12px;font-family:var(--font);">
                    </div>
                </div>
                <div class="cart-item-quantity">
                    <button class="qty-btn" onclick="updateQuantity(${item.product_id}, -1)">−</button>
                    <span class="qty-display">${item.quantity}</span>
                    <button class="qty-btn" onclick="updateQuantity(${item.product_id}, 1)">+</button>
                </div>
                <div class="cart-item-total">${fmt(total)}</div>
                <button class="btn-remove" onclick="removeFromCart(${item.product_id})">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6m5 0V4a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2"/></svg>
                </button>
            </div>`;
        }).join('');
        btn.disabled = false;
    }
    updateSummary();
}

function updateSummary() {
    const subtotal  = cart.reduce((s, i) => s + i.selling_price * i.quantity, 0);
    const itemCount = cart.reduce((s, i) => s + i.quantity, 0);
    document.getElementById('subtotal').textContent  = fmt(subtotal);
    document.getElementById('itemCount').textContent = itemCount;
    document.getElementById('total').textContent     = fmt(subtotal);
}

// ── Payment ────────────────────────────────────────────────
function selectPaymentMethod(method) {
    selectedPaymentMethod = method;
    document.querySelectorAll('.payment-method').forEach(el => el.classList.remove('active'));
    document.querySelector(`.payment-method[data-method="${method}"]`).classList.add('active');
}

function clearCart() {
    if (!cart.length) return;
    if (confirm('Clear the cart?')) { cart = []; updateCart(); }
}

// ── Complete Sale ──────────────────────────────────────────
function completeSale() {
    if (!cart.length) { alert('Cart is empty!'); return; }

    document.getElementById('loadingOverlay').classList.add('active');

    const totalAmount = cart.reduce((s, i) => s + i.selling_price * i.quantity, 0);
    const backdateEl  = document.getElementById('backdate');

    const saleData = {
        cashier_id:     CASHIER_ID,
        total_amount:   totalAmount,
        payment_method: selectedPaymentMethod,
        customer_name:  document.getElementById('customerName').value.trim(),
        sale_date:      backdateEl ? backdateEl.value : null,
        items:          cart.map(i => ({
            product_id:    i.product_id,
            quantity:      i.quantity,
            selling_price: i.selling_price
        }))
    };

    fetch('../api/sales/create.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify(saleData)
    })
    .then(r => r.json())
    .then(data => {
        document.getElementById('loadingOverlay').classList.remove('active');
        if (data.success) showReceipt(data.data.sale_id, saleData);
        else alert('Error: ' + data.message);
    })
    .catch(e => {
        document.getElementById('loadingOverlay').classList.remove('active');
        console.error(e);
        alert('System Error. Check console (F12) → Network → Response.');
    });
}

// ── Receipt ────────────────────────────────────────────────
function showReceipt(saleId, saleData) {
    const customerName = (saleData.customer_name || '').trim();

    document.getElementById('receiptDate').textContent   = new Date().toLocaleString('en-UG');
    document.getElementById('receiptNumber').textContent = `Receipt #${saleId}`;

    document.getElementById('receiptItems').innerHTML = cart.map(item => `
        <div class="receipt-item">
            <span>${item.product_name} ×${item.quantity}</span>
            <span>${fmt(item.selling_price * item.quantity)}</span>
        </div>`).join('');

    document.getElementById('receiptSubtotal').textContent = fmt(saleData.total_amount);
    document.getElementById('receiptTotal').textContent    = fmt(saleData.total_amount);
    document.getElementById('receiptPayment').textContent  = selectedPaymentMethod;
    document.getElementById('receiptCustomer').textContent = customerName;
    document.getElementById('receiptCustomerRow').style.display = customerName ? 'flex' : 'none';

    document.getElementById('receiptModal').classList.add('active');
}

function printReceipt() {
    const saleId = document.getElementById('receiptNumber').textContent.replace('Receipt #', '').trim();
    if (!saleId) return;

    if (window.innerWidth <= 900) {
        window.location.href = `sale_receipt.php?id=${encodeURIComponent(saleId)}`;
        return;
    }

    window.print();
}

function newSale() {
    document.getElementById('receiptModal').classList.remove('active');
    cart = [];
    updateCart();
    document.getElementById('productSearch').value = '';
    document.getElementById('customerName').value  = '';
    document.getElementById('saleNotes').value     = '';
    selectPaymentMethod('Cash');
    loadProducts();
}

// ── Void Sale ──────────────────────────────────────────────
function voidSale() {
    const saleId = document.getElementById('receiptNumber').textContent.replace('Receipt #', '');
    if (!confirm('Voiding this sale will restore all physical items to stock. Are you sure?')) return;
    const reason = prompt('Reason for voiding:', 'Customer cancellation');
    if (reason === null) return;

    fetch('../api/sales/void.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ sale_id: parseInt(saleId, 10), reason })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) { alert('Sale voided and stock restored.'); newSale(); }
        else alert('Error: ' + data.message);
    })
    .catch(e => { console.error(e); alert('Critical error voiding sale.'); });
}

// ── Keyboard Shortcuts ─────────────────────────────────────
document.addEventListener('keydown', function(e) {
    if (e.key === 'F2') { e.preventDefault(); document.getElementById('productSearch').focus(); }
    if (e.key === 'F9' && cart.length) { e.preventDefault(); completeSale(); }
    if (e.key === 'Escape') {
        document.getElementById('searchResults').style.display = 'none';
        document.getElementById('productSearch').value = '';
    }
});

// ── Init ───────────────────────────────────────────────────
window.addEventListener('load', function() {
    document.getElementById('productSearch').focus();
    loadProducts();
    setTimeout(() => {
        if (!products.length) console.warn('No products loaded. Check API and database.');
    }, 1500);
});
</script>

</body>
</html>
