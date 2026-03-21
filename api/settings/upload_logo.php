<?php
/**
 * api/settings/upload_logo.php
 * Handles business logo upload — separate from update.php because
 * file uploads use multipart/form-data, not JSON.
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/session.php';

requireAdmin();

try {
    if (!isset($_FILES['logo']) || $_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE   => 'File exceeds server upload limit.',
            UPLOAD_ERR_FORM_SIZE  => 'File exceeds form size limit.',
            UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
        ];
        $code = $_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE;
        jsonResponse(false, null, $uploadErrors[$code] ?? 'Upload error.', 400);
    }

    $file     = $_FILES['logo'];
    $allowed  = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml'];
    $mimeType = mime_content_type($file['tmp_name']);

    if (!in_array($mimeType, $allowed)) {
        jsonResponse(false, null, 'Invalid file type. Only JPG, PNG, GIF, WebP, or SVG allowed.', 400);
    }

    if ($file['size'] > 2 * 1024 * 1024) {
        jsonResponse(false, null, 'File too large. Maximum size is 2MB.', 400);
    }

    // Save to uploads/branding/
    $brandingDir = ROOT_PATH . '/uploads/branding/';
    if (!is_dir($brandingDir)) {
        mkdir($brandingDir, 0755, true);
    }

    // Delete old logo if it exists
    $database = new Database();
    $db       = $database->getConnection();
    $stmt     = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = 'business_logo' LIMIT 1");
    $stmt->execute();
    $oldLogo  = $stmt->fetchColumn();
    if ($oldLogo) {
        $oldPath = ROOT_PATH . '/' . ltrim($oldLogo, '/');
        if (file_exists($oldPath)) {
            unlink($oldPath);
        }
    }

    // Generate unique filename preserving extension
    $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = 'logo_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destPath = $brandingDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        jsonResponse(false, null, 'Failed to save file. Check folder permissions.', 500);
    }

    // Store relative path in settings
    $logoPath = 'uploads/branding/' . $filename;

    $stmt = $db->prepare("
        INSERT INTO settings (setting_key, setting_value)
        VALUES ('business_logo', :val)
        ON DUPLICATE KEY UPDATE setting_value = :val_update
    ");
    $stmt->execute([':val' => $logoPath, ':val_update' => $logoPath]);

    logActivity("Business logo updated", 'info');
    jsonResponse(true, ['logo_path' => $logoPath], 'Logo uploaded successfully');

} catch (Exception $e) {
    jsonResponse(false, null, 'Error: ' . $e->getMessage(), 500);
}