<?php
/**
 * View Sale - Joetech BMS v2.0
 * Standalone sale detail page: admin/view_sale.php?id=SALE_ID
 */
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireAdmin();

$sale_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$sale_id) {
    header('Location: sales.php');
    exit();
}

$database = new Database();
$db       = $database->getConnection();

// Fetch sale header
$stmt = $db->prepare("
    SELECT s.*,
           u.name  AS cashier_name,
           v.name  AS voided_by_name
    FROM   sales s
    LEFT JOIN users u ON s.cashier_id  = u.user_id
    LEFT JOIN users v ON s.voided_by   = v.user_id
    WHERE  s.sale_id = ?
    LIMIT  1
");
$stmt->execute([$sale_id]);
$sale = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sale) {
    header('Location: sales.php');
    exit();
}

// Fetch sale items
$stmt = $db->prepare("
    SELECT si.*, p.product_name, p.product_type, p.category
    FROM   sale_items si
    LEFT JOIN products p ON si.product_id = p.product_id
    WHERE  si.sale_id = ?
");
$stmt->execute([$sale_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$isVoided     = strtolower($sale['status'] ?? '') === 'voided';
$flash        = getFlashMessage();
$businessName = getSetting('business_name', BUSINESS_NAME);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sale #<?php echo $sale_id; ?> &mdash; <?php echo htmlspecialchars($businessName); ?></title>
    <link rel="icon" type="image/png" href="../favicon.php">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600&family=Fraunces:opsz,wght@9..144,400;9..144,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px 24px; }
        .detail-row  { display: flex; flex-direction: column; padding: 10px 0; border-bottom: 0.5px solid var(--gray-100); }
        .detail-row:last-child { border-bottom: none; }
        .detail-label { font-size: 11px; font-weight: 500; color: var(--gray-400); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 3px; }
        .detail-value { font-size: 14px; color: var(--gray-800); font-weight: 500; }
        .voided-banner { background: var(--color-danger-bg); border: 0.5px solid #E24B4A; border-radius: var(--r-md); padding: 12px 16px; color: var(--color-danger); font-weight: 600; font-size: 13px; margin-bottom: 20px; display: flex; align-items: center; gap: 8px; }
        .sale-detail-layout { display:grid; grid-template-columns:1fr 340px; gap:16px; align-items:start; }
        .sale-items-table-wrap { overflow-x:auto; -webkit-overflow-scrolling:touch; }
        .sale-items-table { min-width:720px; }
        @media (max-width: 900px) {
            .sale-detail-layout { grid-template-columns:1fr; }
        }
        @media print {
            .sidebar, .top-header, .no-print { display: none !important; }
            .main-content { margin-left: 0 !important; }
            .page-content { padding: 0 !important; }
        }
    </style>
</head>
<body>
<div class="admin-layout">

    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="top-header no-print">
            <div class="header-left">
                <h1>Sale #<?php echo $sale_id; ?></h1>
                <p>Sale detail &amp; items breakdown</p>
            </div>
            <div class="header-right">
                <a href="sales.php" class="btn btn-outline">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
                    Back to Sales
                </a>
                <a href="../pos/sale_receipt.php?id=<?php echo $sale_id; ?>" target="_blank" class="btn btn-outline">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    Print Receipt
                </a>
                <?php if (!$isVoided): ?>
                <button class="btn btn-danger no-print" onclick="voidSale()">Void Sale</button>
                <?php endif; ?>
            </div>
        </div>

        <div class="page-content">
            <?php if ($flash): ?>
                <div class="flash-message flash-<?php echo htmlspecialchars($flash['type']); ?>">
                    <?php echo htmlspecialchars($flash['message']); ?>
                </div>
            <?php endif; ?>

            <?php if ($isVoided): ?>
            <div class="voided-banner">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                This sale has been voided
                <?php if ($sale['voided_at']): ?>
                    &mdash; <?php echo date('d M Y, h:i A', strtotime($sale['voided_at'])); ?>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="sale-detail-layout">

                <!-- Left: Items -->
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">Items Sold</span>
                        <span style="font-size:12px;color:var(--gray-400);"><?php echo count($items); ?> item<?php echo count($items) !== 1 ? 's' : ''; ?></span>
                    </div>
                    <div class="sale-items-table-wrap">
                    <table class="sale-items-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Category</th>
                                <th style="text-align:right;">Unit Price</th>
                                <th style="text-align:center;">Qty</th>
                                <th style="text-align:right;">Total</th>
                                <th style="text-align:right;">Profit</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item):
                                $lineTotal  = $item['selling_price'] * $item['quantity_sold'];
                                $lineProfit = $item['profit_per_item'] * $item['quantity_sold'];
                            ?>
                            <tr>
                                <td>
                                    <div style="font-weight:500;"><?php echo htmlspecialchars($item['product_name']); ?></div>
                                    <div style="font-size:11px;color:var(--gray-400);">
                                        <span class="badge <?php echo $item['product_type'] === 'Service' ? 'type-service' : 'type-product'; ?>" style="font-size:10px;padding:1px 6px;"><?php echo $item['product_type']; ?></span>
                                    </div>
                                </td>
                                <td style="color:var(--gray-400);font-size:12px;"><?php echo htmlspecialchars($item['category'] ?? '—'); ?></td>
                                <td style="text-align:right;"><?php echo formatCurrency($item['selling_price']); ?></td>
                                <td style="text-align:center;font-weight:600;"><?php echo (int)$item['quantity_sold']; ?></td>
                                <td style="text-align:right;" class="amount-cell"><?php echo formatCurrency($lineTotal); ?></td>
                                <td style="text-align:right;color:var(--accent);font-weight:500;"><?php echo formatCurrency($lineProfit); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr style="border-top:0.5px solid var(--gray-200);">
                                <td colspan="4" style="text-align:right;font-weight:600;padding:12px 14px;font-size:13px;">Total</td>
                                <td style="text-align:right;font-weight:700;padding:12px 14px;" class="amount-cell"><?php echo formatCurrency($sale['total_amount']); ?></td>
                                <td style="text-align:right;font-weight:600;padding:12px 14px;color:var(--accent);"><?php echo formatCurrency($sale['total_profit'] ?? 0); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                    </div>
                </div>

                <!-- Right: Sale Info -->
                <div style="display:flex;flex-direction:column;gap:16px;">

                    <div class="card">
                        <div class="card-header">
                            <span class="card-title">Sale Information</span>
                            <span class="badge <?php echo $isVoided ? 'status-voided' : 'status-completed'; ?>">
                                <?php echo $isVoided ? 'Voided' : 'Completed'; ?>
                            </span>
                        </div>
                        <div>
                            <div class="detail-row">
                                <span class="detail-label">Sale ID</span>
                                <span class="detail-value">#<?php echo $sale_id; ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Date &amp; Time</span>
                                <span class="detail-value"><?php echo date('d M Y, h:i A', strtotime($sale['sale_date'])); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Cashier</span>
                                <span class="detail-value"><?php echo htmlspecialchars($sale['cashier_name'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Payment Method</span>
                                <span class="detail-value">
                                    <span class="badge <?php
                                        $pm = $sale['payment_method'] ?? '';
                                        echo $pm === 'Cash' ? 'payment-cash' : ($pm === 'Mobile Money' ? 'payment-mobile' : 'payment-card');
                                    ?>"><?php echo htmlspecialchars($pm); ?></span>
                                </span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Total Amount</span>
                                <span class="detail-value amount-cell" style="font-size:18px;font-family:var(--font-display);"><?php echo formatCurrency($sale['total_amount']); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Total Profit</span>
                                <span class="detail-value" style="color:var(--accent);font-weight:600;"><?php echo formatCurrency($sale['total_profit'] ?? 0); ?></span>
                            </div>
                        </div>
                    </div>

                    <?php if ($isVoided): ?>
                    <div class="card" style="border-color:#E24B4A;">
                        <div class="card-header">
                            <span class="card-title" style="color:var(--color-danger);">Void Information</span>
                        </div>
                        <div>
                            <div class="detail-row">
                                <span class="detail-label">Reason</span>
                                <span class="detail-value"><?php echo htmlspecialchars($sale['void_reason'] ?? 'No reason provided'); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Voided By</span>
                                <span class="detail-value"><?php echo htmlspecialchars($sale['voided_by_name'] ?? 'Unknown'); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Voided At</span>
                                <span class="detail-value"><?php echo $sale['voided_at'] ? date('d M Y, h:i A', strtotime($sale['voided_at'])) : 'N/A'; ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>
            </div>

        </div>
    </div>
</div>

<script>
const CURRENCY = '<?php echo CURRENCY_SYMBOL; ?>';
function fmt(n) { return CURRENCY + ' ' + Math.round(parseFloat(n)||0).toLocaleString('en-UG'); }

function voidSale() {
    const reason = prompt('Enter a reason for voiding this sale:', 'Customer cancellation');
    if (reason === null) return;

    fetch('../api/sales/void.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ sale_id: <?php echo $sale_id; ?>, reason })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) window.location.reload();
        else alert('Error: ' + data.message);
    })
    .catch(e => alert('Connection error.'));
}
</script>
</body>
</html>
