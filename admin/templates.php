<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use Nutronyx\Database;
use Nutronyx\Context;
use Nutronyx\Services\AuthService;
use Nutronyx\Services\TemplateService;

AuthService::requireAuth();

$activePage = 'templates';
$activeWebsite = Context::getWebsite();
$allWebsites = Context::getAllWebsites();
$db = Database::getConnection();

$notice = '';
$error = '';

// Active Tab navigation: 'invoice', 'receipt', 'company', 'preferences'
$currentTab = $_GET['tab'] ?? ($_GET['doc'] ?? 'invoice');
if (!in_array($currentTab, ['invoice', 'receipt', 'company', 'preferences'], true)) {
    $currentTab = 'invoice';
}
$currentDoc = ($currentTab === 'receipt') ? 'receipt' : 'invoice';

// -------------------------------------------------------------------------
// Handle POST Actions
// -------------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // 1. Save Full Template from Editor
    if ($action === 'save_template') {
        $saveDocType = $_POST['doc_type'] ?? $currentDoc;
        $postData = $_POST;

        // Handle Custom Logo Upload if present
        if (isset($_FILES['logo_file']) && $_FILES['logo_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['logo_file'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['png', 'jpg', 'jpeg', 'svg', 'webp'];

            if (in_array($ext, $allowed, true) && $file['size'] <= 3 * 1024 * 1024) {
                $uploadDir = __DIR__ . '/../assets/images/uploads';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                $filename = 'logo_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $filename)) {
                    $postData['logo_url'] = 'assets/images/uploads/' . $filename;
                }
            }
        }

        // Handle Signature Upload if present
        $sigFile = $_FILES['signature_file'] ?? $_FILES['signatory_file'] ?? null;
        if ($sigFile && $sigFile['error'] === UPLOAD_ERR_OK) {
            $file = $sigFile;
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['png', 'jpg', 'jpeg', 'svg', 'webp'];

            if (in_array($ext, $allowed, true) && $file['size'] <= 3 * 1024 * 1024) {
                $uploadDir = __DIR__ . '/../assets/images/uploads';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                $filename = 'sig_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $filename)) {
                    $postData['signature_url'] = 'assets/images/uploads/' . $filename;
                }
            }
        }

        if (TemplateService::saveTemplate($saveDocType, $postData)) {
            $notice = ucfirst($saveDocType) . ' template settings, branding, and signatory updated successfully.';
            $currentDoc = $saveDocType;
            $currentTab = $saveDocType;
        } else {
            $error = 'Failed to save template preferences.';
        }
    }

    // 2. Set Default / Active Preset (Instant Activation)
    if ($action === 'set_active_preset') {
        $doc = $_POST['doc_type'] ?? 'invoice';
        $preset = $_POST['preset'] ?? 'classic_executive';
        $curr = TemplateService::getTemplate($doc);
        $curr['theme_style'] = $preset;

        // Also ensure preset is active
        $disabled = json_decode($curr['disabled_themes'] ?? '[]', true) ?: [];
        $disabled = array_values(array_diff($disabled, [$preset]));
        $curr['disabled_themes'] = json_encode($disabled);

        if (TemplateService::saveTemplate($doc, $curr)) {
            $notice = "✓ Activated '" . ucwords(str_replace('_', ' ', $preset)) . "' as your default {$doc} template!";
            $currentDoc = $doc;
            $currentTab = $doc;
        }
    }

    // 3. Toggle Preset Active/Inactive Status
    if ($action === 'toggle_preset_status') {
        $doc = $_POST['doc_type'] ?? 'invoice';
        $preset = $_POST['preset'] ?? 'classic_executive';
        $curr = TemplateService::getTemplate($doc);
        $disabled = json_decode($curr['disabled_themes'] ?? '[]', true) ?: [];

        if (in_array($preset, $disabled, true)) {
            $disabled = array_values(array_diff($disabled, [$preset]));
            $notice = "✓ Template '" . ucwords(str_replace('_', ' ', $preset)) . "' is now Active.";
        } else {
            // Cannot deactivate the currently active default template
            if (($curr['theme_style'] ?? 'classic_executive') === $preset) {
                $error = "Cannot deactivate the currently default template. Please activate another template first.";
            } else {
                $disabled[] = $preset;
                $notice = "Template '" . ucwords(str_replace('_', ' ', $preset)) . "' is now Inactive.";
            }
        }

        $curr['disabled_themes'] = json_encode($disabled);
        TemplateService::saveTemplate($doc, $curr);
        $currentTab = $doc;
    }

    // 4. Save Company Information (with Optional GST and Signature Upload)
    if ($action === 'save_company_info') {
        $inv = TemplateService::getTemplate('invoice');
        $rec = TemplateService::getTemplate('receipt');

        $hasGst = !empty($_POST['has_gst']) ? 1 : 0;
        $taxId = trim($_POST['tax_id'] ?? '');

        $updates = [
            'company_name' => trim($_POST['company_name'] ?? $inv['company_name']),
            'brand_name' => trim($_POST['brand_name'] ?? $inv['brand_name']),
            'company_address' => trim($_POST['company_address'] ?? $inv['company_address']),
            'contact_phone' => trim($_POST['contact_phone'] ?? $inv['contact_phone']),
            'contact_email' => trim($_POST['contact_email'] ?? $inv['contact_email']),
            'website_url' => trim($_POST['website_url'] ?? $inv['website_url']),
            'has_gst' => $hasGst,
            'tax_id' => $hasGst ? $taxId : '',
            'show_tax_id' => $hasGst ? 1 : 0,
            'custom_header_title' => $hasGst ? 'TAX INVOICE' : 'INVOICE / BILL OF SUPPLY',
            'signatory_name' => trim($_POST['signatory_name'] ?? $inv['signatory_name']),
            'signatory_title' => trim($_POST['signatory_title'] ?? $inv['signatory_title']),
            'show_signatory' => !empty($_POST['show_signatory']) ? 1 : 0
        ];

        // Handle Logo Upload if present
        if (isset($_FILES['company_logo_file']) && $_FILES['company_logo_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['company_logo_file'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['png', 'jpg', 'jpeg', 'svg', 'webp'];
            if (in_array($ext, $allowed, true) && $file['size'] <= 3 * 1024 * 1024) {
                $uploadDir = __DIR__ . '/../assets/images/uploads';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                $filename = 'logo_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $filename)) {
                    $updates['logo_url'] = 'assets/images/uploads/' . $filename;
                }
            }
        }

        // Handle Signature Upload if present
        $sigFile = $_FILES['signatory_file'] ?? $_FILES['signature_file'] ?? null;
        if ($sigFile && $sigFile['error'] === UPLOAD_ERR_OK) {
            $file = $sigFile;
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['png', 'jpg', 'jpeg', 'svg', 'webp'];
            if (in_array($ext, $allowed, true) && $file['size'] <= 3 * 1024 * 1024) {
                $uploadDir = __DIR__ . '/../assets/images/uploads';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                $filename = 'sig_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $filename)) {
                    $updates['signature_url'] = 'assets/images/uploads/' . $filename;
                }
            }
        }

        // Handle Signature Remove
        if (!empty($_POST['remove_signature'])) {
            $updates['signature_url'] = null;
        }

        TemplateService::saveTemplate('invoice', array_merge($inv, $updates));
        TemplateService::saveTemplate('receipt', array_merge($rec, $updates));
        $notice = "Company information, optional GST preferences, and authorized signature saved successfully.";
        $currentTab = 'company';
    }

    // 5. Save Document Preferences
    if ($action === 'save_preferences') {
        $inv = TemplateService::getTemplate('invoice');
        $rec = TemplateService::getTemplate('receipt');

        $invUpdates = [
            'invoice_prefix' => trim($_POST['invoice_prefix'] ?? 'INV'),
            'theme_style' => $_POST['default_invoice_theme'] ?? $inv['theme_style']
        ];
        $recUpdates = [
            'invoice_prefix' => trim($_POST['receipt_prefix'] ?? 'REC'),
            'receipt_width' => $_POST['default_receipt_width'] ?? '80mm',
            'theme_style' => $_POST['default_receipt_theme'] ?? $rec['theme_style']
        ];

        TemplateService::saveTemplate('invoice', array_merge($inv, $invUpdates));
        TemplateService::saveTemplate('receipt', array_merge($rec, $recUpdates));
        $notice = "Document numbering and layout preferences saved successfully.";
        $currentTab = 'preferences';
    }
}

// Fetch Templates
$invTpl = TemplateService::getTemplate('invoice');
$recTpl = TemplateService::getTemplate('receipt');
$tpl = ($currentDoc === 'receipt') ? $recTpl : $invTpl;

$hasGst = !empty($tpl['has_gst']) && !empty($tpl['tax_id']);
$signatureUrl = !empty($tpl['signature_url']) ? $tpl['signature_url'] : null;

// Real sample order for realistic preview
$sampleOrderStmt = $db->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 1");
$sampleOrder = $sampleOrderStmt ? $sampleOrderStmt->fetch() : [];

$customerName = !empty($sampleOrder['shipping_name']) ? $sampleOrder['shipping_name'] : (!empty($sampleOrder['customer_name']) ? $sampleOrder['customer_name'] : 'Ravi Kumar');
$customerEmail = !empty($sampleOrder['shipping_email']) ? $sampleOrder['shipping_email'] : (!empty($sampleOrder['customer_email']) ? $sampleOrder['customer_email'] : 'ravi.kumar@gmail.com');
$customerPhone = !empty($sampleOrder['shipping_phone']) ? $sampleOrder['shipping_phone'] : (!empty($sampleOrder['customer_phone']) ? $sampleOrder['customer_phone'] : '+91 92968 10932');
$shippingAddr = trim(($sampleOrder['shipping_address_line1'] ?? '') . ' ' . ($sampleOrder['shipping_city'] ?? '') . ' ' . ($sampleOrder['shipping_state'] ?? '') . ' ' . ($sampleOrder['shipping_postal_code'] ?? ''));
if (empty($shippingAddr)) {
    $shippingAddr = 'D.No. 12-4-56, Lakshmi Nagar, Rajahmundry, Andhra Pradesh - 533101';
}
$orderIdForPreview = $sampleOrder['id'] ?? 'ord_1049';

// Definition of Invoice Presets with Dynamic Status
$activeTheme = $invTpl['theme_style'] ?? 'classic_executive';
$disabledThemes = json_decode($invTpl['disabled_themes'] ?? '[]', true) ?: [];

$invoicePresets = [
    'classic_executive' => [
        'name' => 'Classic Executive',
        'desc' => 'A professional and detailed invoice for all business types.',
        'modified' => 'Nov 10, 2026',
        'color' => '#E50919',
        'bg_style' => 'classic'
    ],
    'botanical_luxury' => [
        'name' => 'ProBird Signature',
        'desc' => 'A premium, crimson-accented invoice with ProBird Sports styling.',
        'modified' => 'Nov 8, 2026',
        'color' => '#E50919',
        'bg_style' => 'botanical'
    ],
    'modern_minimal' => [
        'name' => 'Modern Minimalist',
        'desc' => 'A clean and modern invoice with a minimal layout.',
        'modified' => 'Nov 6, 2026',
        'color' => '#FFFFFF',
        'bg_style' => 'minimal'
    ],
    'b2b_wholesale' => [
        'name' => 'B2B Wholesale Hub',
        'desc' => 'A structured invoice designed for bulk and wholesale orders.',
        'modified' => 'Oct 28, 2026',
        'color' => '#FFFFFF',
        'bg_style' => 'b2b'
    ]
];

// Definition of Receipt Presets with Dynamic Status
$activeReceiptTheme = $recTpl['theme_style'] ?? 'thermal_standard';
$disabledReceiptThemes = json_decode($recTpl['disabled_themes'] ?? '[]', true) ?: [];

$receiptPresets = [
    'thermal_standard' => [
        'name' => 'Standard Receipt',
        'desc' => 'Full-width structured customer fulfillment and payment slip.',
        'format' => 'Standard Slip',
        'paper' => 'A4 / Half-Sheet',
        'modified' => 'Nov 10, 2026',
        'width' => '80mm'
    ],
    'thermal_compact' => [
        'name' => 'Compact Receipt',
        'desc' => 'Clean summary receipt optimized for fast counter collection.',
        'format' => 'Compact Slip',
        'paper' => 'A5 Slip',
        'modified' => 'Nov 9, 2026',
        'width' => '80mm'
    ],
    'thermal_58mm' => [
        'name' => 'Thermal Receipt 58mm',
        'desc' => 'Optimized for 2-inch mini portable Bluetooth thermal printers.',
        'format' => 'Thermal 58mm',
        'paper' => '58mm Roll',
        'modified' => 'Nov 7, 2026',
        'width' => '58mm'
    ],
    'thermal_80mm' => [
        'name' => 'Thermal Receipt 80mm',
        'desc' => 'Standard 3-inch point-of-sale thermal counter roll receipt.',
        'format' => 'Thermal 80mm',
        'paper' => '80mm Roll',
        'modified' => 'Oct 29, 2026',
        'width' => '80mm'
    ]
];

$requestedPreview = trim((string)($_GET['preview'] ?? ''));
$previewTheme = ($currentTab === 'invoice' && isset($invoicePresets[$requestedPreview]))
    ? $requestedPreview
    : $activeTheme;
$previewReceiptTheme = ($currentTab === 'receipt' && isset($receiptPresets[$requestedPreview]))
    ? $requestedPreview
    : $activeReceiptTheme;

// Real order line items for preview if available
$previewItems = [];
if (!empty($sampleOrder['id'])) {
    try {
        $oiStmt = $db->prepare("SELECT title, quantity, unit_price_amount, total_amount FROM order_items WHERE order_id = :oid LIMIT 4");
        $oiStmt->execute([':oid' => $sampleOrder['id']]);
        foreach ($oiStmt->fetchAll(PDO::FETCH_ASSOC) as $oi) {
            $previewItems[] = [
                'title' => (string)$oi['title'],
                'qty'   => max(1, (int)$oi['quantity']),
                'rate'  => ((int)$oi['unit_price_amount']) / 100,
                'total' => ((int)$oi['total_amount']) / 100,
            ];
        }
    } catch (\Throwable $e) {}
}
if (empty($previewItems)) {
    $previewItems = [
        ['title' => 'English Willow Cricket Bat', 'qty' => 2, 'rate' => 749.00, 'total' => 1498.00],
        ['title' => 'Match Football (Size 5)',   'qty' => 1, 'rate' => 299.00, 'total' => 299.00],
    ];
}
$previewSubtotal = array_reduce($previewItems, static fn(float $acc, array $r): float => $acc + $r['total'], 0.0);
$previewGstAmt = $hasGst ? round($previewSubtotal * 0.05, 2) : 0.0;
$previewGrandTotal = $previewSubtotal + $previewGstAmt;

$invPrimary = (!empty($invTpl['primary_color']) && preg_match('/^#[0-9A-Fa-f]{6}$/', (string)$invTpl['primary_color'])) ? (string)$invTpl['primary_color'] : '#E50919';
$recPrimary = (!empty($recTpl['primary_color']) && preg_match('/^#[0-9A-Fa-f]{6}$/', (string)$recTpl['primary_color'])) ? (string)$recTpl['primary_color'] : '#E50919';
$invHeaderTitle = trim((string)($invTpl['custom_header_title'] ?? '')) ?: ($hasGst ? 'TAX INVOICE' : 'INVOICE');
$invFooterNote = trim((string)($invTpl['custom_footer_note'] ?? '')) ?: 'Thank you for choosing ProBird Sports!';
$recFooterNote = trim((string)($recTpl['custom_footer_note'] ?? '')) ?: 'Thank you for visiting ProBird Sports!';
$invShowLogo = !empty($invTpl['show_logo']) && !empty($invTpl['logo_url']);
$invShowSignatory = !isset($invTpl['show_signatory']) || !empty($invTpl['show_signatory']);
$invShowPayment = !isset($invTpl['show_payment_method']) || !empty($invTpl['show_payment_method']);
$receiptPreviewIs58 = ($previewReceiptTheme === 'thermal_58mm' || ($previewReceiptTheme !== 'thermal_standard' && ($recTpl['receipt_width'] ?? '80mm') === '58mm'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice &amp; Receipt Templates &mdash; ProBird Sports Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css?v=20261217_pb2">
    <style>
        :root {
            --brand-forest: #E50919;
            --brand-forest-dark: #C90817;
            --brand-forest-light: rgba(229, 9, 25, 0.14);
            --border-light: rgba(255, 255, 255, 0.11);
            --text-dark: #FFFFFF;
            --text-muted: #A1A1AA;
        }

        .admin-main-stage {
            background: #08080A;
            min-height: calc(100vh - 68px);
            padding: clamp(20px, 2.5vw, 36px) clamp(24px, 3.5vw, 48px);
        }

        /* Top Header Action Buttons */
        .btn-header-store {
            background: #0A0A0D;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 9999px;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 600;
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            box-shadow: 0 1px 2px rgba(0,0,0,0.03);
            transition: all 0.2s;
        }
        .btn-header-store:hover {
            border-color: #A1A1AA;
            background: #08080A;
        }

        .btn-preview-docs {
            background: #0A0A0D;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 9999px;
            padding: 8px 18px;
            font-size: 13px;
            font-weight: 600;
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
            box-shadow: 0 1px 2px rgba(0,0,0,0.03);
            transition: all 0.2s;
        }
        .btn-preview-docs:hover {
            background: #08080A;
            border-color: var(--brand-forest);
            color: var(--brand-forest);
        }

        .btn-create-template {
            background: var(--brand-forest);
            border: 1px solid var(--brand-forest);
            border-radius: 9999px;
            padding: 8px 20px;
            font-size: 13px;
            font-weight: 600;
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            box-shadow: 0 1px 3px rgba(20, 77, 41, 0.2);
            transition: background 0.2s;
        }
        .btn-create-template:hover {
            background: var(--brand-forest-dark);
        }

        /* 4 Segmented Navigation Tabs */
        .segmented-tabs-bar {
            background: #0A0A0D;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 12px;
            padding: 5px;
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 24px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.02);
            overflow-x: auto;
        }

        .seg-tab-btn {
            flex: 1;
            padding: 10px 18px;
            border-radius: 9px;
            font-size: 13.5px;
            font-weight: 600;
            color: #D4D4D8;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.2s;
            white-space: nowrap;
            border: none;
            background: transparent;
            cursor: pointer;
        }

        .seg-tab-btn:hover {
            color: #FFFFFF;
            background: #08080A;
        }

        .seg-tab-btn.active {
            background: var(--brand-forest);
            color: #FFFFFF;
            box-shadow: 0 1px 3px rgba(20, 77, 41, 0.2);
        }

        .seg-tab-btn.active svg {
            stroke: #FFFFFF;
        }

        /* Workspace 2-Column Grid */
        .workspace-grid {
            display: grid;
            grid-template-columns: 1.22fr 0.98fr;
            gap: 24px;
            align-items: start;
            margin-bottom: 32px;
        }

        @media (max-width: 1120px) {
            .workspace-grid {
                grid-template-columns: 1fr;
            }
        }

        .workspace-left-container {
            background: #0A0A0D;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 16px;
            padding: 24px 26px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        }

        .workspace-left-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 14px;
        }

        /* 2x2 Template Cards Grid */
        .templates-card-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        @media (max-width: 768px) {
            .templates-card-grid {
                grid-template-columns: 1fr;
            }
        }

        .template-preset-card {
            background: #0E0E13;
            border: 1.5px solid rgba(255, 255, 255, 0.11);
            border-radius: 14px;
            padding: 16px;
            display: flex;
            gap: 14px;
            position: relative;
            transition: border-color 0.2s ease, transform 0.2s ease, background 0.2s ease, box-shadow 0.2s ease;
            cursor: pointer;
        }

        .template-preset-card:hover {
            border-color: rgba(255, 255, 255, 0.24);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.35);
            transform: translateY(-1px);
        }

        .template-preset-card.selected {
            border-color: #22C55E;
            box-shadow: 0 0 0 1px rgba(34, 197, 94, 0.35), 0 10px 26px rgba(34, 197, 94, 0.10);
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.10) 0%, rgba(14, 14, 19, 0.98) 100%);
        }

        .template-preset-card.previewing:not(.selected) {
            border-color: #E50919;
            box-shadow: 0 0 0 1px rgba(229, 9, 25, 0.35), 0 10px 26px rgba(229, 9, 25, 0.08);
            background: linear-gradient(135deg, rgba(229, 9, 25, 0.09) 0%, rgba(14, 14, 19, 0.98) 100%);
        }

        #tplSearchInput::placeholder {
            color: #71717A;
        }
        #tplSearchInput:focus,
        #tplStatusFilter:focus {
            border-color: #E50919 !important;
        }

        .card-dropdown-menu {
            background: #141418 !important;
            border: 1px solid rgba(255, 255, 255, 0.16) !important;
            border-radius: 10px !important;
            box-shadow: 0 14px 32px rgba(0, 0, 0, 0.65) !important;
            padding: 4px;
            right: 0 !important;
            left: auto !important;
            bottom: 34px !important;
            width: 185px !important;
        }
        .card-dropdown-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 10px;
            font-size: 12px;
            font-weight: 600;
            color: #D4D4D8;
            text-decoration: none;
            border-radius: 6px;
            transition: background 0.15s, color 0.15s;
        }
        .card-dropdown-item:hover {
            background: rgba(255, 255, 255, 0.07);
            color: #FFFFFF;
        }

        .tpl-empty-state {
            display: none;
            margin-top: 16px;
            padding: 28px 20px;
            text-align: center;
            background: #08080A;
            border: 1px dashed rgba(255, 255, 255, 0.16);
            border-radius: 12px;
        }

        .preset-radio-indicator {
            position: absolute;
            top: 14px;
            right: 14px;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            border: 1.5px solid rgba(255, 255, 255, 0.11);
            display: flex;
            align-items: center;
            justify-content: center;
            background: #0A0A0D;
            transition: all 0.2s;
        }

        .template-preset-card.selected .preset-radio-indicator {
            background: #22C55E;
            border-color: #22C55E;
            color: #FFFFFF;
        }

        /* Mini Thumbnail Previews */
        .template-mini-thumb {
            width: 108px;
            height: 146px;
            background: #0A0A0D;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 6px;
            padding: 8px 6px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.04);
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            font-size: 6px;
            overflow: hidden;
            position: relative;
        }

        .thumb-botanical-header {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 20px;
            background: linear-gradient(135deg, rgba(229, 9, 25, 0.25) 0%, rgba(229, 9, 25, 0.06) 100%);
            border-bottom: 0.5px solid rgba(229, 9, 25, 0.35);
        }

        .preset-details {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            flex: 1;
            min-width: 0;
        }

        .preset-title {
            font-size: 15px;
            font-weight: 700;
            color: #FFFFFF;
            margin: 0 0 6px 0;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .badge-pill-default {
            background: rgba(245, 158, 11, 0.16);
            color: #FBBF24;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }

        .badge-pill-active {
            background: rgba(229, 9, 25, 0.14);
            color: #FF5C6A;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 7px;
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .badge-pill-inactive {
            background: #141418;
            color: #A1A1AA;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 7px;
            border-radius: 4px;
        }

        .preset-desc {
            font-size: 12px;
            color: #D4D4D8;
            line-height: 1.4;
            margin: 6px 0;
        }

        .preset-date {
            font-size: 11px;
            color: #A1A1AA;
            margin-bottom: 10px;
        }

        .preset-actions-row {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn-card-action {
            background: #0A0A0D;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 600;
            color: #D4D4D8;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: all 0.15s;
        }
        .btn-card-action:hover {
            background: #08080A;
            border-color: #A1A1AA;
            color: #FFFFFF;
        }

        /* Right Realistic Live Document Preview */
        .workspace-right-container {
            background: #0A0A0D;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 16px;
            padding: 22px 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
            position: sticky;
            top: 86px;
        }

        .preview-header-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .paper-document-card {
            background: #0A0A0D;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 10px;
            padding: 26px 24px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.05);
            font-family: 'Plus Jakarta Sans', sans-serif;
            position: relative;
            overflow: hidden;
            transition: all 0.25s ease;
        }

        /* Leaf watermark removed per design specification */

        /* Bottom Value Proposition Strip */
        .value-props-strip {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 16px;
            margin-top: 24px;
        }

        .value-prop-card {
            background: #0A0A0D;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 12px;
            padding: 16px 18px;
            display: flex;
            align-items: center;
            gap: 14px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.02);
        }

        .value-prop-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: rgba(229, 9, 25, 0.14);
            color: var(--brand-forest);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            border: 1px solid rgba(229, 9, 25, 0.14);
        }

        /* Modal Styles */
        .editor-modal-backdrop {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(17, 24, 39, 0.6);
            backdrop-filter: blur(4px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .editor-modal-card {
            background: #0A0A0D;
            border-radius: 18px;
            width: 100%;
            max-width: 1080px;
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }

        .editor-modal-header {
            padding: 18px 24px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.11);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #08080A;
        }

        .editor-modal-body {
            display: grid;
            grid-template-columns: 1.1fr 1fr;
            overflow-y: auto;
            flex: 1;
        }

        @media (max-width: 900px) {
            .editor-modal-body {
                grid-template-columns: 1fr;
            }
        }

        .editor-controls-panel {
            padding: 22px 24px;
            border-right: 1px solid rgba(255, 255, 255, 0.11);
            overflow-y: auto;
            max-height: calc(90vh - 140px);
        }

        .editor-preview-panel {
            padding: 22px 24px;
            background: #08080A;
            overflow-y: auto;
            max-height: calc(90vh - 140px);
            display: flex;
            align-items: flex-start;
            justify-content: center;
        }

        .form-section-title {
            font-size: 13.5px;
            font-weight: 700;
            color: #FFFFFF;
            margin: 18px 0 10px 0;
            display: flex;
            align-items: center;
            gap: 6px;
            border-bottom: 1px solid #141418;
            padding-bottom: 6px;
        }
        .form-section-title:first-child {
            margin-top: 0;
        }
    </style>
</head>
<body class="admin-body">

    <?php include __DIR__ . '/includes/header.php'; ?>

    <div class="admin-layout-container">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <main class="admin-main-stage">
            
            <!-- Page Header Matching Mockup -->
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 22px; flex-wrap: wrap; gap: 16px;">
                <div>
                    <h1 style="font-family: 'Inter', 'Plus Jakarta Sans', system-ui, sans-serif; font-size: 28px; font-weight: 700; color: #FFFFFF; margin: 0; letter-spacing: -0.02em;">
                        Invoice &amp; Receipt Templates
                    </h1>
                    <p style="font-size: 13.5px; color: #A1A1AA; margin: 4px 0 0 0;">
                        Create, customize, and manage professional invoice and receipt templates for your store.
                    </p>
                </div>

                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <!-- Preview Documents Secondary Button -->
                    <button type="button" class="btn-preview-docs" onclick="window.openDocumentPreviewModal()">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <span>Preview Documents</span>
                    </button>

                    <!-- Customize Active Template Primary Button -->
                    <button type="button" class="btn-create-template" onclick="window.openTemplateEditor('<?= $currentDoc ?>', '<?= htmlspecialchars($currentDoc === 'receipt' ? $previewReceiptTheme : $previewTheme, ENT_QUOTES, 'UTF-8') ?>')">
                        <span style="font-size: 14px; line-height: 1;">✎</span>
                        <span>Customize Template</span>
                    </button>
                </div>
            </div>

            <!-- Feedback Notifications -->
            <?php if (!empty($notice)): ?>
                <div style="background: rgba(229, 9, 25, 0.14); border: 1px solid rgba(229, 9, 25, 0.36); color: #FF5C6A; border-radius: 10px; padding: 12px 18px; margin-bottom: 20px; font-weight: 600; font-size: 13.5px; display: flex; align-items: center; gap: 10px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    <span><?= htmlspecialchars($notice) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div style="background: rgba(239, 68, 68, 0.16); border: 1px solid rgba(239, 68, 68, 0.36); color: #F87171; border-radius: 10px; padding: 12px 18px; margin-bottom: 20px; font-weight: 600; font-size: 13.5px; display: flex; align-items: center; gap: 10px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <!-- Segmented 4-Tab Navigation Bar -->
            <div class="segmented-tabs-bar">
                <a href="templates.php?tab=invoice" class="seg-tab-btn <?= ($currentTab === 'invoice') ? 'active' : '' ?>">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                    </svg>
                    <span>Invoice Templates</span>
                </a>

                <a href="templates.php?tab=receipt" class="seg-tab-btn <?= ($currentTab === 'receipt') ? 'active' : '' ?>">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                        <line x1="6" y1="8" x2="18" y2="8"></line>
                        <line x1="6" y1="12" x2="18" y2="12"></line>
                        <line x1="6" y1="16" x2="12" y2="16"></line>
                    </svg>
                    <span>Receipt Templates</span>
                </a>

                <a href="templates.php?tab=company" class="seg-tab-btn <?= ($currentTab === 'company') ? 'active' : '' ?>">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="4" y="2" width="16" height="20" rx="2"></rect>
                        <line x1="9" y1="6" x2="9" y2="6.01"></line>
                        <line x1="15" y1="6" x2="15" y2="6.01"></line>
                        <line x1="9" y1="10" x2="9" y2="10.01"></line>
                        <line x1="15" y1="10" x2="15" y2="10.01"></line>
                        <line x1="9" y1="14" x2="9" y2="14.01"></line>
                        <line x1="15" y1="14" x2="15" y2="14.01"></line>
                    </svg>
                    <span>Company Information</span>
                </a>

                <a href="templates.php?tab=preferences" class="seg-tab-btn <?= ($currentTab === 'preferences') ? 'active' : '' ?>">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="4" y1="21" x2="4" y2="14"></line>
                        <line x1="4" y1="10" x2="4" y2="3"></line>
                        <line x1="12" y1="21" x2="12" y2="12"></line>
                        <line x1="12" y1="8" x2="12" y2="3"></line>
                        <line x1="20" y1="21" x2="20" y2="16"></line>
                        <line x1="20" y1="12" x2="20" y2="3"></line>
                        <line x1="1" y1="14" x2="7" y2="14"></line>
                        <line x1="9" y1="8" x2="15" y2="8"></line>
                        <line x1="17" y1="16" x2="23" y2="16"></line>
                    </svg>
                    <span>Document Preferences</span>
                </a>
            </div>

            <!-- TAB 1: INVOICE TEMPLATES WORKSPACE -->
            <?php if ($currentTab === 'invoice'): ?>
                <div class="workspace-grid">
                    
                    <!-- Left: Invoice Presets Card Grid -->
                    <div class="workspace-left-container">
                        <div class="workspace-left-header">
                            <div>
                                <h2 style="font-size: 18px; font-weight: 700; color: #FFFFFF; margin: 0 0 3px 0;">
                                    Invoice Templates (<?= count($invoicePresets) ?>)
                                </h2>
                                <p style="font-size: 13px; color: #A1A1AA; margin: 0;">
                                    Design and manage invoice templates for your business. Click any card to activate as default.
                                </p>
                            </div>

                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div style="position: relative;">
                                    <input type="text" id="tplSearchInput" placeholder="Search templates..." oninput="window.applyTemplateFilters()" style="background: #08080A; border: 1px solid rgba(255, 255, 255, 0.11); color: #FFFFFF; border-radius: 8px; padding: 7px 12px 7px 30px; font-size: 12.5px; width: 170px; outline: none;">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#A1A1AA" stroke-width="2" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%);">
                                        <circle cx="11" cy="11" r="8"></circle>
                                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                    </svg>
                                </div>

                                <select id="tplStatusFilter" onchange="window.applyTemplateFilters()" style="background: #0A0A0D; border: 1px solid rgba(255, 255, 255, 0.11); border-radius: 8px; padding: 7px 12px; font-size: 12.5px; color: #D4D4D8; font-weight: 600; outline: none; cursor: pointer;">
                                    <option value="ALL">All Status</option>
                                    <option value="ACTIVE">Active</option>
                                    <option value="INACTIVE">Inactive</option>
                                </select>
                            </div>
                        </div>

                        <!-- 2x2 Grid of Invoice Templates with Dynamic Activation -->
                        <div class="templates-card-grid" id="invoiceCardsContainer">
                            <?php foreach ($invoicePresets as $key => $p): 
                                $isDefault = ($activeTheme === $key);
                                $isPreviewing = ($previewTheme === $key);
                                $isInactive = in_array($key, $disabledThemes, true);
                                $cardStatus = $isInactive ? 'INACTIVE' : 'ACTIVE';
                            ?>
                                <div class="template-preset-card <?= $isDefault ? 'selected' : '' ?> <?= $isPreviewing ? 'previewing' : '' ?>" data-preset-id="<?= $key ?>" data-status="<?= $cardStatus ?>" onclick="window.previewSpecificPreset('<?= $key ?>')">
                                    <div class="preset-radio-indicator">
                                        <?php if ($isDefault): ?>
                                            <span style="font-size: 12px; font-weight: 900;">✓</span>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Mini Invoice Thumbnail -->
                                    <div class="template-mini-thumb" style="<?= $key === 'b2b_wholesale' ? 'border-color: rgba(255,255,255,0.22);' : ($key === 'modern_minimal' ? 'border-color: rgba(255,255,255,0.16);' : '') ?>">
                                        <?php if ($key === 'botanical_luxury'): ?>
                                            <div class="thumb-botanical-header"></div>
                                        <?php elseif ($key === 'b2b_wholesale'): ?>
                                            <div style="background: #1B1B22; color: #FFFFFF; font-size: 4.5px; font-weight: 800; text-align: center; padding: 2px; border-radius: 2px; letter-spacing: 0.4px;">COMMERCIAL TAX INV</div>
                                        <?php endif; ?>
                                        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: <?= $key === 'classic_executive' ? '1.5px solid #E50919' : '0.5px solid rgba(255, 255, 255, 0.14)' ?>; padding-bottom: 3px; margin-top: <?= ($key === 'botanical_luxury') ? '14px' : '0' ?>;">
                                            <strong style="color: <?= $p['color'] ?>; font-size: 6.5px;">PBS</strong>
                                            <span style="color: #A1A1AA; font-size: 5px;"><?= $hasGst ? 'TAX INV' : 'INVOICE' ?></span>
                                        </div>
                                        <?php if ($key === 'b2b_wholesale'): ?>
                                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2px; border: 0.5px solid rgba(255,255,255,0.18); padding: 2px; margin: 3px 0;">
                                                <div style="height: 2.5px; background: rgba(255,255,255,0.22); border-radius: 1px;"></div>
                                                <div style="height: 2.5px; background: rgba(255,255,255,0.14); border-radius: 1px;"></div>
                                            </div>
                                        <?php else: ?>
                                            <div style="background: #08080A; padding: 3px; border-radius: 2px; margin: 4px 0; border: 0.5px solid rgba(255,255,255,0.06);">
                                                <div style="height: 3px; width: 45px; background: rgba(255, 255, 255, 0.14); border-radius: 1px; margin-bottom: 2px;"></div>
                                                <div style="height: 2.5px; width: 35px; background: #141418; border-radius: 1px;"></div>
                                            </div>
                                        <?php endif; ?>
                                        <div style="background: <?= $key === 'modern_minimal' ? 'transparent' : ($key === 'b2b_wholesale' ? '#1B1B22' : $p['color']) ?>; color: #FFFFFF; <?= $key === 'modern_minimal' ? 'border-bottom: 1px solid #FFFFFF;' : '' ?> padding: 2px 3px; border-radius: 2px; font-size: 4.8px; font-weight: 700;">
                                            <span><?= $key === 'b2b_wholesale' ? '# ITEM • HSN • AMT' : '# ITEM • QTY • AMT' ?></span>
                                        </div>
                                        <div style="font-size: 5px; color: #D4D4D8; padding: 2px 0;">
                                            <?php foreach (array_slice($previewItems, 0, 2) as $thumbItem): ?>
                                                <div style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= htmlspecialchars(substr($thumbItem['title'], 0, 12)) ?> ... ₹<?= number_format($thumbItem['total'], 0) ?></div>
                                            <?php endforeach; ?>
                                        </div>
                                        <div style="border-top: 0.5px solid rgba(255, 255, 255, 0.14); padding-top: 2px; text-align: right; font-weight: 700; color: <?= $p['color'] ?>; font-size: 5.8px;">
                                            TOTAL: ₹<?= number_format($previewGrandTotal, 2) ?>
                                        </div>
                                    </div>

                                    <!-- Preset Details -->
                                    <div class="preset-details">
                                        <div>
                                            <div class="preset-title">
                                                <span><?= htmlspecialchars($p['name']) ?></span>
                                            </div>
                                            <div style="display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
                                                <?php if ($isDefault): ?>
                                                    <span class="badge-pill-default">★ Default</span>
                                                <?php endif; ?>
                                                <?php if (!$isInactive): ?>
                                                    <span class="badge-pill-active"><span style="width: 5px; height: 5px; border-radius: 50%; background: #22C55E;"></span> Active</span>
                                                <?php else: ?>
                                                    <span class="badge-pill-inactive">● Inactive</span>
                                                <?php endif; ?>
                                            </div>
                                            <p class="preset-desc">
                                                <?= htmlspecialchars($p['desc']) ?>
                                            </p>
                                        </div>

                                        <div>
                                            <div class="preset-date">
                                                Last modified: <?= htmlspecialchars($p['modified']) ?>
                                            </div>
                                            <div class="preset-actions-row" onclick="event.stopPropagation()">
                                                <button type="button" class="btn-card-action" onclick="window.previewSpecificPreset('<?= $key ?>')" style="<?= $isPreviewing && !$isDefault ? 'border-color: #E50919; color: #FF5C6A;' : '' ?>">
                                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                                    <span><?= $isPreviewing ? 'Previewing' : 'Preview' ?></span>
                                                </button>
                                                <button type="button" class="btn-card-action" onclick="window.setAsDefault('invoice', '<?= $key ?>')" style="<?= $isDefault ? 'background: rgba(34, 197, 94, 0.14); color: #4ADE80; font-weight: 700; border-color: rgba(34, 197, 94, 0.35);' : '' ?>">
                                                    <span><?= $isDefault ? '★ Active Default' : 'Activate' ?></span>
                                                </button>
                                                <div style="position: relative; display: inline-block;">
                                                    <button type="button" class="btn-card-action" onclick="window.toggleCardMenu(this, event)">
                                                        <span>•••</span>
                                                    </button>
                                                    <div class="card-dropdown-menu" style="display: none; position: absolute; z-index: 25;">
                                                        <a href="javascript:void(0)" class="card-dropdown-item" style="color: #4ADE80;" onclick="window.setAsDefault('invoice', '<?= $key ?>')">
                                                            <span>&#9733;</span><span>Set as Default Active</span>
                                                        </a>
                                                        <a href="javascript:void(0)" class="card-dropdown-item" onclick="window.openTemplateEditor('invoice', '<?= $key ?>')">
                                                            <span>&#9998;</span><span>Customize Design</span>
                                                        </a>
                                                        <a href="javascript:void(0)" class="card-dropdown-item" style="border-top: 1px solid rgba(255,255,255,0.08); margin-top: 2px; padding-top: 8px;" onclick="window.toggleStatusAction('invoice', '<?= $key ?>')">
                                                            <span>&bull;</span><span><?= $isInactive ? 'Activate Template' : 'Set Inactive' ?></span>
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div id="tplEmptyState" class="tpl-empty-state">
                            <div style="font-size: 14px; font-weight: 700; color: #FFFFFF; margin-bottom: 4px;">No templates match your filter</div>
                            <div style="font-size: 12.5px; color: #A1A1AA; margin-bottom: 12px;">Try another keyword or reset your status filter.</div>
                            <button type="button" class="btn-card-action" onclick="window.resetTemplateFilters()" style="border-color: #E50919; color: #FF5C6A;">Reset Filters</button>
                        </div>
                    </div>

                    <!-- Right: Realistic Document Preview Matching Mockup -->
                    <div class="workspace-right-container">
                        <div class="preview-header-bar" style="gap: 10px; flex-wrap: wrap;">
                            <h3 style="font-size: 16px; font-weight: 700; color: #FFFFFF; margin: 0; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                <span>Template Preview</span>
                                <span style="font-size: 11.5px; font-weight: 500; color: #A1A1AA;">(<?= htmlspecialchars($invoicePresets[$previewTheme]['name'] ?? 'Classic Executive') ?>)</span>
                                <?php if ($previewTheme === $activeTheme): ?>
                                    <span style="background: rgba(34, 197, 94, 0.14); color: #4ADE80; border: 1px solid rgba(34, 197, 94, 0.35); border-radius: 999px; padding: 2px 9px; font-size: 11px; font-weight: 700;">&#9733; Active Default</span>
                                <?php else: ?>
                                    <button type="button" onclick="window.setAsDefault('invoice', '<?= htmlspecialchars($previewTheme, ENT_QUOTES, 'UTF-8') ?>')" style="background: rgba(34, 197, 94, 0.14); color: #4ADE80; border: 1px solid rgba(34, 197, 94, 0.35); border-radius: 6px; padding: 3px 9px; font-size: 11px; font-weight: 700; cursor: pointer;">Set as Default</button>
                                <?php endif; ?>
                            </h3>
                            <div style="display: flex; align-items: center; gap: 6px;">
                                <button type="button" onclick="window.openTemplateEditor('invoice', '<?= htmlspecialchars($previewTheme, ENT_QUOTES, 'UTF-8') ?>')" style="background: #141418; border: 1px solid rgba(255, 255, 255, 0.14); border-radius: 7px; cursor: pointer; color: #FFFFFF; padding: 5px 10px; font-size: 11.5px; font-weight: 600;">Customize</button>
                                <button type="button" onclick="window.openFullscreenPreview('invoice', '<?= htmlspecialchars($previewTheme, ENT_QUOTES, 'UTF-8') ?>')" title="Open Full Print View" style="background: #141418; border: 1px solid rgba(255, 255, 255, 0.14); border-radius: 7px; cursor: pointer; color: #D4D4D8; padding: 5px 10px; font-size: 11.5px; font-weight: 600; display: inline-flex; align-items: center; gap: 5px;">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 3 21 3 21 9"></polyline><polyline points="9 21 3 21 3 15"></polyline><line x1="21" y1="3" x2="14" y2="10"></line><line x1="3" y1="21" x2="10" y2="14"></line></svg>
                                    <span>Print View</span>
                                </button>
                            </div>
                        </div>

                        <!-- Paper Canvas Realistic Card with Distinct Preset Layouts -->
                        <div class="paper-document-card" id="mainInvoicePreviewCanvas" style="<?= ($previewTheme === 'botanical_luxury') ? 'border-top: 5px solid ' . htmlspecialchars($invPrimary) . ';' : (($previewTheme === 'modern_minimal') ? 'border: 1px solid rgba(255, 255, 255, 0.14);' : '') ?>">

                            <?php if ($previewTheme === 'b2b_wholesale'): ?>
                                <!-- ================= B2B WHOLESALE LIVE PREVIEW ================= -->
                                <div style="background: #141418; border: 1px solid rgba(255,255,255,0.12); color: #FFF; padding: 6px; text-align: center; font-size: 10px; font-weight: 800; letter-spacing: 1px; border-radius: 3px; margin-bottom: 12px;">
                                    <?= htmlspecialchars($invTpl['custom_header_title'] ?: ($hasGst ? 'COMMERCIAL TAX INVOICE' : 'BILL OF SUPPLY / COMMERCIAL INVOICE')) ?>
                                </div>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; border: 1px solid #A1A1AA; font-size: 10px; margin-bottom: 12px;">
                                    <div style="padding: 8px; border-right: 1px solid #A1A1AA;">
                                        <strong style="color: #FFFFFF; font-size: 8.5px; text-transform: uppercase;">Consignor (Supplier):</strong>
                                        <div style="font-weight: 800; color: #FFFFFF; font-size: 11px;"><?= htmlspecialchars($invTpl['company_name']) ?></div>
                                        <div><?= htmlspecialchars($invTpl['company_address']) ?></div>
                                        <?php if ($hasGst): ?><div style="font-weight: 700;"><?= htmlspecialchars($invTpl['tax_id']) ?></div><?php endif; ?>
                                    </div>
                                    <div style="padding: 8px;">
                                        <div style="display: flex; justify-content: space-between;">
                                            <strong style="color: #FFFFFF; font-size: 8.5px; text-transform: uppercase;">Consignee (Buyer):</strong>
                                            <span style="font-weight: 700;">INV-001245</span>
                                        </div>
                                        <div style="font-weight: 800; color: #FFFFFF; font-size: 11px;"><?= htmlspecialchars($customerName) ?></div>
                                        <div><?= htmlspecialchars($shippingAddr) ?></div>
                                        <div style="color: #A1A1AA;">Date: Nov 10, 2026</div>
                                    </div>
                                </div>
                                <table style="width: 100%; border-collapse: collapse; font-size: 10px; margin-bottom: 10px;">
                                    <thead>
                                        <tr style="background: #141418; color: #FFFFFF; font-weight: 700;">
                                            <th style="padding: 4px; border: 1px solid #A1A1AA; text-align: center; width: 18px;">#</th>
                                            <th style="padding: 4px; border: 1px solid #A1A1AA; text-align: left;">Product</th>
                                            <th style="padding: 4px; border: 1px solid #A1A1AA; text-align: center; width: 45px;">HSN</th>
                                            <th style="padding: 4px; border: 1px solid #A1A1AA; text-align: center; width: 25px;">Qty</th>
                                            <th style="padding: 4px; border: 1px solid #A1A1AA; text-align: right; width: 55px;">Rate</th>
                                            <th style="padding: 4px; border: 1px solid #A1A1AA; text-align: right; width: 65px;">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($previewItems as $pi => $pItem): ?>
                                        <tr>
                                            <td style="padding: 5px; border: 1px solid rgba(255, 255, 255, 0.11); text-align: center;"><?= $pi + 1 ?></td>
                                            <td style="padding: 5px; border: 1px solid rgba(255, 255, 255, 0.11);"><strong><?= htmlspecialchars($pItem['title']) ?></strong></td>
                                            <td style="padding: 5px; border: 1px solid rgba(255, 255, 255, 0.11); text-align: center; font-family: monospace;">9506</td>
                                            <td style="padding: 5px; border: 1px solid rgba(255, 255, 255, 0.11); text-align: center;"><?= $pItem['qty'] ?></td>
                                            <td style="padding: 5px; border: 1px solid rgba(255, 255, 255, 0.11); text-align: right;">₹<?= number_format($pItem['rate'], 0) ?></td>
                                            <td style="padding: 5px; border: 1px solid rgba(255, 255, 255, 0.11); text-align: right; font-weight: 700;">₹<?= number_format($pItem['total'], 0) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                <div style="display: flex; justify-content: flex-end; margin-bottom: 12px; font-size: 10px;">
                                    <div style="width: 180px; border: 1px solid #A1A1AA; padding: 6px;">
                                        <div style="display: flex; justify-content: space-between;"><span>Taxable Value:</span><span>₹<?= number_format($previewSubtotal, 2) ?></span></div>
                                        <?php if ($hasGst): ?><div style="display: flex; justify-content: space-between; color: #D4D4D8;"><span>Total GST (5%):</span><span>₹<?= number_format($previewGstAmt, 2) ?></span></div><?php endif; ?>
                                        <div style="display: flex; justify-content: space-between; font-weight: 800; font-size: 12px; color: #FFFFFF; border-top: 1px solid #FFFFFF; padding-top: 4px; margin-top: 4px;">
                                            <span>Invoice Value:</span><span>₹<?= number_format($previewGrandTotal, 2) ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div style="display: flex; justify-content: space-between; align-items: flex-end; border-top: 1px solid rgba(255,255,255,0.18); padding-top: 8px;">
                                    <div style="font-size: 9px; color: #A1A1AA; max-width: 250px;">Statutory Declaration: All particulars true &amp; correct. <?= htmlspecialchars($invFooterNote) ?></div>
                                    <?php if ($invShowSignatory): ?>
                                    <div style="text-align: right; width: 140px;">
                                        <?php if (!empty($signatureUrl)): ?>
                                            <img src="../<?= htmlspecialchars($signatureUrl) ?>" alt="Signature" onerror="this.style.display='none';" style="max-height: 36px; max-width: 120px; object-fit: contain; margin-bottom: -6px; display: block; margin-left: auto;">
                                        <?php endif; ?>
                                        <div style="height: 24px; border-bottom: 1px solid #FFFFFF; margin-bottom: 3px;"></div>
                                        <strong style="color: #FFFFFF; font-size: 10px;"><?= htmlspecialchars($invTpl['signatory_name'] ?? 'Authorized Signatory') ?></strong>
                                    </div>
                                    <?php endif; ?>
                                </div>

                            <?php elseif ($previewTheme === 'botanical_luxury'): ?>
                                <!-- ================= PROBIRD SIGNATURE LIVE PREVIEW ================= -->
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 1px solid rgba(229, 9, 25, 0.36); padding-bottom: 12px; margin-bottom: 14px;">
                                    <div>
                                        <?php if ($invShowLogo): ?>
                                            <img src="../<?= htmlspecialchars($invTpl['logo_url']) ?>" alt="Logo" onerror="this.style.display='none';" style="max-height: 32px; object-fit: contain; margin-bottom: 4px; display: block;">
                                        <?php endif; ?>
                                        <div style="font-family: 'Inter', 'Plus Jakarta Sans', system-ui, sans-serif; font-size: 22px; font-weight: 800; color: <?= htmlspecialchars($invPrimary) ?>; letter-spacing: 0.4px;">
                                            <?= htmlspecialchars(!empty($invTpl['brand_name']) ? $invTpl['brand_name'] : 'ProBird Sports') ?>
                                        </div>
                                        <div style="font-size: 9.5px; color: #D4D4D8;">
                                            <?= htmlspecialchars($invTpl['company_name']) ?> &bull; <?= htmlspecialchars($invTpl['company_address']) ?>
                                        </div>
                                        <?php if ($hasGst && !empty($invTpl['tax_id'])): ?>
                                            <div style="font-size: 9.5px; font-weight: 600; color: #FF5C6A; margin-top: 2px;"><?= htmlspecialchars($invTpl['tax_id']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div style="text-align: right;">
                                        <div style="font-family: 'Inter', 'Plus Jakarta Sans', system-ui, sans-serif; font-size: 15px; font-weight: 800; color: <?= htmlspecialchars($invPrimary) ?>; letter-spacing: 1px;">
                                            <?= htmlspecialchars($invHeaderTitle) ?>
                                        </div>
                                        <div style="font-size: 10px; color: #D4D4D8;">Invoice No: <strong style="color: #FFFFFF;"><?= htmlspecialchars($invTpl['invoice_prefix'] ?? 'INV') ?>-001245</strong></div>
                                        <div style="font-size: 10px; color: #A1A1AA;">Date: Nov 10, 2026</div>
                                    </div>
                                </div>

                                <div style="background: rgba(229, 9, 25, 0.10); border: 1px solid rgba(229, 9, 25, 0.30); border-radius: 6px; padding: 10px 12px; margin-bottom: 14px; display: grid; grid-template-columns: 1fr 1fr; gap: 12px; font-size: 10.5px;">
                                    <div>
                                        <span style="font-size: 10px; font-weight: 700; color: #FF5C6A; text-transform: uppercase;">Billed To</span>
                                        <div style="font-weight: 700; color: #FFFFFF; margin-top: 2px;"><?= htmlspecialchars($customerName) ?></div>
                                        <div style="color: #D4D4D8;"><?= htmlspecialchars($customerPhone) ?></div>
                                    </div>
                                    <div>
                                        <span style="font-size: 10px; font-weight: 700; color: #FF5C6A; text-transform: uppercase;">Ship Destination</span>
                                        <div style="color: #D4D4D8; margin-top: 2px;"><?= htmlspecialchars($shippingAddr) ?></div>
                                    </div>
                                </div>

                                <table style="width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 10.5px;">
                                    <thead>
                                        <tr style="border-top: 1.5px solid <?= htmlspecialchars($invPrimary) ?>; border-bottom: 1.5px solid <?= htmlspecialchars($invPrimary) ?>; color: #FF5C6A; font-size: 10.5px;">
                                            <th style="padding: 5px 6px; text-align: left;">#</th>
                                            <th style="padding: 5px 6px; text-align: left;">Item Description</th>
                                            <th style="padding: 5px 6px; text-align: center;">Qty</th>
                                            <th style="padding: 5px 6px; text-align: right;">Rate</th>
                                            <th style="padding: 5px 6px; text-align: right;">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($previewItems as $pi => $pItem): ?>
                                        <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.10);">
                                            <td style="padding: 6px;"><?= $pi + 1 ?></td>
                                            <td style="padding: 6px;"><strong style="color: #FFFFFF;"><?= htmlspecialchars($pItem['title']) ?></strong></td>
                                            <td style="padding: 6px; text-align: center;"><?= $pItem['qty'] ?></td>
                                            <td style="padding: 6px; text-align: right;">₹<?= number_format($pItem['rate'], 2) ?></td>
                                            <td style="padding: 6px; text-align: right; font-weight: 700; color: #FF5C6A;">₹<?= number_format($pItem['total'], 2) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>

                                <div style="display: flex; justify-content: flex-end; margin-bottom: 12px; font-size: 10.5px;">
                                    <div style="width: 175px;">
                                        <div style="display: flex; justify-content: space-between; color: #D4D4D8;"><span>Subtotal</span><span>₹<?= number_format($previewSubtotal, 2) ?></span></div>
                                        <?php if ($hasGst): ?><div style="display: flex; justify-content: space-between; color: #D4D4D8;"><span>GST (5%)</span><span>₹<?= number_format($previewGstAmt, 2) ?></span></div><?php endif; ?>
                                        <div style="display: flex; justify-content: space-between; font-weight: 800; font-size: 12.5px; color: #FF5C6A; border-top: 1.5px solid <?= htmlspecialchars($invPrimary) ?>; border-bottom: 1.5px solid <?= htmlspecialchars($invPrimary) ?>; padding: 4px 0; margin-top: 4px;">
                                            <span>Total Payable</span><span>₹<?= number_format($previewGrandTotal, 2) ?></span>
                                        </div>
                                    </div>
                                </div>

                                <div style="display: flex; justify-content: space-between; align-items: flex-end; border-top: 1px solid rgba(229, 9, 25, 0.30); padding-top: 8px;">
                                    <div style="font-size: 9.5px; color: #D4D4D8;">
                                        <?= htmlspecialchars($invFooterNote) ?><?= $invShowPayment ? ' &bull; Order Ref: ' . htmlspecialchars($orderIdForPreview) : '' ?>
                                    </div>
                                    <?php if ($invShowSignatory): ?>
                                    <div style="text-align: right; width: 140px;">
                                        <?php if (!empty($signatureUrl)): ?>
                                            <img src="../<?= htmlspecialchars($signatureUrl) ?>" alt="Signature" onerror="this.style.display='none';" style="max-height: 38px; max-width: 120px; object-fit: contain; margin-bottom: -6px; display: block; margin-left: auto;">
                                        <?php endif; ?>
                                        <div style="height: 24px; border-bottom: 1px dashed <?= htmlspecialchars($invPrimary) ?>; margin-bottom: 3px;"></div>
                                        <strong style="color: #FFFFFF; font-size: 10px;"><?= htmlspecialchars($invTpl['signatory_name'] ?? 'Authorized Signatory') ?></strong>
                                    </div>
                                    <?php endif; ?>
                                </div>

                            <?php elseif ($previewTheme === 'modern_minimal'): ?>
                                <!-- ================= MODERN MINIMALIST LIVE PREVIEW ================= -->
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 1.5px solid #FFFFFF; padding-bottom: 12px; margin-bottom: 14px;">
                                    <div>
                                        <?php if ($invShowLogo): ?>
                                            <img src="../<?= htmlspecialchars($invTpl['logo_url']) ?>" alt="Logo" onerror="this.style.display='none';" style="max-height: 30px; object-fit: contain; margin-bottom: 4px; display: block;">
                                        <?php endif; ?>
                                        <div style="font-size: 18px; font-weight: 800; color: #FFFFFF; letter-spacing: -0.5px;">
                                            <?= htmlspecialchars(!empty($invTpl['brand_name']) ? $invTpl['brand_name'] : 'PROBIRD SPORTS') ?>
                                        </div>
                                        <div style="font-size: 9.5px; color: #A1A1AA;"><?= htmlspecialchars($invTpl['company_name']) ?></div>
                                        <?php if ($hasGst && !empty($invTpl['tax_id'])): ?>
                                            <div style="font-size: 9px; font-weight: 700; color: #FFFFFF; margin-top: 1px;"><?= htmlspecialchars($invTpl['tax_id']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div style="text-align: right;">
                                        <div style="font-size: 15px; font-weight: 800; color: #FFFFFF;"><?= htmlspecialchars($invHeaderTitle) ?></div>
                                        <div style="font-size: 10px; color: #A1A1AA;"># <strong><?= htmlspecialchars($invTpl['invoice_prefix'] ?? 'INV') ?>-001245</strong></div>
                                        <div style="font-size: 9.5px; color: #A1A1AA;">Nov 10, 2026</div>
                                    </div>
                                </div>

                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px; font-size: 10.5px;">
                                    <div>
                                        <div style="font-size: 8.5px; font-weight: 700; color: #A1A1AA; text-transform: uppercase;">Billed To</div>
                                        <strong style="color: #FFFFFF;"><?= htmlspecialchars($customerName) ?></strong>
                                        <div style="color: #D4D4D8;"><?= htmlspecialchars($customerPhone) ?></div>
                                    </div>
                                    <div>
                                        <div style="font-size: 8.5px; font-weight: 700; color: #A1A1AA; text-transform: uppercase;">Ship Destination</div>
                                        <div style="color: #D4D4D8;"><?= htmlspecialchars($shippingAddr) ?></div>
                                    </div>
                                </div>

                                <table style="width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 10.5px;">
                                    <thead>
                                        <tr style="border-bottom: 1.5px solid #FFFFFF; color: #A1A1AA; font-size: 9px; text-transform: uppercase;">
                                            <th style="padding: 4px 0; text-align: left;">#</th>
                                            <th style="padding: 4px 0; text-align: left;">Product</th>
                                            <th style="padding: 4px 0; text-align: center;">Qty</th>
                                            <th style="padding: 4px 0; text-align: right;">Rate</th>
                                            <th style="padding: 4px 0; text-align: right;">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($previewItems as $pi => $pItem): ?>
                                        <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.08);">
                                            <td style="padding: 6px 0; color: #A1A1AA;"><?= $pi + 1 ?></td>
                                            <td style="padding: 6px 0;"><strong style="color: #FFFFFF;"><?= htmlspecialchars($pItem['title']) ?></strong></td>
                                            <td style="padding: 6px 0; text-align: center;"><?= $pItem['qty'] ?></td>
                                            <td style="padding: 6px 0; text-align: right;">₹<?= number_format($pItem['rate'], 2) ?></td>
                                            <td style="padding: 6px 0; text-align: right; font-weight: 600; color: #FFFFFF;">₹<?= number_format($pItem['total'], 2) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>

                                <div style="display: flex; justify-content: flex-end; margin-bottom: 12px; font-size: 10.5px;">
                                    <div style="width: 175px;">
                                        <div style="display: flex; justify-content: space-between; color: #A1A1AA;"><span>Subtotal</span><span>₹<?= number_format($previewSubtotal, 2) ?></span></div>
                                        <?php if ($hasGst): ?><div style="display: flex; justify-content: space-between; color: #A1A1AA;"><span>GST (5%)</span><span>₹<?= number_format($previewGstAmt, 2) ?></span></div><?php endif; ?>
                                        <div style="display: flex; justify-content: space-between; font-weight: 800; font-size: 12px; color: #FFFFFF; border-top: 1.5px solid #FFFFFF; padding: 4px 0; margin-top: 4px;">
                                            <span>Total Due</span><span>₹<?= number_format($previewGrandTotal, 2) ?></span>
                                        </div>
                                    </div>
                                </div>

                                <div style="display: flex; justify-content: space-between; align-items: flex-end; border-top: 1px solid rgba(255,255,255,0.12); padding-top: 8px;">
                                    <div style="font-size: 9px; color: #A1A1AA;">
                                        <?= $invShowPayment ? ('Payment: Online / Prepaid &bull; Order Ref: ' . htmlspecialchars($orderIdForPreview)) : htmlspecialchars($invFooterNote) ?>
                                    </div>
                                    <?php if ($invShowSignatory): ?>
                                    <div style="text-align: right; width: 130px;">
                                        <?php if (!empty($signatureUrl)): ?>
                                            <img src="../<?= htmlspecialchars($signatureUrl) ?>" alt="Signature" onerror="this.style.display='none';" style="max-height: 36px; max-width: 120px; object-fit: contain; margin-bottom: -6px; display: block; margin-left: auto;">
                                        <?php endif; ?>
                                        <div style="height: 22px; border-bottom: 1px solid rgba(255, 255, 255, 0.22); margin-bottom: 3px;"></div>
                                        <strong style="color: #FFFFFF; font-size: 9.5px;"><?= htmlspecialchars($invTpl['signatory_name'] ?? 'Authorized Signatory') ?></strong>
                                    </div>
                                    <?php endif; ?>
                                </div>

                            <?php else: ?>
                                <!-- ================= CLASSIC EXECUTIVE LIVE PREVIEW ================= -->
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px; border-bottom: 2px solid <?= htmlspecialchars($invPrimary) ?>; padding-bottom: 12px;">
                                    <div>
                                        <?php if ($invShowLogo): ?>
                                            <img src="../<?= htmlspecialchars($invTpl['logo_url']) ?>" alt="Logo" onerror="this.style.display='none';" style="max-height: 32px; object-fit: contain; margin-bottom: 4px; display: block;">
                                        <?php endif; ?>
                                        <div style="display: flex; align-items: center; gap: 6px;">
                                            <strong style="font-size: 18px; font-weight: 800; color: #FFFFFF; letter-spacing: -0.02em;">
                                                <?= htmlspecialchars(!empty($invTpl['brand_name']) ? $invTpl['brand_name'] : 'ProBird Sports®') ?>
                                            </strong>
                                        </div>
                                        <div style="font-size: 9.5px; color: #A1A1AA; margin-top: 2px;">Pro-Grade Sports Equipment &bull; <?= htmlspecialchars($invTpl['company_address']) ?></div>
                                        <?php if ($hasGst && !empty($invTpl['tax_id'])): ?>
                                            <div style="font-size: 9.5px; font-weight: 600; color: #FF5C6A; margin-top: 2px;"><?= htmlspecialchars($invTpl['tax_id']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div style="text-align: right;">
                                        <div style="font-size: 14px; font-weight: 800; color: <?= htmlspecialchars($invPrimary) ?>; letter-spacing: 0.5px;">
                                            <?= htmlspecialchars($invHeaderTitle) ?>
                                        </div>
                                        <div style="font-size: 10px; color: #A1A1AA; margin-top: 2px;">Invoice No: <strong><?= htmlspecialchars($invTpl['invoice_prefix'] ?? 'INV') ?>-001245</strong></div>
                                        <div style="font-size: 10px; color: #A1A1AA;">Date: <strong>Nov 10, 2026</strong></div>
                                    </div>
                                </div>

                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px; font-size: 10.5px; background: #141418; padding: 10px 12px; border-radius: 6px; border: 1px solid rgba(255, 255, 255, 0.1);">
                                    <div>
                                        <div style="font-size: 9px; font-weight: 700; color: #FF5C6A; text-transform: uppercase;">Bill To</div>
                                        <div style="font-weight: 700; color: #FFFFFF; margin-top: 2px;"><?= htmlspecialchars($customerName) ?></div>
                                        <div style="color: #D4D4D8;"><?= htmlspecialchars($customerPhone) ?></div>
                                    </div>
                                    <div>
                                        <div style="font-size: 9px; font-weight: 700; color: #FF5C6A; text-transform: uppercase;">Ship To</div>
                                        <div style="color: #D4D4D8; margin-top: 2px;"><?= htmlspecialchars($shippingAddr) ?></div>
                                    </div>
                                </div>

                                <table style="width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 10.5px;">
                                    <thead>
                                        <tr style="background: <?= htmlspecialchars($invPrimary) ?>; color: #FFFFFF; font-size: 9.5px;">
                                            <th style="padding: 5px 6px; text-align: left; width: 18px;">#</th>
                                            <th style="padding: 5px 6px; text-align: left;">Product</th>
                                            <th style="padding: 5px 6px; text-align: center; width: 30px;">Qty</th>
                                            <th style="padding: 5px 6px; text-align: right; width: 55px;">Rate</th>
                                            <th style="padding: 5px 6px; text-align: right; width: 65px;">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($previewItems as $pi => $pItem): ?>
                                        <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.11);">
                                            <td style="padding: 6px;"><?= $pi + 1 ?></td>
                                            <td style="padding: 6px; font-weight: 600; color: #FFFFFF;"><?= htmlspecialchars($pItem['title']) ?></td>
                                            <td style="padding: 6px; text-align: center;"><?= $pItem['qty'] ?></td>
                                            <td style="padding: 6px; text-align: right;">₹<?= number_format($pItem['rate'], 2) ?></td>
                                            <td style="padding: 6px; text-align: right; font-weight: 600;">₹<?= number_format($pItem['total'], 2) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>

                                <div style="display: flex; justify-content: flex-end; margin-bottom: 12px; font-size: 10.5px;">
                                    <div style="width: 175px;">
                                        <div style="display: flex; justify-content: space-between; color: #D4D4D8;"><span>Subtotal</span><span>₹<?= number_format($previewSubtotal, 2) ?></span></div>
                                        <?php if ($hasGst): ?><div style="display: flex; justify-content: space-between; color: #D4D4D8;"><span>GST (5%)</span><span>₹<?= number_format($previewGstAmt, 2) ?></span></div><?php endif; ?>
                                        <div style="display: flex; justify-content: space-between; font-weight: 800; font-size: 12px; color: #FFFFFF; border-top: 1.5px solid <?= htmlspecialchars($invPrimary) ?>; border-bottom: 1.5px solid <?= htmlspecialchars($invPrimary) ?>; padding: 4px 0; margin-top: 4px;">
                                            <span>Total Amount</span><span style="color: #FF5C6A;">₹<?= number_format($previewGrandTotal, 2) ?></span>
                                        </div>
                                    </div>
                                </div>

                                <div style="display: flex; justify-content: space-between; align-items: flex-end; border-top: 1px solid rgba(255, 255, 255, 0.11); padding-top: 8px;">
                                    <div style="font-size: 9.5px; color: #A1A1AA;">
                                        <?= htmlspecialchars($invFooterNote) ?> &bull; <?= htmlspecialchars($invTpl['contact_email'] ?: 'support@probirdsports.com') ?>
                                    </div>
                                    <?php if ($invShowSignatory): ?>
                                    <div style="text-align: right; width: 140px;">
                                        <?php if (!empty($signatureUrl)): ?>
                                            <img src="../<?= htmlspecialchars($signatureUrl) ?>" alt="Signature" onerror="this.style.display='none';" style="max-height: 38px; max-width: 120px; object-fit: contain; margin-bottom: -6px; display: block; margin-left: auto;">
                                        <?php endif; ?>
                                        <div style="height: 24px; border-bottom: 1px dashed rgba(255, 255, 255, 0.35); margin-bottom: 3px;"></div>
                                        <strong style="color: #FFFFFF; font-size: 10px;"><?= htmlspecialchars($invTpl['signatory_name'] ?? 'Authorized Signatory') ?></strong>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>

            <!-- TAB 2: RECEIPT TEMPLATES WORKSPACE -->
            <?php elseif ($currentTab === 'receipt'): ?>
                <div class="workspace-grid">
                    
                    <div class="workspace-left-container">
                        <div class="workspace-left-header">
                            <div>
                                <h2 style="font-size: 18px; font-weight: 700; color: #FFFFFF; margin: 0 0 3px 0;">
                                    Receipt Templates (<?= count($receiptPresets) ?>)
                                </h2>
                                <p style="font-size: 13px; color: #A1A1AA; margin: 0;">
                                    Design and manage point-of-sale and fulfillment receipts for your store. Click to activate.
                                </p>
                            </div>

                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div style="position: relative;">
                                    <input type="text" id="tplSearchInput" placeholder="Search receipts..." oninput="window.applyTemplateFilters()" style="background: #08080A; border: 1px solid rgba(255, 255, 255, 0.11); color: #FFFFFF; border-radius: 8px; padding: 7px 12px 7px 30px; font-size: 12.5px; width: 170px; outline: none;">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#A1A1AA" stroke-width="2" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%);">
                                        <circle cx="11" cy="11" r="8"></circle>
                                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                    </svg>
                                </div>
                            </div>
                        </div>

                        <!-- 2x2 Grid of Receipt Templates with Dynamic Activation -->
                        <div class="templates-card-grid">
                            <?php foreach ($receiptPresets as $key => $p): 
                                $isDefault = ($activeReceiptTheme === $key);
                                $isPreviewing = ($previewReceiptTheme === $key);
                                $isInactive = in_array($key, $disabledReceiptThemes, true);
                            ?>
                                <div class="template-preset-card <?= $isDefault ? 'selected' : '' ?> <?= $isPreviewing ? 'previewing' : '' ?>" data-preset-id="<?= $key ?>" data-status="<?= $isInactive ? 'INACTIVE' : 'ACTIVE' ?>" onclick="window.previewReceiptPreset('<?= $key ?>')">
                                    <div class="preset-radio-indicator">
                                        <?php if ($isDefault): ?>
                                            <span style="font-size: 12px; font-weight: 900;">✓</span>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Mini Receipt Thumbnail -->
                                    <div class="template-mini-thumb" style="width: <?= $key === 'thermal_58mm' ? '82px' : '96px' ?>; text-align: center; <?= ($key === 'thermal_58mm' || $key === 'thermal_80mm') ? 'border-style: dashed;' : ($key === 'thermal_standard' ? 'border-top: 2.5px solid #E50919;' : '') ?>">
                                        <div style="font-weight: 800; font-size: <?= $key === 'thermal_58mm' ? '6px' : '7px' ?>; color: #FF5C6A;">PROBIRD SPORTS</div>
                                        <div style="font-size: 5px; color: #A1A1AA;"><?= htmlspecialchars(strtoupper($p['paper'])) ?></div>
                                        <div style="border-top: 0.5px dashed rgba(255,255,255,0.22); margin: 3px 0;"></div>
                                        <div style="font-size: 5px; text-align: left; color: #D4D4D8;">
                                            <?php foreach (array_slice($previewItems, 0, 2) as $thumbItem): ?>
                                                <div style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= htmlspecialchars(substr($thumbItem['title'], 0, 11)) ?> ₹<?= number_format($thumbItem['total'], 0) ?></div>
                                            <?php endforeach; ?>
                                        </div>
                                        <div style="border-top: 0.5px dashed rgba(255,255,255,0.22); margin: 3px 0;"></div>
                                        <div style="font-weight: 800; font-size: 6px; color: #FFFFFF;">TOTAL ₹<?= number_format($previewGrandTotal, 0) ?></div>
                                    </div>

                                    <div class="preset-details">
                                        <div>
                                            <div class="preset-title">
                                                <span><?= htmlspecialchars($p['name']) ?></span>
                                            </div>
                                            <div style="display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
                                                <?php if ($isDefault): ?>
                                                    <span class="badge-pill-default">★ Default</span>
                                                <?php endif; ?>
                                                <?php if (!$isInactive): ?>
                                                    <span class="badge-pill-active"><span style="width: 5px; height: 5px; border-radius: 50%; background: #22C55E;"></span> <?= htmlspecialchars($p['paper']) ?></span>
                                                <?php else: ?>
                                                    <span class="badge-pill-inactive">● Inactive</span>
                                                <?php endif; ?>
                                            </div>
                                            <p class="preset-desc">
                                                <?= htmlspecialchars($p['desc']) ?>
                                            </p>
                                        </div>

                                        <div>
                                            <div class="preset-date">Format: <?= htmlspecialchars($p['format']) ?></div>
                                            <div class="preset-actions-row" onclick="event.stopPropagation()">
                                                <button type="button" class="btn-card-action" onclick="window.previewReceiptPreset('<?= $key ?>')" style="<?= $isPreviewing && !$isDefault ? 'border-color: #E50919; color: #FF5C6A;' : '' ?>">
                                                    <span><?= $isPreviewing ? 'Previewing' : 'Preview' ?></span>
                                                </button>
                                                <button type="button" class="btn-card-action" onclick="window.setAsDefault('receipt', '<?= $key ?>')" style="<?= $isDefault ? 'background: rgba(34, 197, 94, 0.14); color: #4ADE80; font-weight: 700; border-color: rgba(34, 197, 94, 0.35);' : '' ?>">
                                                    <span><?= $isDefault ? '★ Active Default' : 'Activate' ?></span>
                                                </button>
                                                <div style="position: relative; display: inline-block;">
                                                    <button type="button" class="btn-card-action" onclick="window.toggleCardMenu(this, event)">
                                                        <span>•••</span>
                                                    </button>
                                                    <div class="card-dropdown-menu" style="display: none; position: absolute; z-index: 25;">
                                                        <a href="javascript:void(0)" class="card-dropdown-item" style="color: #4ADE80;" onclick="window.setAsDefault('receipt', '<?= $key ?>')">
                                                            <span>&#9733;</span><span>Set as Default Active</span>
                                                        </a>
                                                        <a href="javascript:void(0)" class="card-dropdown-item" onclick="window.openTemplateEditor('receipt', '<?= $key ?>')">
                                                            <span>&#9998;</span><span>Customize Design</span>
                                                        </a>
                                                        <a href="javascript:void(0)" class="card-dropdown-item" style="border-top: 1px solid rgba(255,255,255,0.08); margin-top: 2px; padding-top: 8px;" onclick="window.toggleStatusAction('receipt', '<?= $key ?>')">
                                                            <span>&bull;</span><span><?= $isInactive ? 'Activate Receipt' : 'Set Inactive' ?></span>
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div id="tplEmptyState" class="tpl-empty-state">
                            <div style="font-size: 14px; font-weight: 700; color: #FFFFFF; margin-bottom: 4px;">No receipts match your filter</div>
                            <div style="font-size: 12.5px; color: #A1A1AA; margin-bottom: 12px;">Try another keyword or reset your status filter.</div>
                            <button type="button" class="btn-card-action" onclick="window.resetTemplateFilters()" style="border-color: #E50919; color: #FF5C6A;">Reset Filters</button>
                        </div>
                    </div>

                    <!-- Right: Thermal Receipt Preview -->
                    <div class="workspace-right-container">
                        <div class="preview-header-bar" style="gap: 10px; flex-wrap: wrap;">
                            <h3 style="font-size: 16px; font-weight: 700; color: #FFFFFF; margin: 0; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                <span>Receipt Preview</span>
                                <span style="font-size: 11.5px; font-weight: 500; color: #A1A1AA;">(<?= htmlspecialchars($receiptPresets[$previewReceiptTheme]['name'] ?? 'Standard Receipt') ?>)</span>
                                <?php if ($previewReceiptTheme === $activeReceiptTheme): ?>
                                    <span style="background: rgba(34, 197, 94, 0.14); color: #4ADE80; border: 1px solid rgba(34, 197, 94, 0.35); border-radius: 999px; padding: 2px 9px; font-size: 11px; font-weight: 700;">&#9733; Active Default</span>
                                <?php else: ?>
                                    <button type="button" onclick="window.setAsDefault('receipt', '<?= htmlspecialchars($previewReceiptTheme, ENT_QUOTES, 'UTF-8') ?>')" style="background: rgba(34, 197, 94, 0.14); color: #4ADE80; border: 1px solid rgba(34, 197, 94, 0.35); border-radius: 6px; padding: 3px 9px; font-size: 11px; font-weight: 700; cursor: pointer;">Set as Default</button>
                                <?php endif; ?>
                            </h3>
                            <div style="display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
                                <button type="button" id="recWidth58Btn" class="btn-card-action" onclick="window.setReceiptWidth('58mm')" style="font-size: 11px; <?= $receiptPreviewIs58 ? 'font-weight: 700; border-color: #E50919; color: #FF5C6A;' : '' ?>">58mm</button>
                                <button type="button" id="recWidth80Btn" class="btn-card-action" onclick="window.setReceiptWidth('80mm')" style="font-size: 11px; <?= !$receiptPreviewIs58 ? 'font-weight: 700; border-color: #E50919; color: #FF5C6A;' : '' ?>">80mm</button>
                                <button type="button" onclick="window.openTemplateEditor('receipt', '<?= htmlspecialchars($previewReceiptTheme, ENT_QUOTES, 'UTF-8') ?>')" style="background: #141418; border: 1px solid rgba(255, 255, 255, 0.14); border-radius: 6px; cursor: pointer; color: #FFFFFF; padding: 4px 8px; font-size: 11px; font-weight: 600;">Customize</button>
                                <button type="button" onclick="window.openFullscreenPreview('receipt', '<?= htmlspecialchars($previewReceiptTheme, ENT_QUOTES, 'UTF-8') ?>')" title="Open Full Print View" style="background: #141418; border: 1px solid rgba(255, 255, 255, 0.14); border-radius: 6px; cursor: pointer; color: #D4D4D8; padding: 4px 8px; font-size: 11px; font-weight: 600;">Print View</button>
                            </div>
                        </div>

                        <div class="paper-document-card" id="mainReceiptPreviewCanvas" style="<?= ($previewReceiptTheme === 'thermal_standard') ? 'max-width: 440px;' : ($receiptPreviewIs58 ? 'max-width: 240px;' : 'max-width: 320px;') ?> margin: 0 auto; <?= ($previewReceiptTheme === 'thermal_58mm' || $previewReceiptTheme === 'thermal_80mm') ? 'border-style: dashed; font-family: monospace;' : '' ?> text-align: center;">

                            <?php if ($previewReceiptTheme === 'thermal_58mm'): ?>
                                <!-- 58mm Thermal Tape Preview -->
                                <div style="font-weight: 800; font-size: 14px; font-family: monospace;"><?= htmlspecialchars(!empty($recTpl['brand_name']) ? strtoupper($recTpl['brand_name']) : 'PROBIRD SPORTS') ?></div>
                                <div style="font-size: 9px; color: #D4D4D8;"><?= htmlspecialchars($recTpl['company_address']) ?></div>
                                <?php if ($hasGst && !empty($recTpl['tax_id'])): ?>
                                    <div style="font-size: 8.5px;"><?= htmlspecialchars($recTpl['tax_id']) ?></div>
                                <?php endif; ?>
                                <div style="border-top: 1px dashed rgba(255, 255, 255, 0.2); margin: 6px 0;"></div>
                                <div style="display: flex; justify-content: space-between; font-size: 9.5px; font-family: monospace;">
                                    <span><?= htmlspecialchars($recTpl['invoice_prefix'] ?? 'REC') ?>-0084</span><span><?= date('d/m/y') ?></span>
                                </div>
                                <div style="font-size: 9.5px; text-align: left; font-family: monospace;">Cust: <?= htmlspecialchars(substr($customerName, 0, 14)) ?></div>
                                <div style="border-top: 1px dashed rgba(255, 255, 255, 0.2); margin: 6px 0;"></div>
                                <div style="font-size: 9.5px; text-align: left; font-family: monospace;">
                                    <?php foreach ($previewItems as $pItem): ?>
                                        <div style="display: flex; justify-content: space-between; gap: 6px;"><span><?= $pItem['qty'] ?>x <?= htmlspecialchars(substr($pItem['title'], 0, 16)) ?></span><span>₹<?= number_format($pItem['total'], 0) ?></span></div>
                                    <?php endforeach; ?>
                                </div>
                                <div style="border-top: 1px dashed rgba(255, 255, 255, 0.2); margin: 6px 0;"></div>
                                <div style="display: flex; justify-content: space-between; font-weight: 800; font-size: 11.5px; font-family: monospace;">
                                    <span>TOTAL:</span><span>₹<?= number_format($previewGrandTotal, 2) ?></span>
                                </div>
                                <div style="font-size: 8.5px; color: #D4D4D8; margin-top: 4px;">PAID: UPI / STORE POS</div>
                                <div style="border-top: 1px dashed rgba(255, 255, 255, 0.2); margin: 6px 0;"></div>
                                <div style="font-size: 8.5px; color: #A1A1AA;"><?= htmlspecialchars($recFooterNote) ?></div>

                            <?php elseif ($previewReceiptTheme === 'thermal_compact'): ?>
                                <!-- Compact Counter Slip Preview -->
                                <div style="font-weight: 800; font-size: 15px; color: <?= htmlspecialchars($recPrimary) ?>;"><?= htmlspecialchars(!empty($recTpl['brand_name']) ? strtoupper($recTpl['brand_name']) : 'PROBIRD SPORTS') ?></div>
                                <div style="font-size: 10px; color: #A1A1AA;"><?= htmlspecialchars($recTpl['company_address']) ?></div>
                                <?php if ($hasGst && !empty($recTpl['tax_id'])): ?>
                                    <div style="font-size: 9.5px; font-weight: 700; color: #FF5C6A; margin-top: 1px;"><?= htmlspecialchars($recTpl['tax_id']) ?></div>
                                <?php endif; ?>
                                <div style="border-top: 1px solid rgba(255, 255, 255, 0.16); margin: 8px 0;"></div>
                                <div style="display: flex; justify-content: space-between; font-size: 10.5px; text-align: left;">
                                    <span>Slip: <strong><?= htmlspecialchars($recTpl['invoice_prefix'] ?? 'REC') ?>-2026-0084</strong></span>
                                    <span><?= date('d/m/Y') ?></span>
                                </div>
                                <div style="font-size: 10.5px; text-align: left; margin: 2px 0 6px 0;">Cust: <strong><?= htmlspecialchars($customerName) ?></strong></div>
                                <table style="width: 100%; border-collapse: collapse; font-size: 10.5px; margin-bottom: 6px;">
                                    <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.16); font-weight: 700;">
                                        <th style="text-align: left; padding: 2px 0;">Item</th>
                                        <th style="text-align: center; width: 30px;">Qty</th>
                                        <th style="text-align: right; width: 55px;">Amt</th>
                                    </tr>
                                    <?php foreach ($previewItems as $pItem): ?>
                                    <tr>
                                        <td style="text-align: left; padding: 3px 0;"><?= htmlspecialchars($pItem['title']) ?></td>
                                        <td style="text-align: center;"><?= $pItem['qty'] ?></td>
                                        <td style="text-align: right;">₹<?= number_format($pItem['total'], 2) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </table>
                                <div style="border-top: 1px solid rgba(255, 255, 255, 0.16); padding-top: 4px; display: flex; justify-content: space-between; font-weight: 800; font-size: 12.5px; color: #FF5C6A;">
                                    <span>Total:</span><span>₹<?= number_format($previewGrandTotal, 2) ?></span>
                                </div>
                                <div style="font-size: 9px; color: #A1A1AA; margin-top: 8px; border-top: 1px dashed rgba(255, 255, 255, 0.11); padding-top: 4px;"><?= htmlspecialchars($recFooterNote) ?> &bull; Valid for counter pickup.</div>

                            <?php elseif ($previewReceiptTheme === 'thermal_standard'): ?>
                                <!-- Standard Fulfillment Slip Preview -->
                                <div style="font-weight: 800; font-size: 16px; color: <?= htmlspecialchars($recPrimary) ?>; letter-spacing: -0.5px;"><?= htmlspecialchars(!empty($recTpl['brand_name']) ? strtoupper($recTpl['brand_name']) : 'PROBIRD SPORTS') ?></div>
                                <div style="font-size: 10.5px; color: #D4D4D8;"><?= htmlspecialchars($recTpl['company_address']) ?></div>
                                <?php if ($hasGst && !empty($recTpl['tax_id'])): ?>
                                    <div style="font-size: 10px; font-weight: 700; color: #FF5C6A; margin-top: 2px;"><?= htmlspecialchars($recTpl['tax_id']) ?></div>
                                <?php endif; ?>
                                <div style="background: #141418; border: 1px solid rgba(255, 255, 255, 0.1); padding: 8px; border-radius: 4px; margin: 10px 0; font-size: 10.5px; text-align: left; display: flex; justify-content: space-between;">
                                    <div><div>Slip: <strong><?= htmlspecialchars($recTpl['invoice_prefix'] ?? 'REC') ?>-2026-0084</strong></div><div>Date: <?= date('d M Y') ?></div></div>
                                    <div style="text-align: right;"><div>Cust: <strong><?= htmlspecialchars($customerName) ?></strong></div><div>Ref: <?= htmlspecialchars($orderIdForPreview) ?></div></div>
                                </div>
                                <table style="width: 100%; border-collapse: collapse; font-size: 11px; margin-bottom: 8px;">
                                    <tr style="background: <?= htmlspecialchars($recPrimary) ?>; color: #FFF; font-size: 10px;">
                                        <th style="text-align: left; padding: 4px 6px;">Product</th>
                                        <th style="text-align: center; width: 30px;">Qty</th>
                                        <th style="text-align: right; width: 60px;">Amount</th>
                                    </tr>
                                    <?php foreach ($previewItems as $pItem): ?>
                                    <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.11);">
                                        <td style="text-align: left; padding: 5px 6px;"><?= htmlspecialchars($pItem['title']) ?></td>
                                        <td style="text-align: center;"><?= $pItem['qty'] ?></td>
                                        <td style="text-align: right; font-weight: 700; color: #FF5C6A;">₹<?= number_format($pItem['total'], 2) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </table>
                                <?php if ($hasGst): ?>
                                    <div style="display: flex; justify-content: space-between; font-size: 10.5px; color: #A1A1AA; margin-bottom: 3px;">
                                        <span>Subtotal (excl. GST):</span><span>₹<?= number_format($previewSubtotal, 2) ?></span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; font-size: 10.5px; color: #A1A1AA; margin-bottom: 4px;">
                                        <span>GST (5%):</span><span>₹<?= number_format($previewGstAmt, 2) ?></span>
                                    </div>
                                <?php endif; ?>
                                <div style="display: flex; justify-content: space-between; font-weight: 800; font-size: 13px; color: #FF5C6A; border-top: 1.5px solid <?= htmlspecialchars($recPrimary) ?>; padding-top: 6px; margin-top: 6px;">
                                    <span>Total Paid:</span><span>₹<?= number_format($previewGrandTotal, 2) ?></span>
                                </div>
                                <div style="text-align: center; font-size: 9.5px; color: #A1A1AA; margin-top: 10px; border-top: 1px solid rgba(255, 255, 255, 0.11); padding-top: 6px;"><?= htmlspecialchars($recFooterNote) ?></div>

                            <?php else: ?>
                                <!-- 80mm Standard POS Thermal Roll Preview -->
                                <div style="font-weight: 800; font-size: 16px; color: <?= htmlspecialchars($recPrimary) ?>; letter-spacing: 0.5px;">* <?= htmlspecialchars(!empty($recTpl['brand_name']) ? strtoupper($recTpl['brand_name']) : 'PROBIRD SPORTS') ?> *</div>
                                <div style="font-size: 10px; color: #D4D4D8;"><?= htmlspecialchars($recTpl['company_name']) ?></div>
                                <div style="font-size: 9.5px; color: #A1A1AA;"><?= htmlspecialchars($recTpl['company_address']) ?></div>
                                <?php if ($hasGst && !empty($recTpl['tax_id'])): ?>
                                    <div style="font-size: 9.5px; font-weight: 600; color: #D4D4D8; margin-top: 2px;"><?= htmlspecialchars($recTpl['tax_id']) ?></div>
                                <?php endif; ?>

                                <div style="border-top: 1px dashed #A1A1AA; border-bottom: 1px dashed #A1A1AA; padding: 6px 0; margin: 10px 0; font-size: 10.5px; text-align: left;">
                                    <div style="display: flex; justify-content: space-between;">
                                        <span>Slip: <strong><?= htmlspecialchars($recTpl['invoice_prefix'] ?? 'REC') ?>-2026-0084</strong></span>
                                        <span><?= date('d/m/Y H:i') ?></span>
                                    </div>
                                    <div>Cust: <?= htmlspecialchars($customerName) ?></div>
                                </div>

                                <table style="width: 100%; border-collapse: collapse; font-size: 11px; margin-bottom: 8px;">
                                    <thead>
                                        <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.2); font-weight: 700;">
                                            <th style="text-align: left; padding: 3px 0;">ITEM</th>
                                            <th style="text-align: center; padding: 3px 0;">QTY</th>
                                            <th style="text-align: right; padding: 3px 0;">AMT</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($previewItems as $pItem): ?>
                                        <tr>
                                            <td style="text-align: left; padding: 4px 0;"><?= htmlspecialchars($pItem['title']) ?></td>
                                            <td style="text-align: center;"><?= $pItem['qty'] ?></td>
                                            <td style="text-align: right;">₹<?= number_format($pItem['total'], 2) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>

                                <div style="border-top: 1px dashed #A1A1AA; padding-top: 6px; margin-bottom: 10px; font-size: 11px;">
                                    <div style="display: flex; justify-content: space-between; font-weight: 800; font-size: 13.5px; color: #FF5C6A;">
                                        <span>TOTAL:</span>
                                        <span>₹<?= number_format($previewGrandTotal, 2) ?></span>
                                    </div>
                                    <div style="font-size: 10px; color: #D4D4D8; text-align: right;">PAID VIA: UPI / STORE POS</div>
                                </div>

                                <div style="text-align: center; font-size: 10px; color: #A1A1AA; border-top: 1px dashed #A1A1AA; padding-top: 8px;">
                                    <?= htmlspecialchars($recFooterNote) ?><br>
                                    Keep this slip for order pickup or return.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>

            <!-- TAB 3: COMPANY INFORMATION WORKSPACE (OPTIONAL GST & SIGNATURE UPLOAD) -->
            <?php elseif ($currentTab === 'company'): ?>
                <div style="background: #0A0A0D; border: 1px solid rgba(255, 255, 255, 0.11); border-radius: 16px; padding: 28px; box-shadow: 0 1px 3px rgba(0,0,0,0.02); max-width: 920px; margin: 0 auto 32px auto;">
                    <div style="border-bottom: 1px solid rgba(255, 255, 255, 0.11); padding-bottom: 16px; margin-bottom: 24px;">
                        <h2 style="font-size: 20px; font-weight: 700; color: #FFFFFF; margin: 0 0 4px 0;">
                            Company Information &amp; Legal Identity
                        </h2>
                        <p style="font-size: 13px; color: #A1A1AA; margin: 0;">
                            Configure legal company details, tax identifiers, and registered contacts appearing on all customer invoices and receipts.
                        </p>
                    </div>

                    <form method="POST" action="templates.php?tab=company" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="save_company_info">

                        <!-- Business Identity -->
                        <h3 class="form-section-title">
                            <span>🏢</span> Business Identity
                        </h3>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                            <div>
                                <label style="display: block; font-size: 12.5px; font-weight: 600; color: #D4D4D8; margin-bottom: 6px;">Legal Entity Name *</label>
                                <input type="text" name="company_name" value="<?= htmlspecialchars($invTpl['company_name']) ?>" required class="form-control" style="border-radius: 8px;">
                            </div>
                            <div>
                                <label style="display: block; font-size: 12.5px; font-weight: 600; color: #D4D4D8; margin-bottom: 6px;">Brand / Trading Name *</label>
                                <input type="text" name="brand_name" value="<?= htmlspecialchars($invTpl['brand_name']) ?>" required class="form-control" style="border-radius: 8px;">
                            </div>
                        </div>

                        <!-- GST Configuration (Optional Support) -->
                        <div style="background: #141418; border: 1.5px solid rgba(255, 255, 255, 0.12); border-radius: 12px; padding: 18px; margin-bottom: 20px;">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                                <div>
                                    <div style="font-size: 13.5px; font-weight: 700; color: #FFFFFF;">Goods &amp; Services Tax (GST) Status</div>
                                    <div style="font-size: 12px; color: #A1A1AA;">Some small businesses or composition schemes do not require GST. Toggle based on your business status.</div>
                                </div>
                                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-size: 13px; font-weight: 700; color: #FF5C6A;">
                                    <input type="checkbox" name="has_gst" id="chkHasGst" value="1" <?= !empty($invTpl['has_gst']) ? 'checked' : '' ?> onchange="window.toggleGstField(this.checked)" style="accent-color: #FF5C6A; width: 17px; height: 17px;">
                                    <span>GST Registered</span>
                                </label>
                            </div>

                            <div id="gstInputContainer" style="display: <?= !empty($invTpl['has_gst']) ? 'block' : 'none' ?>;">
                                <label style="display: block; font-size: 12.5px; font-weight: 600; color: #D4D4D8; margin-bottom: 6px;">GSTIN / Tax ID Number (Optional)</label>
                                <input type="text" name="tax_id" id="inpTaxId" value="<?= htmlspecialchars($invTpl['tax_id'] ?? '') ?>" placeholder="e.g. GSTIN: 29ABCDE1234F1Z5" class="form-control" style="border-radius: 8px; font-family: monospace;">
                                <small style="font-size: 11px; color: #A1A1AA;">When enabled, GSTIN and line-item tax breakdowns appear on formal invoices.</small>
                            </div>
                            <div id="noGstMessage" style="display: <?= empty($invTpl['has_gst']) ? 'block' : 'none' ?>; font-size: 12px; color: #FF5C6A; background: rgba(229, 9, 25, 0.14); padding: 8px 12px; border-radius: 6px;">
                                ✓ <strong>Non-GST Mode Active:</strong> Invoices will be issued as clean Bill of Supply / Invoices without GST breakdown.
                            </div>
                        </div>

                        <!-- Brand Logo Configuration -->
                        <div style="background: #08080A; border: 1px solid rgba(255, 255, 255, 0.11); border-radius: 12px; padding: 18px; margin-bottom: 24px;">
                            <div style="font-weight: 700; font-size: 13.5px; color: #FFFFFF; margin-bottom: 10px;">Company Brand Logo</div>
                            <div style="display: flex; gap: 20px; align-items: center; flex-wrap: wrap;">
                                <div style="background: #0A0A0D; border: 1px solid rgba(255, 255, 255, 0.11); border-radius: 8px; padding: 10px 18px; height: 60px; display: flex; align-items: center; justify-content: center;">
                                    <img src="../<?= htmlspecialchars($invTpl['logo_url']) ?>" alt="Logo" style="max-height: 44px; max-width: 140px; object-fit: contain;">
                                </div>
                                <div style="flex: 1;">
                                    <label style="font-size: 12px; font-weight: 600; color: #D4D4D8; display: block; margin-bottom: 4px;">Upload New Logo (PNG, SVG, WEBP &bull; Max 3MB)</label>
                                    <input type="file" name="company_logo_file" accept="image/*" class="form-control" style="font-size: 12px; padding: 6px 10px;">
                                </div>
                            </div>
                        </div>

                        <!-- Contact Information -->
                        <h3 class="form-section-title">
                            <span>📍</span> Contact &amp; Registered Location
                        </h3>
                        <div style="margin-bottom: 16px;">
                            <label style="display: block; font-size: 12.5px; font-weight: 600; color: #D4D4D8; margin-bottom: 6px;">Registered Office Address</label>
                            <textarea name="company_address" rows="2" class="form-control" style="border-radius: 8px;"><?= htmlspecialchars($invTpl['company_address']) ?></textarea>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-bottom: 24px;">
                            <div>
                                <label style="display: block; font-size: 12.5px; font-weight: 600; color: #D4D4D8; margin-bottom: 6px;">Support Phone</label>
                                <input type="text" name="contact_phone" value="<?= htmlspecialchars($invTpl['contact_phone']) ?>" class="form-control" style="border-radius: 8px;">
                            </div>
                            <div>
                                <label style="display: block; font-size: 12.5px; font-weight: 600; color: #D4D4D8; margin-bottom: 6px;">Support Email</label>
                                <input type="email" name="contact_email" value="<?= htmlspecialchars($invTpl['contact_email']) ?>" class="form-control" style="border-radius: 8px;">
                            </div>
                            <div>
                                <label style="display: block; font-size: 12.5px; font-weight: 600; color: #D4D4D8; margin-bottom: 6px;">Official Website</label>
                                <input type="url" name="website_url" value="<?= htmlspecialchars($invTpl['website_url']) ?>" class="form-control" style="border-radius: 8px;">
                            </div>
                        </div>

                        <!-- Authorized Signatory & SIGNATURE UPLOAD -->
                        <h3 class="form-section-title">
                            <span>✍️</span> Authorized Signatory &amp; Digital Signature
                        </h3>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 18px;">
                            <div>
                                <label style="display: block; font-size: 12.5px; font-weight: 600; color: #D4D4D8; margin-bottom: 6px;">Signatory Full Name</label>
                                <input type="text" name="signatory_name" value="<?= htmlspecialchars($invTpl['signatory_name'] ?? 'Authorized Signatory') ?>" class="form-control" style="border-radius: 8px;">
                            </div>
                            <div>
                                <label style="display: block; font-size: 12.5px; font-weight: 600; color: #D4D4D8; margin-bottom: 6px;">Designation / Title</label>
                                <input type="text" name="signatory_title" value="<?= htmlspecialchars($invTpl['signatory_title'] ?? 'Compliance & Accounts Officer') ?>" class="form-control" style="border-radius: 8px;">
                            </div>
                        </div>

                        <!-- Digital Signature File Upload -->
                        <div style="background: #08080A; border: 1.5px solid rgba(255, 255, 255, 0.11); border-radius: 12px; padding: 18px; margin-bottom: 18px;">
                            <div style="font-weight: 700; font-size: 13.5px; color: #FFFFFF; margin-bottom: 4px;">Upload Authorized Signature Image (Optional)</div>
                            <p style="font-size: 12px; color: #A1A1AA; margin: 0 0 12px 0;">
                                Upload a scanned PNG with transparent background, JPG, or SVG to appear right above the signatory name on customer invoices.
                            </p>
                            
                            <div style="display: flex; gap: 20px; align-items: center; flex-wrap: wrap;">
                                <div style="background: #0A0A0D; border: 1px dashed rgba(255, 255, 255, 0.16); border-radius: 8px; padding: 8px 16px; height: 60px; min-width: 140px; display: flex; align-items: center; justify-content: center;">
                                    <?php if (!empty($signatureUrl)): ?>
                                        <img src="../<?= htmlspecialchars($signatureUrl) ?>" alt="Signature" id="companySigPreview" onerror="this.style.display='none';" style="max-height: 48px; max-width: 130px; object-fit: contain;">
                                    <?php else: ?>
                                        <img src="" alt="Signature Preview" id="companySigPreview" style="display: none; max-height: 48px; max-width: 130px; object-fit: contain;">
                                        <span id="noSigText" style="font-size: 11px; color: #A1A1AA; font-style: italic;">No Signature Uploaded</span>
                                    <?php endif; ?>
                                </div>
                                <div style="flex: 1;">
                                    <input type="file" name="signatory_file" accept="image/*" class="form-control" style="font-size: 12px; padding: 6px 10px;" onchange="window.previewCompanySignature(this)">
                                    <?php if (!empty($signatureUrl)): ?>
                                        <div style="margin-top: 6px;">
                                            <label style="font-size: 11.5px; color: #F87171; cursor: pointer; display: inline-flex; align-items: center; gap: 4px;">
                                                <input type="checkbox" name="remove_signature" value="1">
                                                <span>Remove current signature</span>
                                            </label>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 24px;">
                            <input type="checkbox" id="chkShowSig" name="show_signatory" value="1" <?= !empty($invTpl['show_signatory']) ? 'checked' : '' ?> style="accent-color: #FF5C6A; width: 16px; height: 16px;">
                            <label for="chkShowSig" style="font-size: 13px; font-weight: 600; color: #FFFFFF; cursor: pointer;">
                                Display Authorized Signatory block on formal invoices
                            </label>
                        </div>

                        <div style="display: flex; justify-content: flex-end;">
                            <button type="submit" class="btn-action" style="background: var(--brand-forest); color: #FFF; padding: 11px 26px; border-radius: 8px; font-weight: 700;">
                                💾 Save Company Information
                            </button>
                        </div>
                    </form>
                </div>

            <!-- TAB 4: DOCUMENT PREFERENCES WORKSPACE -->
            <?php elseif ($currentTab === 'preferences'): ?>
                <div style="background: #0A0A0D; border: 1px solid rgba(255, 255, 255, 0.11); border-radius: 16px; padding: 28px; box-shadow: 0 1px 3px rgba(0,0,0,0.02); max-width: 920px; margin: 0 auto 32px auto;">
                    <div style="border-bottom: 1px solid rgba(255, 255, 255, 0.11); padding-bottom: 16px; margin-bottom: 24px;">
                        <h2 style="font-size: 20px; font-weight: 700; color: #FFFFFF; margin: 0 0 4px 0;">
                            Document Preferences &amp; Numbering
                        </h2>
                        <p style="font-size: 13px; color: #A1A1AA; margin: 0;">
                            Control sequential numbering schemes, paper sizes, and default document formats across your store.
                        </p>
                    </div>

                    <form method="POST" action="templates.php?tab=preferences">
                        <input type="hidden" name="action" value="save_preferences">

                        <h3 class="form-section-title">
                            <span>🔢</span> Numbering Configuration
                        </h3>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                            <div>
                                <label style="display: block; font-size: 12.5px; font-weight: 600; color: #D4D4D8; margin-bottom: 6px;">Invoice Prefix</label>
                                <input type="text" name="invoice_prefix" value="<?= htmlspecialchars($invTpl['invoice_prefix']) ?>" class="form-control" style="border-radius: 8px; font-family: monospace; font-weight: 600;">
                                <small style="color: #A1A1AA; font-size: 11px;">Example output: <strong><?= htmlspecialchars($invTpl['invoice_prefix']) ?>-2026-001245</strong></small>
                            </div>
                            <div>
                                <label style="display: block; font-size: 12.5px; font-weight: 600; color: #D4D4D8; margin-bottom: 6px;">Receipt Slip Prefix</label>
                                <input type="text" name="receipt_prefix" value="<?= htmlspecialchars($recTpl['invoice_prefix']) ?>" class="form-control" style="border-radius: 8px; font-family: monospace; font-weight: 600;">
                                <small style="color: #A1A1AA; font-size: 11px;">Example output: <strong><?= htmlspecialchars($recTpl['invoice_prefix']) ?>-2026-00084</strong></small>
                            </div>
                        </div>

                        <h3 class="form-section-title">
                            <span>📐</span> Formatting &amp; Dimensions
                        </h3>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                            <div>
                                <label style="display: block; font-size: 12.5px; font-weight: 600; color: #D4D4D8; margin-bottom: 6px;">Default Invoice Paper Size</label>
                                <select name="default_paper_size" class="form-control" style="border-radius: 8px;">
                                    <option value="A4" selected>A4 (210 × 297 mm) &mdash; Standard International</option>
                                    <option value="LETTER">US Letter (8.5 × 11 in)</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; font-size: 12.5px; font-weight: 600; color: #D4D4D8; margin-bottom: 6px;">Default Thermal Receipt Width</label>
                                <select name="default_receipt_width" class="form-control" style="border-radius: 8px;">
                                    <option value="80mm" <?= (($recTpl['receipt_width'] ?? '80mm') === '80mm') ? 'selected' : '' ?>>80mm (3-Inch POS Counter Roll)</option>
                                    <option value="58mm" <?= (($recTpl['receipt_width'] ?? '') === '58mm') ? 'selected' : '' ?>>58mm (2-Inch Mini Thermal Printer)</option>
                                </select>
                            </div>
                        </div>

                        <h3 class="form-section-title">
                            <span>⭐</span> Default Active Presets
                        </h3>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 24px;">
                            <div>
                                <label style="display: block; font-size: 12.5px; font-weight: 600; color: #D4D4D8; margin-bottom: 6px;">Default Invoice Preset</label>
                                <select name="default_invoice_theme" class="form-control" style="border-radius: 8px;">
                                    <?php foreach ($invoicePresets as $k => $p): ?>
                                        <option value="<?= $k ?>" <?= ($invTpl['theme_style'] === $k) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($p['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; font-size: 12.5px; font-weight: 600; color: #D4D4D8; margin-bottom: 6px;">Default Receipt Preset</label>
                                <select name="default_receipt_theme" class="form-control" style="border-radius: 8px;">
                                    <?php foreach ($receiptPresets as $k => $p): ?>
                                        <option value="<?= $k ?>" <?= (($recTpl['theme_style'] ?? 'thermal_standard') === $k) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($p['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div style="display: flex; justify-content: flex-end;">
                            <button type="submit" class="btn-action" style="background: var(--brand-forest); color: #FFF; padding: 11px 26px; border-radius: 8px; font-weight: 700;">
                                💾 Save Preferences
                            </button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Bottom Value Proposition Strip Matching Mockup -->
            <div class="value-props-strip">
                <div class="value-prop-card">
                    <div class="value-prop-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </div>
                    <div>
                        <div style="font-weight: 700; font-size: 13.5px; color: #FFFFFF;">Custom Branding</div>
                        <div style="font-size: 12px; color: #A1A1AA;">Add your logo, colors and business details</div>
                    </div>
                </div>

                <div class="value-prop-card">
                    <div class="value-prop-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="18" height="18" rx="2"></rect>
                            <line x1="3" y1="9" x2="21" y2="9"></line>
                            <line x1="9" y1="21" x2="9" y2="9"></line>
                        </svg>
                    </div>
                    <div>
                        <div style="font-weight: 700; font-size: 13.5px; color: #FFFFFF;">Flexible Layouts</div>
                        <div style="font-size: 12px; color: #A1A1AA;">Choose from professional templates</div>
                    </div>
                </div>

                <div class="value-prop-card">
                    <div class="value-prop-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="4" y="2" width="16" height="20" rx="2"></rect>
                            <line x1="8" y1="6" x2="16" y2="6"></line>
                            <line x1="8" y1="10" x2="16" y2="10"></line>
                        </svg>
                    </div>
                    <div>
                        <div style="font-weight: 700; font-size: 13.5px; color: #FFFFFF;">Multi-Format Support</div>
                        <div style="font-size: 12px; color: #A1A1AA;">A4, Thermal (58mm / 80mm) and more</div>
                    </div>
                </div>

                <div class="value-prop-card">
                    <div class="value-prop-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                        </svg>
                    </div>
                    <div>
                        <div style="font-weight: 700; font-size: 13.5px; color: #FFFFFF;">Auto Numbering</div>
                        <div style="font-size: 12px; color: #A1A1AA;">Custom prefixes and sequence control</div>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <!-- Hidden Forms to activate preset or toggle status via 1-click -->
    <form method="POST" action="templates.php?tab=<?= $currentTab ?>" id="setActivePresetForm" style="display: none;">
        <input type="hidden" name="action" value="set_active_preset">
        <input type="hidden" name="doc_type" id="postDocType" value="<?= $currentDoc ?>">
        <input type="hidden" name="preset" id="postPresetId" value="">
    </form>

    <form method="POST" action="templates.php?tab=<?= $currentTab ?>" id="toggleStatusForm" style="display: none;">
        <input type="hidden" name="action" value="toggle_preset_status">
        <input type="hidden" name="doc_type" id="toggleDocType" value="<?= $currentDoc ?>">
        <input type="hidden" name="preset" id="togglePresetId" value="">
    </form>

    <!-- Interactive Template Editor Split-Screen Modal -->
    <div class="editor-modal-backdrop" id="templateEditorModal">
        <div class="editor-modal-card">
            <div class="editor-modal-header">
                <div>
                    <h3 style="font-size: 17px; font-weight: 700; color: #FFFFFF; margin: 0;" id="editorModalTitle">
                        Customize Template
                    </h3>
                    <p style="font-size: 12.5px; color: #A1A1AA; margin: 2px 0 0 0;">
                        Fine-tune typography, branding colors, header notes, digital signatures, and visible fields.
                    </p>
                </div>
                <button type="button" onclick="window.closeTemplateEditor()" style="background: none; border: none; font-size: 24px; color: #A1A1AA; cursor: pointer; line-height: 1;">&times;</button>
            </div>

            <form method="POST" action="templates.php?tab=<?= $currentTab ?>" enctype="multipart/form-data" id="editorMainForm" style="display: flex; flex-direction: column; flex: 1; overflow: hidden; margin: 0;">
                <input type="hidden" name="action" value="save_template">
                <input type="hidden" name="doc_type" id="editorDocType" value="<?= $currentDoc ?>">
                <input type="hidden" name="theme_style" id="editorThemeStyle" value="<?= htmlspecialchars($tpl['theme_style'] ?? 'classic_executive') ?>">

                <div class="editor-modal-body">
                    <!-- Left Config Settings -->
                    <div class="editor-controls-panel">
                        <h4 class="form-section-title">🎨 Branding &amp; Colors</h4>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                            <div>
                                <label style="font-size: 12px; font-weight: 600; color: #D4D4D8; display: block; margin-bottom: 4px;">Primary Brand Color</label>
                                <input type="color" name="primary_color" id="editorPrimaryColor" value="<?= htmlspecialchars($tpl['primary_color'] ?? '#E50919') ?>" class="form-control" style="height: 38px; padding: 3px;" oninput="window.syncEditorPreview()" onchange="window.syncEditorPreview()">
                            </div>
                            <div>
                                <label style="font-size: 12px; font-weight: 600; color: #D4D4D8; display: block; margin-bottom: 4px;">Accent Color</label>
                                <input type="color" name="accent_color" id="editorAccentColor" value="<?= htmlspecialchars($tpl['accent_color'] ?? '#FF5C6A') ?>" class="form-control" style="height: 38px; padding: 3px;" oninput="window.syncEditorPreview()" onchange="window.syncEditorPreview()">
                            </div>
                        </div>

                        <div style="margin-bottom: 14px;">
                            <label style="font-size: 12px; font-weight: 600; color: #D4D4D8; display: block; margin-bottom: 4px;">Header Title Text</label>
                            <input type="text" name="custom_header_title" id="editorHeaderTitle" value="<?= htmlspecialchars($tpl['custom_header_title'] ?: ($hasGst ? 'TAX INVOICE' : 'INVOICE')) ?>" class="form-control" oninput="window.syncEditorPreview()">
                        </div>

                        <h4 class="form-section-title">👁 Field Visibility</h4>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 16px; font-size: 12.5px;">
                            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; color: #D4D4D8;">
                                <input type="checkbox" name="show_logo" id="editorShowLogo" value="1" <?= !empty($tpl['show_logo']) ? 'checked' : '' ?> style="accent-color: #E50919;" onchange="window.syncEditorPreview()">
                                <span>Store Logo</span>
                            </label>
                            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; color: #D4D4D8;">
                                <input type="checkbox" name="show_tax_id" id="editorShowTax" value="1" <?= !empty($tpl['show_tax_id']) ? 'checked' : '' ?> style="accent-color: #E50919;" onchange="window.syncEditorPreview()">
                                <span>Tax / GST Details</span>
                            </label>
                            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; color: #D4D4D8;">
                                <input type="checkbox" name="show_carrier_info" id="editorShowCarrier" value="1" <?= !empty($tpl['show_carrier_info']) ? 'checked' : '' ?> style="accent-color: #E50919;" onchange="window.syncEditorPreview()">
                                <span>Courier &amp; Tracking</span>
                            </label>
                            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; color: #D4D4D8;">
                                <input type="checkbox" name="show_payment_method" id="editorShowPayment" value="1" <?= !empty($tpl['show_payment_method']) ? 'checked' : '' ?> style="accent-color: #E50919;" onchange="window.syncEditorPreview()">
                                <span>Payment Mode</span>
                            </label>
                            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; color: #D4D4D8;">
                                <input type="checkbox" name="show_terms_and_conditions" id="editorShowTerms" value="1" <?= !empty($tpl['show_terms_and_conditions']) ? 'checked' : '' ?> style="accent-color: #E50919;" onchange="window.syncEditorPreview()">
                                <span>Terms &amp; Notes</span>
                            </label>
                            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; color: #D4D4D8;">
                                <input type="checkbox" name="show_signatory" id="editorShowSignatory" value="1" <?= !empty($tpl['show_signatory']) ? 'checked' : '' ?> style="accent-color: #E50919;" onchange="window.syncEditorPreview()">
                                <span>Signatory Block</span>
                            </label>
                        </div>

                        <h4 class="form-section-title">✍️ Authorized Signature Image</h4>
                        <div style="margin-bottom: 14px;">
                            <label style="font-size: 12px; font-weight: 600; color: #D4D4D8; display: block; margin-bottom: 4px;">Upload Signature (PNG, SVG &bull; Optional)</label>
                            <input type="file" name="signature_file" accept="image/*" class="form-control" style="font-size: 12px;" onchange="window.previewModalSignature(this)">
                        </div>

                        <h4 class="form-section-title">📝 Footer &amp; Terms</h4>
                        <div style="margin-bottom: 12px;">
                            <label style="font-size: 12px; font-weight: 600; color: #D4D4D8; display: block; margin-bottom: 4px;">Footer Note</label>
                            <input type="text" name="custom_footer_note" id="editorFooterNote" value="<?= htmlspecialchars($tpl['custom_footer_note'] ?? 'Thank you for choosing ProBird Sports.') ?>" class="form-control" oninput="window.syncEditorPreview()">
                        </div>
                        <div>
                            <label style="font-size: 12px; font-weight: 600; color: #D4D4D8; display: block; margin-bottom: 4px;">Standard Terms &amp; Policies</label>
                            <textarea name="terms_text" id="editorTermsText" rows="3" class="form-control"><?= htmlspecialchars($tpl['terms_text'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <!-- Right Live Mini Preview in Modal -->
                    <div class="editor-preview-panel">
                        <div class="paper-document-card" style="width: 100%; max-width: 440px; font-size: 11px;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                                <div>
                                    <?php if (!empty($tpl['logo_url'])): ?>
                                        <img src="../<?= htmlspecialchars($tpl['logo_url']) ?>" alt="Logo" id="modalPreviewLogo" onerror="this.style.display='none';" style="<?= !empty($tpl['show_logo']) ? 'display: block;' : 'display: none;' ?> max-height: 26px; object-fit: contain; margin-bottom: 4px;">
                                    <?php endif; ?>
                                    <strong style="color: #FFFFFF; font-size: 16px;" id="modalPreviewBrand"><?= htmlspecialchars(!empty($tpl['brand_name']) ? $tpl['brand_name'] : 'ProBird Sports') ?>&reg;</strong>
                                    <div id="modalPreviewTaxRow" style="font-size: 9px; color: #FF5C6A; margin-top: 2px; <?= !empty($tpl['show_tax_id']) && !empty($tpl['tax_id']) ? 'display: block;' : 'display: none;' ?>"><?= htmlspecialchars($tpl['tax_id'] ?? '') ?></div>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-size: 13px; font-weight: 800; color: #FF5C6A;" id="modalPreviewTitle"><?= htmlspecialchars($invHeaderTitle) ?></div>
                                    <div style="color: #A1A1AA; font-size: 10px;"><?= htmlspecialchars($tpl['invoice_prefix'] ?? 'INV') ?>-2026-001245</div>
                                </div>
                            </div>
                            <div style="background: <?= htmlspecialchars($invPrimary) ?>; color: #FFF; padding: 5px 8px; font-size: 10px; font-weight: 700; margin-bottom: 8px; border-radius: 3px;" id="modalPreviewHeader">
                                Line Items &amp; Calculations
                            </div>
                            <div style="font-size: 10px; color: #D4D4D8; margin-bottom: 10px;">
                                <?php foreach ($previewItems as $pItem): ?>
                                    <div style="display: flex; justify-content: space-between; padding: 3px 0; border-bottom: 1px solid rgba(255,255,255,0.06);">
                                        <span><?= htmlspecialchars($pItem['title']) ?> &times; <?= $pItem['qty'] ?></span>
                                        <span>₹<?= number_format($pItem['total'], 2) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if ($hasGst): ?>
                            <div style="font-size: 9.5px; color: #A1A1AA; display: flex; justify-content: space-between; margin-bottom: 4px;">
                                <span>GST (5%)</span>
                                <span>₹<?= number_format($previewGstAmt, 2) ?></span>
                            </div>
                            <?php endif; ?>
                            <div style="border-top: 1px solid rgba(255, 255, 255, 0.14); padding-top: 6px; text-align: right; font-weight: 800; font-size: 12.5px; color: #FF5C6A;" id="modalPreviewTotal">
                                Total Amount: ₹<?= number_format($previewGrandTotal, 2) ?>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-top: 12px; padding-top: 8px; border-top: 1px solid rgba(255,255,255,0.08);">
                                <div id="modalPreviewFooter" style="font-size: 9px; color: #A1A1AA; max-width: 65%;"><?= htmlspecialchars($tpl['custom_footer_note'] ?? 'Thank you for choosing ProBird Sports.') ?></div>
                                <div id="modalPreviewSignatory" style="text-align: right; <?= !isset($tpl['show_signatory']) || !empty($tpl['show_signatory']) ? 'display: block;' : 'display: none;' ?>">
                                    <?php if (!empty($signatureUrl)): ?>
                                        <img src="../<?= htmlspecialchars($signatureUrl) ?>" id="modalPreviewSigImg" alt="Signature" onerror="this.style.display='none';" style="max-height: 28px; max-width: 90px; object-fit: contain; display: block; margin-left: auto;">
                                    <?php else: ?>
                                        <img src="" id="modalPreviewSigImg" alt="Signature" style="display: none; max-height: 28px; max-width: 90px; object-fit: contain; margin-left: auto;">
                                    <?php endif; ?>
                                    <div style="font-size: 9px; color: #FFFFFF; font-weight: 700; border-top: 1px dashed rgba(255,255,255,0.3); padding-top: 2px; margin-top: 4px;"><?= htmlspecialchars($tpl['signatory_name'] ?? 'Authorized Signatory') ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div style="padding: 14px 24px; border-top: 1px solid rgba(255, 255, 255, 0.11); background: #08080A; display: flex; justify-content: space-between; align-items: center;">
                    <button type="button" class="btn-card-action" onclick="window.closeTemplateEditor()">Cancel</button>
                    <button type="submit" class="btn-action" style="background: var(--brand-forest); color: #FFF; padding: 9px 22px; border-radius: 8px; font-weight: 700;">
                        💾 Save Template
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Document Preview & Direct Print Modal -->
    <div class="editor-modal-backdrop" id="documentPreviewModal">
        <div class="editor-modal-card" style="max-width: 820px;">
            <div class="editor-modal-header">
                <div>
                    <h3 style="font-size: 17px; font-weight: 700; color: #FFFFFF; margin: 0;">
                        Document Live Preview &amp; Export
                    </h3>
                    <p style="font-size: 12px; color: #A1A1AA; margin: 2px 0 0 0;">
                        Print or download high-fidelity PDF documents using real customer order data.
                    </p>
                </div>
                <button type="button" onclick="window.closeDocumentPreviewModal()" style="background: none; border: none; font-size: 24px; color: #A1A1AA; cursor: pointer;">&times;</button>
            </div>
            <div style="padding: 24px; text-align: center; background: #08080A;">
                <div style="display: flex; justify-content: center; gap: 14px; margin-bottom: 20px; flex-wrap: wrap;">
                    <a href="invoice.php?id=<?= urlencode($orderIdForPreview) ?>&preset=<?= urlencode($activeTheme) ?>" target="_blank" class="btn-create-template" style="text-decoration: none;">
                        <span>📄 View Full A4 Invoice (<?= htmlspecialchars($invoicePresets[$activeTheme]['name'] ?? 'Default') ?>)</span>
                    </a>
                    <a href="receipt.php?id=<?= urlencode($orderIdForPreview) ?>&preset=<?= urlencode($activeReceiptTheme) ?>" target="_blank" class="btn-header-store" style="text-decoration: none;">
                        <span>🧾 View POS Receipt (<?= htmlspecialchars($receiptPresets[$activeReceiptTheme]['name'] ?? 'Default') ?>)</span>
                    </a>
                </div>
                <div style="font-size: 12px; color: #A1A1AA;">
                    Documents open in a dedicated browser tab formatted with print stylesheets (Auto A4 and Thermal 58mm / 80mm).
                </div>
            </div>
        </div>
    </div>

    <!-- Client-Side Navigation, Filtering, and Activation Scripts -->
    <script>
    // 1. One-click Preset Selection & Activation
    window.selectPresetCard = function(docType, presetId) {
        document.getElementById('postDocType').value = docType;
        document.getElementById('postPresetId').value = presetId;
        document.getElementById('setActivePresetForm').submit();
    };

    window.setAsDefault = function(docType, presetId) {
        window.selectPresetCard(docType, presetId);
    };

    window.toggleStatusAction = function(docType, presetId) {
        document.getElementById('toggleDocType').value = docType;
        document.getElementById('togglePresetId').value = presetId;
        document.getElementById('toggleStatusForm').submit();
    };

    // 2. GST Field Toggle in Company Info
    window.toggleGstField = function(isRegistered) {
        const inpBox = document.getElementById('gstInputContainer');
        const noGstMsg = document.getElementById('noGstMessage');
        if (inpBox) inpBox.style.display = isRegistered ? 'block' : 'none';
        if (noGstMsg) noGstMsg.style.display = isRegistered ? 'none' : 'block';
    };

    const PRESET_LABELS = {
        classic_executive: 'Classic Executive',
        botanical_luxury: 'ProBird Signature',
        modern_minimal: 'Modern Minimalist',
        b2b_wholesale: 'B2B Wholesale Hub',
        thermal_standard: 'Standard Receipt',
        thermal_compact: 'Compact Receipt',
        thermal_58mm: 'Thermal Receipt 58mm',
        thermal_80mm: 'Thermal Receipt 80mm'
    };

    // 3. Combined Search + Status Filter with Empty State
    window.applyTemplateFilters = function() {
        const q = (document.getElementById('tplSearchInput')?.value || '').toLowerCase().trim();
        const statusEl = document.getElementById('tplStatusFilter');
        const status = statusEl ? statusEl.value : 'ALL';
        const cards = document.querySelectorAll('.template-preset-card');
        let visibleCount = 0;

        cards.forEach(card => {
            const title = card.querySelector('.preset-title')?.textContent.toLowerCase() || '';
            const desc = card.querySelector('.preset-desc')?.textContent.toLowerCase() || '';
            const st = card.getAttribute('data-status') || 'ACTIVE';
            const matchesSearch = !q || title.includes(q) || desc.includes(q);
            const matchesStatus = (status === 'ALL' || st === status);
            const visible = matchesSearch && matchesStatus;
            card.style.display = visible ? 'flex' : 'none';
            if (visible) visibleCount++;
        });

        const emptyEl = document.getElementById('tplEmptyState');
        if (emptyEl) {
            emptyEl.style.display = (cards.length > 0 && visibleCount === 0) ? 'block' : 'none';
        }
    };

    window.resetTemplateFilters = function() {
        const searchEl = document.getElementById('tplSearchInput');
        const statusEl = document.getElementById('tplStatusFilter');
        if (searchEl) searchEl.value = '';
        if (statusEl) statusEl.value = 'ALL';
        window.applyTemplateFilters();
    };

    window.filterTemplateCards = window.applyTemplateFilters;
    window.filterTemplateStatus = window.applyTemplateFilters;

    // 5. Modal & Upload Helpers
    window.openTemplateEditor = function(docType, presetId) {
        document.getElementById('editorDocType').value = docType;
        if (presetId) {
            document.getElementById('editorThemeStyle').value = presetId;
            const friendly = PRESET_LABELS[presetId] || presetId.replace(/_/g, ' ').toUpperCase();
            document.getElementById('editorModalTitle').textContent = 'Customize ' + friendly;
        }
        window.syncEditorPreview();
        document.getElementById('templateEditorModal').style.display = 'flex';
    };

    window.closeTemplateEditor = function() {
        document.getElementById('templateEditorModal').style.display = 'none';
    };

    window.openDocumentPreviewModal = function() {
        document.getElementById('documentPreviewModal').style.display = 'flex';
    };

    window.closeDocumentPreviewModal = function() {
        document.getElementById('documentPreviewModal').style.display = 'none';
    };

    window.openFullscreenPreview = function(docType, presetId) {
        const file = (docType === 'receipt') ? 'receipt.php' : 'invoice.php';
        const qs = presetId ? ('&preset=' + encodeURIComponent(presetId)) : '';
        window.open(file + '?id=<?= urlencode($orderIdForPreview) ?>' + qs, '_blank');
    };

    window.previewSpecificPreset = function(presetId) {
        window.location.href = 'templates.php?tab=invoice&preview=' + encodeURIComponent(presetId);
    };

    window.previewReceiptPreset = function(presetId) {
        window.location.href = 'templates.php?tab=receipt&preview=' + encodeURIComponent(presetId);
    };

    window.setReceiptWidth = function(width) {
        const canvas = document.getElementById('mainReceiptPreviewCanvas');
        if (canvas) {
            canvas.style.maxWidth = (width === '58mm') ? '240px' : '320px';
        }
        const b58 = document.getElementById('recWidth58Btn');
        const b80 = document.getElementById('recWidth80Btn');
        if (b58 && b80) {
            b58.style.borderColor = (width === '58mm') ? '#E50919' : 'rgba(255, 255, 255, 0.11)';
            b58.style.color = (width === '58mm') ? '#FF5C6A' : '#D4D4D8';
            b58.style.fontWeight = (width === '58mm') ? '700' : '600';
            b80.style.borderColor = (width === '80mm') ? '#E50919' : 'rgba(255, 255, 255, 0.11)';
            b80.style.color = (width === '80mm') ? '#FF5C6A' : '#D4D4D8';
            b80.style.fontWeight = (width === '80mm') ? '700' : '600';
        }
    };

    // Sync live editor changes to mini preview in modal
    window.syncEditorPreview = function() {
        const title = document.getElementById('editorHeaderTitle')?.value;
        const color = document.getElementById('editorPrimaryColor')?.value;
        const footer = document.getElementById('editorFooterNote')?.value;
        const showLogo = document.getElementById('editorShowLogo')?.checked;
        const showTax = document.getElementById('editorShowTax')?.checked;
        const showSig = document.getElementById('editorShowSignatory')?.checked;

        const titleEl = document.getElementById('modalPreviewTitle');
        const headerEl = document.getElementById('modalPreviewHeader');
        const totalEl = document.getElementById('modalPreviewTotal');
        const footerEl = document.getElementById('modalPreviewFooter');
        const logoEl = document.getElementById('modalPreviewLogo');
        const taxEl = document.getElementById('modalPreviewTaxRow');
        const sigEl = document.getElementById('modalPreviewSignatory');

        if (title !== undefined && titleEl) titleEl.textContent = title || 'INVOICE';
        if (footer !== undefined && footerEl) footerEl.textContent = footer;
        if (color) {
            if (headerEl) headerEl.style.background = color;
            if (titleEl) titleEl.style.color = color;
            if (totalEl) totalEl.style.color = color;
        }
        if (logoEl && showLogo !== undefined) logoEl.style.display = showLogo ? 'block' : 'none';
        if (taxEl && showTax !== undefined) taxEl.style.display = showTax ? 'block' : 'none';
        if (sigEl && showSig !== undefined) sigEl.style.display = showSig ? 'block' : 'none';
    };

    window.previewCompanySignature = function(input) {
        if (!input?.files?.[0]) return;
        const reader = new FileReader();
        reader.onload = function(ev) {
            const img = document.getElementById('companySigPreview');
            const noTxt = document.getElementById('noSigText');
            if (img) {
                img.src = ev.target.result;
                img.style.display = 'block';
            }
            if (noTxt) noTxt.style.display = 'none';
        };
        reader.readAsDataURL(input.files[0]);
    };

    window.previewModalSignature = function(input) {
        if (!input?.files?.[0]) return;
        const reader = new FileReader();
        reader.onload = function(ev) {
            const img = document.getElementById('modalPreviewSigImg');
            if (img) {
                img.src = ev.target.result;
                img.style.display = 'block';
            }
        };
        reader.readAsDataURL(input.files[0]);
    };

    window.toggleCardMenu = function(btn, e) {
        e.stopPropagation();
        const menu = btn.nextElementSibling;
        if (menu) {
            const isShown = menu.style.display === 'block';
            document.querySelectorAll('.card-dropdown-menu').forEach(m => m.style.display = 'none');
            menu.style.display = isShown ? 'none' : 'block';
        }
    };

    document.addEventListener('click', function() {
        document.querySelectorAll('.card-dropdown-menu').forEach(m => m.style.display = 'none');
    });
    </script>
</body>
</html>
