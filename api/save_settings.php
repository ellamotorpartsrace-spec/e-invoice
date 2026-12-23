<?php
// api/save_settings.php
// Updates store profile, BIR tax details, and admin credentials

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if (!isEinvLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Authentication required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    $db = new Database();
    $conn = $db->getConnection();

    $action = $_POST['action'] ?? 'settings';

    if ($action === 'password') {
        $oldPass = trim($_POST['old_password'] ?? '');
        $newPass = trim($_POST['new_password'] ?? '');

        if (empty($oldPass) || empty($newPass)) {
            echo json_encode(['success' => false, 'error' => 'Please enter both current and new password']);
            exit;
        }

        $userId = $_SESSION['einv_user_id'];
        $stmt = $conn->prepare("SELECT password_hash FROM einv_users WHERE id = ?");
        $stmt->execute([$userId]);
        $hash = $stmt->fetchColumn();

        if (!password_verify($oldPass, $hash)) {
            echo json_encode(['success' => false, 'error' => 'Current password is incorrect']);
            exit;
        }

        $newHash = password_hash($newPass, PASSWORD_DEFAULT);
        $upStmt = $conn->prepare("UPDATE einv_users SET password_hash = ? WHERE id = ?");
        $upStmt->execute([$newHash, $userId]);

        echo json_encode(['success' => true, 'message' => 'Password changed successfully']);
        exit;
    }

    $allowedKeys = [
        'store_name', 'store_tin', 'store_address', 'store_contact', 'store_email', 'store_tagline',
        'vat_status', 'seller_type',
        'invoice_prefix', 'invoice_prefix_shopee', 'invoice_prefix_lazada', 'invoice_prefix_tiktok',
        'permit_no', 'pti_no', 'atp_no', 'approved_series',
        'invoice_title', 'invoice_subtitle', 'invoice_footer_note', 'invoice_accent_mode', 'invoice_custom_color',
        'invoice_sale_type', 'invoice_closure_text', 'invoice_system_label',
        'invoice_vat_title', 'invoice_pay_title', 'invoice_due_label',
        'invoice_show_logo', 'invoice_show_sale_type', 'invoice_show_signature',
        'invoice_show_sc_pwd', 'invoice_show_digest', 'invoice_show_cwt',
        'eis_enabled', 'eis_env', 'eis_prod_public_key',
        'eis_user_id', 'eis_password', 'eis_accreditation_id', 'eis_application_id', 'eis_application_secret',
        'eis_jws_key_id', 'eis_private_key',
        'eis_client_id', 'eis_client_secret', 'eis_api_key', 'eis_cert_serial',
        'signatory_name', 'signatory_designation', 'signature_image'
    ];

    $stmt = $conn->prepare("INSERT INTO einv_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");

    // Handle signature image upload or base64 canvas data
    $sigDir = __DIR__ . '/../storage/signatures';
    if (!is_dir($sigDir)) {
        @mkdir($sigDir, 0777, true);
    }
    $sigFile = $sigDir . '/store_signature.png';

    if (!empty($_POST['clear_signature']) && $_POST['clear_signature'] === '1') {
        if (file_exists($sigFile)) @unlink($sigFile);
        $stmt->execute(['signature_image', '']);
    } elseif (!empty($_POST['signature_data'])) {
        $sigData = $_POST['signature_data'];
        if (preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,(.+)$/', $sigData, $matches)) {
            $rawImg = base64_decode($matches[2]);
            if ($rawImg !== false) {
                file_put_contents($sigFile, $rawImg);
                $stmt->execute(['signature_image', 'storage/signatures/store_signature.png']);
            }
        }
    } elseif (!empty($_FILES['signature_file']['tmp_name']) && is_uploaded_file($_FILES['signature_file']['tmp_name'])) {
        move_uploaded_file($_FILES['signature_file']['tmp_name'], $sigFile);
        $stmt->execute(['signature_image', 'storage/signatures/store_signature.png']);
    }

    foreach ($allowedKeys as $key) {
        if (isset($_POST[$key])) {
            $stmt->execute([$key, trim($_POST[$key])]);
        }
    }

    echo json_encode(['success' => true, 'message' => 'Tax profile & settings saved successfully']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
