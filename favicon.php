<?php
/**
 * favicon.php — Dynamic favicon server
 * Place at root: joetech_business/favicon.php
 * Referenced as: <link rel="icon" href="favicon.php">
 *
 * Serves the uploaded business logo as the favicon.
 * Falls back to a generated letter-based favicon if no logo is set.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$logoPath = getSetting('business_logo', '');
$fullPath = $logoPath ? __DIR__ . '/' . ltrim($logoPath, '/') : '';

// ── Serve the uploaded logo directly ───────────────────────
if ($fullPath && file_exists($fullPath)) {
    $ext      = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
    $mimeMap  = [
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif'  => 'image/gif',
        'webp' => 'image/webp',
        'svg'  => 'image/svg+xml',
        'ico'  => 'image/x-icon',
    ];
    $mime = $mimeMap[$ext] ?? 'image/png';

    // Cache for 1 hour
    header('Content-Type: ' . $mime);
    header('Cache-Control: public, max-age=3600');
    header('Content-Length: ' . filesize($fullPath));
    readfile($fullPath);
    exit();
}

// ── Fallback: generate a simple letter favicon via GD ──────
// Uses the first letter of the business name on a blue background.
// If GD is not available, serve a plain 1x1 transparent PNG.
$letter       = strtoupper(substr(getSetting('business_name', BUSINESS_NAME), 0, 1)) ?: 'J';
$size         = 64;
$bgColor      = [24, 95, 165];   // --accent blue

header('Content-Type: image/png');
header('Cache-Control: public, max-age=3600');

if (!function_exists('imagecreate')) {
    // GD not available — serve minimal transparent PNG
    $png = base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
    );
    echo $png;
    exit();
}

$img = imagecreatetruecolor($size, $size);

// Rounded square via filled circle trick — just use square for favicon
$bg   = imagecolorallocate($img, $bgColor[0], $bgColor[1], $bgColor[2]);
$fg   = imagecolorallocate($img, 255, 255, 255);
imagefill($img, 0, 0, $bg);

// Draw the letter centred
$font     = 5; // built-in GD font
$charW    = imagefontwidth($font);
$charH    = imagefontheight($font);
$x        = (int)(($size - $charW) / 2);
$y        = (int)(($size - $charH) / 2);
imagestring($img, $font, $x, $y, $letter, $fg);

imagepng($img);
imagedestroy($img);
exit();