<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

requireAdmin();
$user_name    = $_SESSION['name'];
$user_role    = $_SESSION['role'];
$is_developer = isDeveloper();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../favicon.php">
    <title>Settings &mdash; <?php echo htmlspecialchars(getSetting('business_name', BUSINESS_NAME)); ?></title>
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
                <h1><?php echo $is_developer ? 'Developer Settings' : 'System Settings'; ?></h1>
                <p>Configure your business details and system preferences</p>
            </div>
            <div class="header-right">
                <span class="header-date"><?php echo date('l, d F Y'); ?></span>
            </div>
        </div>

        <div class="page-content">

            <!-- Theme Picker Card -->
            <div class="settings-card" style="margin-bottom:20px;">
                <h2>System Theme</h2>
                <p>Choose a colour theme for the sidebar, buttons, and accents. Applied instantly across the entire system.</p>

                <div id="themePicker" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-top:20px;">

                    <?php
                    $activeTheme = getSetting('theme', 'ocean');
                    $themeOptions = [
                        'ocean'    => ['label'=>'Ocean',    'sidebar'=>'#0D2137','accent'=>'#185FA5','swatch'=>'#4DA3FF'],
                        'forest'   => ['label'=>'Forest',   'sidebar'=>'#0B1F0F','accent'=>'#1A7A35','swatch'=>'#4DC472'],
                        'graphite' => ['label'=>'Graphite', 'sidebar'=>'#1A1A1A','accent'=>'#3D3D3D','swatch'=>'#AAAAAA'],
                        'ember'    => ['label'=>'Ember',    'sidebar'=>'#1C1008','accent'=>'#C2600A','swatch'=>'#F59042'],
                        'slate'    => ['label'=>'Slate',    'sidebar'=>'#16172B','accent'=>'#5C5FD4','swatch'=>'#8B8EF0'],
                    ];
                    foreach ($themeOptions as $key => $theme):
                        $isActive = ($activeTheme === $key);
                    ?>
                    <div class="theme-card <?php echo $isActive ? 'theme-active' : ''; ?>"
                         onclick="selectTheme('<?php echo $key; ?>')"
                         data-theme="<?php echo $key; ?>"
                         style="cursor:pointer;border:2px solid <?php echo $isActive ? $theme['accent'] : 'var(--gray-200)'; ?>;border-radius:var(--r-lg);overflow:hidden;transition:border-color 0.15s,transform 0.15s;<?php echo $isActive ? 'transform:scale(1.03);' : ''; ?>">
                        <!-- Mini sidebar preview -->
                        <div style="background:<?php echo $theme['sidebar']; ?>;padding:12px 10px;display:flex;flex-direction:column;gap:5px;">
                            <div style="width:60%;height:5px;background:rgba(255,255,255,0.7);border-radius:3px;"></div>
                            <div style="width:80%;height:4px;background:rgba(255,255,255,0.25);border-radius:3px;"></div>
                            <div style="width:70%;height:4px;background:rgba(255,255,255,0.25);border-radius:3px;margin-top:4px;"></div>
                            <div style="width:80%;height:4px;background:rgba(255,255,255,0.25);border-radius:3px;"></div>
                            <div style="width:55%;height:4px;background:rgba(255,255,255,0.25);border-radius:3px;"></div>
                        </div>
                        <!-- Theme name + accent swatch -->
                        <div style="background:#fff;padding:10px 12px;display:flex;align-items:center;justify-content:space-between;">
                            <span style="font-size:13px;font-weight:500;color:var(--gray-800);"><?php echo $theme['label']; ?></span>
                            <div style="display:flex;gap:4px;align-items:center;">
                                <div style="width:14px;height:14px;border-radius:50%;background:<?php echo $theme['sidebar']; ?>;border:0.5px solid var(--gray-200);"></div>
                                <div style="width:14px;height:14px;border-radius:50%;background:<?php echo $theme['accent']; ?>;border:0.5px solid var(--gray-200);"></div>
                                <div style="width:14px;height:14px;border-radius:50%;background:<?php echo $theme['swatch']; ?>;border:0.5px solid var(--gray-200);"></div>
                            </div>
                        </div>
                        <?php if ($isActive): ?>
                        <div style="background:<?php echo $theme['accent']; ?>;color:#fff;text-align:center;font-size:10px;font-weight:600;padding:3px;letter-spacing:0.5px;text-transform:uppercase;">Active</div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>

                </div>
                <div style="margin-top:14px;display:flex;align-items:center;gap:10px;">
                    <span id="themeStatus" style="font-size:12px;color:var(--gray-400);"></span>
                </div>
            </div>

            <!-- Logo Upload Card -->
            <div class="settings-card" style="margin-bottom:20px;">
                <h2>Business Logo</h2>
                <p>Appears on receipts, the POS terminal, and the admin sidebar. Recommended size: 300&times;100px. Max 2MB.</p>

                <div style="display:flex;align-items:center;gap:24px;margin-top:20px;flex-wrap:wrap;">
                    <div id="logoPreviewWrap" style="width:160px;height:80px;border:0.5px solid var(--gray-200);border-radius:var(--r-lg);background:var(--gray-50);display:flex;align-items:center;justify-content:center;overflow:hidden;flex-shrink:0;">
                        <?php
                        $currentLogo = getSetting('business_logo', '');
                        if ($currentLogo):
                            $logoUrl = rtrim(BASE_URL, '/') . '/' . ltrim($currentLogo, '/');
                        ?>
                            <img id="logoPreview" src="<?php echo htmlspecialchars($logoUrl); ?>" alt="Logo" style="max-width:100%;max-height:100%;object-fit:contain;">
                        <?php else: ?>
                            <div id="logoPreview" style="text-align:center;color:var(--gray-400);font-size:12px;padding:10px;">
                                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" style="display:block;margin:0 auto 6px;opacity:0.4;"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                No logo set
                            </div>
                        <?php endif; ?>
                    </div>
                    <div style="flex:1;min-width:200px;">
                        <form id="logoForm" enctype="multipart/form-data">
                            <div class="form-group" style="margin-bottom:10px;">
                                <label>Upload New Logo</label>
                                <input type="file" id="logoFile" name="logo" accept="image/jpeg,image/png,image/gif,image/webp,image/svg+xml" onchange="previewLogo(this)" style="width:100%;padding:7px 10px;border:0.5px solid var(--gray-200);border-radius:var(--r-md);font-size:13px;font-family:var(--font);background:#fff;">
                            </div>
                            <div style="display:flex;gap:8px;align-items:center;">
                                <button type="button" class="btn btn-primary" onclick="uploadLogo()" id="logoUploadBtn">Upload Logo</button>
                                <?php if ($currentLogo): ?>
                                <button type="button" class="btn btn-danger" onclick="removeLogo()" id="logoRemoveBtn">Remove</button>
                                <?php endif; ?>
                                <span id="logoStatus" style="font-size:12px;color:var(--gray-400);"></span>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Business Information Card -->
            <div class="settings-card">
                <h2>Business Information</h2>
                <p>Update business details used on receipts and across the system.</p>

                <form id="settingsForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Business Name</label>
                            <input type="text" name="business_name" id="business_name" placeholder="e.g. Joetech Solutions">
                        </div>
                        <div class="form-group">
                            <label>Business Phone</label>
                            <input type="text" name="business_phone" id="business_phone" placeholder="+256 ...">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Business Address</label>
                        <input type="text" name="business_address" id="business_address" placeholder="Physical location">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Currency Symbol</label>
                            <input type="text" name="currency_symbol" id="currency_symbol" placeholder="UGX">
                        </div>
                        <div class="form-group">
                            <label>Low Stock Alert Threshold</label>
                            <input type="number" name="low_stock_threshold" id="low_stock_threshold" placeholder="10" min="1">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Receipt Footer Message</label>
                        <textarea name="receipt_footer" id="receipt_footer" placeholder="e.g. Thank you for your business!"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Receipt Terms &amp; Conditions</label>
                        <textarea name="receipt_terms" id="receipt_terms" placeholder="e.g. All sales are final."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg" id="saveBtn">Save Settings</button>
                </form>
            </div>

            <?php if ($is_developer): ?>
            <div class="danger-zone">
                <h3>Factory Reset</h3>
                <p>Permanently delete all sales, expenses, and transaction history. Use this to prepare a fresh system for a new client deployment.</p>
                <button class="btn btn-danger" onclick="resetSystem()">Wipe All Data</button>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script>
// ── Theme picker ─────────────────────────────────────────
async function selectTheme(key) {
    const status = document.getElementById('themeStatus');
    status.textContent = 'Applying theme…';
    status.style.color = 'var(--gray-400)';

    try {
        const r = await fetch('../api/settings/update.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ theme: key })
        });
        const d = await r.json();
        if (d.success) {
            status.textContent = 'Theme applied! Reloading…';
            status.style.color = 'var(--color-success)';
            // Reload to apply new theme.php variables
            setTimeout(() => window.location.reload(), 600);
        } else {
            status.textContent = 'Error: ' + d.message;
            status.style.color = 'var(--color-danger)';
        }
    } catch(e) {
        status.textContent = 'Connection error.';
        status.style.color = 'var(--color-danger)';
    }
}

// ── Logo functions ────────────────────────────────────────
function previewLogo(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = function(e) {
        const wrap = document.getElementById('logoPreviewWrap');
        wrap.innerHTML = '<img id="logoPreview" src="' + e.target.result + '" alt="Logo" style="max-width:100%;max-height:100%;object-fit:contain;">';
    };
    reader.readAsDataURL(input.files[0]);
}

async function uploadLogo() {
    const file = document.getElementById('logoFile').files[0];
    const status = document.getElementById('logoStatus');
    const btn = document.getElementById('logoUploadBtn');
    if (!file) { status.textContent = 'Please select a file first.'; status.style.color = 'var(--color-danger)'; return; }

    const formData = new FormData();
    formData.append('logo', file);

    btn.textContent = 'Uploading…';
    btn.disabled = true;
    status.textContent = '';

    try {
        const r = await fetch('../api/settings/upload_logo.php', { method: 'POST', body: formData });
        const d = await r.json();
        if (d.success) {
            status.textContent = 'Logo uploaded successfully!';
            status.style.color = 'var(--color-success)';
            btn.textContent = 'Upload Logo';
            btn.disabled = false;
            // Show remove button if not already there
            if (!document.getElementById('logoRemoveBtn')) {
                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'btn btn-danger';
                removeBtn.id = 'logoRemoveBtn';
                removeBtn.textContent = 'Remove';
                removeBtn.onclick = removeLogo;
                btn.parentNode.insertBefore(removeBtn, status);
            }
        } else {
            status.textContent = d.message || 'Upload failed.';
            status.style.color = 'var(--color-danger)';
            btn.textContent = 'Upload Logo';
            btn.disabled = false;
        }
    } catch(e) {
        status.textContent = 'Connection error.';
        status.style.color = 'var(--color-danger)';
        btn.textContent = 'Upload Logo';
        btn.disabled = false;
    }
}

async function removeLogo() {
    if (!confirm('Remove the current logo?')) return;
    const status = document.getElementById('logoStatus');
    try {
        const r = await fetch('../api/settings/upload_logo.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ remove: true })
        });
        // We'll handle removal by just saving empty string via settings update
        const r2 = await fetch('../api/settings/update.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ business_logo: '' })
        });
        const wrap = document.getElementById('logoPreviewWrap');
        wrap.innerHTML = '<div id="logoPreview" style="text-align:center;color:var(--gray-400);font-size:12px;padding:10px;"><svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" style="display:block;margin:0 auto 6px;opacity:0.4;"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>No logo set</div>';
        const removeBtn = document.getElementById('logoRemoveBtn');
        if (removeBtn) removeBtn.remove();
        status.textContent = 'Logo removed.';
        status.style.color = 'var(--gray-400)';
    } catch(e) {
        status.textContent = 'Error removing logo.';
        status.style.color = 'var(--color-danger)';
    }
}

// ── Settings functions ────────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    fetch('../api/settings/read.php').then(r => r.json()).then(data => {
        if (data.success) {
            for (const [key, value] of Object.entries(data.data)) {
                const el = document.getElementById(key);
                if (el) el.value = value;
            }
        }
    });
});

document.getElementById('settingsForm').onsubmit = function(e) {
    e.preventDefault();
    const btn = document.getElementById('saveBtn');
    btn.textContent = 'Saving...';
    btn.disabled = true;
    const data = Object.fromEntries(new FormData(this).entries());
    fetch('../api/settings/update.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    })
    .then(r => r.json())
    .then(res => {
        btn.textContent = res.success ? 'Saved!' : 'Error';
        setTimeout(() => { btn.textContent = 'Save Settings'; btn.disabled = false; }, 2000);
    });
};

function resetSystem() {
    <?php if (!$is_developer): ?> return; <?php endif; ?>
    if (confirm('DANGER: This will permanently delete all data. Are you sure?')) {
        const check = prompt("Type CONFIRM to proceed:");
        if (check === 'CONFIRM') {
            fetch('../api/admin/reset_system.php')
            .then(r => r.json())
            .then(res => { alert(res.message); window.location.reload(); });
        }
    }
}
</script>
</body>
</html>