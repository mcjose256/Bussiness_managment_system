<?php
/**
 * Sale Receipt - Standalone Printable Page
 * Joetech Business Management System v2.0
 * Usage: sale_receipt.php?id=SALE_ID
 */

require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireLogin();

$sale_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$sale_id) {
    header('Location: pos_terminal.php');
    exit();
}

$database = new Database();
$db       = $database->getConnection();

// Fetch sale
$stmt = $db->prepare("
    SELECT s.*, u.name AS cashier_name
    FROM sales s
    LEFT JOIN users u ON s.cashier_id = u.user_id
    WHERE s.sale_id = ? LIMIT 1
");
$stmt->execute([$sale_id]);
$sale = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sale) {
    header('Location: pos_terminal.php');
    exit();
}

// Fetch sale items
$stmt = $db->prepare("
    SELECT si.*, p.product_name, p.product_type
    FROM sale_items si
    LEFT JOIN products p ON si.product_id = p.product_id
    WHERE si.sale_id = ?
");
$stmt->execute([$sale_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$businessName    = getBusinessName();
$businessAddress = getBusinessAddress();
$businessPhone   = getBusinessPhone();
$receiptFooter   = getReceiptFooter();
$businessLogo    = getSetting('business_logo', '');
$businessLogoUrl = $businessLogo ? rtrim(BASE_URL, '/') . '/' . ltrim($businessLogo, '/') : '';
$receiptTerms    = getReceiptTerms();
$currency        = getCurrencySymbol();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt #<?php echo $sale_id; ?> &mdash; <?php echo htmlspecialchars($businessName); ?></title>
    <link rel="icon" type="image/png" href="../favicon.php">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600&family=Fraunces:opsz,wght@9..144,400;9..144,600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --accent:    #185FA5;
            --gray-50:   #F8F8F6;
            --gray-100:  #EFEDE6;
            --gray-200:  #D3D1C7;
            --gray-400:  #888780;
            --gray-600:  #5F5E5A;
            --gray-800:  #2C2C2A;
            --success:   #3B6D11;
            --font:      'DM Sans', system-ui, sans-serif;
            --font-d:    'Fraunces', Georgia, serif;
        }

        body {
            font-family: var(--font);
            background: var(--gray-50);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 32px 16px;
            -webkit-font-smoothing: antialiased;
        }

        .receipt-wrap {
            width: 100%;
            max-width: 380px;
        }

        /* Screen-only toolbar */
        .toolbar {
            display: flex;
            gap: 8px;
            margin-bottom: 20px;
            justify-content: flex-end;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 8px;
            font-family: var(--font);
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            border: 0.5px solid transparent;
            text-decoration: none;
            transition: all 0.12s;
        }

        .btn-print {
            background: var(--accent);
            color: #fff;
            border-color: var(--accent);
        }

        .btn-back {
            background: #fff;
            color: var(--gray-600);
            border-color: var(--gray-200);
        }

        /* Receipt card */
        .receipt-card {
            background: #fff;
            border: 0.5px solid var(--gray-200);
            border-radius: 16px;
            padding: 28px 24px;
        }

        .receipt-header { text-align: center; padding-bottom: 18px; margin-bottom: 18px; border-bottom: 1px dashed var(--gray-200); }
        .receipt-header h1 { font-family: var(--font-d); font-size: 18px; font-weight: 600; color: var(--gray-800); letter-spacing: -0.3px; margin-bottom: 4px; }
        .receipt-header p  { font-size: 12px; color: var(--gray-400); line-height: 1.5; }
        .receipt-num { font-size: 13px; font-weight: 600; color: var(--accent); margin-top: 10px; }

        .items-section { margin-bottom: 16px; }

        .item-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 7px 0;
            border-bottom: 0.5px solid var(--gray-100);
            font-size: 13px;
        }
        .item-row:last-child { border-bottom: none; }
        .item-name  { color: var(--gray-800); font-weight: 500; flex: 1; padding-right: 12px; }
        .item-qty   { font-size: 11px; color: var(--gray-400); margin-top: 2px; }
        .item-total { font-weight: 600; color: var(--gray-800); white-space: nowrap; }

        .totals-section {
            border-top: 1px dashed var(--gray-200);
            padding-top: 14px;
            margin-top: 4px;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            color: var(--gray-600);
            padding: 4px 0;
        }

        .total-row.grand {
            font-family: var(--font-d);
            font-size: 18px;
            font-weight: 600;
            color: var(--gray-800);
            padding-top: 10px;
            margin-top: 6px;
            border-top: 0.5px solid var(--gray-200);
        }

        .meta-section {
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px dashed var(--gray-200);
        }

        .meta-row {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            color: var(--gray-400);
            padding: 3px 0;
        }

        .meta-row span:last-child { color: var(--gray-600); font-weight: 500; }

        .payment-badge {
            display: inline-block;
            padding: 2px 9px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 500;
            background: #EAF3DE;
            color: #3B6D11;
        }

        .voided-banner {
            background: #FCEBEB;
            color: #A32D2D;
            text-align: center;
            padding: 10px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 16px;
            letter-spacing: 1px;
        }

        .receipt-footer {
            text-align: center;
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px dashed var(--gray-200);
            font-size: 11px;
            color: var(--gray-400);
            line-height: 1.7;
        }

        /* Print */
        @media print {
            body { background: white; padding: 0; }
            .toolbar { display: none !important; }
            .receipt-card { border: none; border-radius: 0; padding: 0; box-shadow: none; }
            .receipt-wrap { max-width: 100%; }
        }

        @media (max-width: 640px) {
            body {
                padding: 16px 10px;
            }

            .toolbar {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }

            .receipt-card {
                padding: 22px 16px;
            }

            .item-row,
            .meta-row,
            .total-row {
                gap: 10px;
            }
        }
    </style>
</head>
<body>

<div class="receipt-wrap">

    <!-- Toolbar (screen only) -->
    <div class="toolbar no-print">
        <button type="button" class="btn btn-back" onclick="goBackFromReceipt()">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
            Back
        </button>
        <button class="btn btn-print" onclick="window.print()">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Print Receipt
        </button>
    </div>

    <!-- Receipt -->
    <div class="receipt-card">

        <?php if (($sale['status'] ?? '') === 'voided'): ?>
        <div class="voided-banner">⚠ VOIDED SALE</div>
        <?php endif; ?>

        <div class="receipt-header">
            <?php if ($businessLogoUrl): ?>
            <img src="<?php echo htmlspecialchars($businessLogoUrl); ?>" alt="<?php echo htmlspecialchars($businessName); ?>"
                 style="max-height:60px;max-width:200px;width:auto;object-fit:contain;display:block;margin:0 auto 10px;">
            <?php endif; ?>
            <h1><?php echo htmlspecialchars($businessName); ?></h1>
            <p><?php echo htmlspecialchars($businessAddress); ?></p>
            <p><?php echo htmlspecialchars($businessPhone); ?></p>
            <div class="receipt-num">Receipt #<?php echo $sale_id; ?></div>
        </div>

        <!-- Items -->
        <div class="items-section">
            <?php foreach ($items as $item): ?>
            <div class="item-row">
                <div>
                    <div class="item-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
                    <div class="item-qty">×<?php echo (int)$item['quantity_sold']; ?> @ <?php echo formatCurrency($item['selling_price']); ?></div>
                </div>
                <div class="item-total"><?php echo formatCurrency($item['selling_price'] * $item['quantity_sold']); ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Totals -->
        <div class="totals-section">
            <div class="total-row">
                <span>Subtotal</span>
                <span><?php echo formatCurrency($sale['total_amount']); ?></span>
            </div>
            <div class="total-row grand">
                <span>Total</span>
                <span><?php echo formatCurrency($sale['total_amount']); ?></span>
            </div>
        </div>

        <!-- Meta -->
        <div class="meta-section">
            <div class="meta-row">
                <span>Date</span>
                <span><?php echo date('d M Y, h:i A', strtotime($sale['sale_date'])); ?></span>
            </div>
            <?php if (!empty($sale['customer_name'])): ?>
            <div class="meta-row">
                <span>Customer</span>
                <span><?php echo htmlspecialchars($sale['customer_name']); ?></span>
            </div>
            <?php endif; ?>
            <div class="meta-row">
                <span>Payment</span>
                <span><span class="payment-badge"><?php echo htmlspecialchars($sale['payment_method']); ?></span></span>
            </div>
            <div class="meta-row">
                <span>Cashier</span>
                <span><?php echo htmlspecialchars($sale['cashier_name'] ?? 'N/A'); ?></span>
            </div>
        </div>

        <!-- Footer -->
        <div class="receipt-footer">
            <?php echo htmlspecialchars($receiptFooter); ?><br>
            <span style="font-size:10px;"><?php echo htmlspecialchars($receiptTerms); ?></span>
        </div>

    </div><!-- /.receipt-card -->
</div>

<script>
function goBackFromReceipt() {
    const referrer = document.referrer || '';
    const isSameOriginReferrer = referrer && referrer.startsWith(window.location.origin);

    if (window.history.length > 1) {
        window.history.back();
        return;
    }

    if (isSameOriginReferrer) {
        window.location.href = referrer;
        return;
    }

    window.location.href = 'pos_terminal.php';
}
</script>

</body>
</html>
