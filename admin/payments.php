<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use Nutronyx\Database;
use Nutronyx\Context;
use Nutronyx\Services\AuthService;
use Nutronyx\Services\CashfreePaymentService;
use Nutronyx\Services\ShippingService;

AuthService::requireAuth();

// Check logged in user authority
$currentUser = AuthService::user();
$currentUserRole = strtoupper($currentUser['role'] ?? 'STORE_MANAGER');
$isSuperAdmin = ($currentUserRole === 'SUPER_ADMIN');

// Strictly block Store Manager or non-super-admin from mutating payments / API credentials or calling AJAX
if (!$isSuperAdmin && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' || isset($_GET['ajax']))) {
    http_response_code(403);
    die('Access Denied: Store Manager is not permitted to access or modify Payment Gateway configurations. Please contact the Super Admin.');
}

// -------------------------------------------------------------------------
// AJAX Handlers for Cashfree Payment Gateway & Cashfree HERE
// -------------------------------------------------------------------------
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json; charset=utf-8');
    $ajaxAction = $_GET['ajax'];

    if ($ajaxAction === 'cashfree_test_connection') {
        $appId = $_POST['app_id'] ?? $_GET['app_id'] ?? '';
        $secretKey = $_POST['secret_key'] ?? $_GET['secret_key'] ?? '';
        $env = $_POST['environment'] ?? $_GET['environment'] ?? 'SANDBOX';
        $res = CashfreePaymentService::testConnection($appId, $secretKey, $env);
        echo json_encode($res);
        exit;
    }

    if ($ajaxAction === 'cashfree_create_test_order') {
        $amount = (float)($_POST['amount'] ?? $_GET['amount'] ?? 1499.00);
        $method = $_POST['method'] ?? $_GET['method'] ?? 'UPI';
        $bankCode = $_POST['bank_code'] ?? $_GET['bank_code'] ?? null;
        $isMcp = !empty($_POST['is_mcp']) || !empty($_GET['is_mcp']);

        $res = CashfreePaymentService::createOrder([
            'order_amount' => $amount,
            'payment_method' => $method,
            'bank_code' => $bankCode,
            'is_mcp' => $isMcp,
            'customer_details' => [
                'customer_id' => 'cust_' . rand(1000, 9999),
                'customer_name' => 'ProBird Sports Shopper',
                'customer_phone' => '9876543210',
                'customer_email' => 'shopper@probirdsports.com'
            ]
        ]);
        echo json_encode($res);
        exit;
    }

    if ($ajaxAction === 'toggle_cod') {
        $payload = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($payload)) {
            $payload = $_POST;
        }
        $enabled = !empty($payload['enable_cod']);
        $codChargePaise = null;
        if (isset($payload['cod_charge_rupees']) && $payload['cod_charge_rupees'] !== '') {
            $codChargePaise = max(0, (int)round((float)$payload['cod_charge_rupees'] * 100));
        }

        $saved = CashfreePaymentService::setCodConfig(Context::getWebsiteId(), $enabled, $codChargePaise);
        $updatedShip = ShippingService::getSettings();
        echo json_encode([
            'success' => $saved,
            'enable_cod' => $enabled,
            'cod_charge_rupees' => round(((int)($updatedShip['cod_charge_amount'] ?? 0)) / 100, 2),
            'message' => $saved
                ? ('Cash on Delivery (COD) ' . ($enabled ? 'activated' : 'deactivated') . '.')
                : 'Failed to update Cash on Delivery settings.'
        ]);
        exit;
    }
}

$activePage = 'payments';
$activeWebsite = Context::getWebsite();
$notice = '';
$error = '';

// Handle Direct POST to Save Cashfree Credentials
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_cashfree_credentials') {
    $cfgData = [
        'app_id' => trim($_POST['app_id'] ?? ''),
        'secret_key' => trim($_POST['secret_key'] ?? ''),
        'environment' => $_POST['environment'] ?? 'SANDBOX',
        'webhook_secret' => trim($_POST['webhook_secret'] ?? ''),
        'webhook_url' => trim($_POST['webhook_url'] ?? 'https://probirdsports.com/api/v2/webhooks/cashfree'),
        'enable_upi' => isset($_POST['enable_upi']),
        'enable_cards' => isset($_POST['enable_cards']),
        'enable_netbanking' => isset($_POST['enable_netbanking']),
        'enable_mcp_apps' => isset($_POST['enable_mcp_apps']),
        'status' => 'CONNECTED'
    ];

    if (!empty($cfgData['app_id']) && !empty($cfgData['secret_key'])) {
        if (CashfreePaymentService::saveConfig(Context::getWebsiteId(), $cfgData)) {
            $testRes = CashfreePaymentService::testConnection($cfgData['app_id'], $cfgData['secret_key'], $cfgData['environment']);
            if ($testRes['success']) {
                $notice = "Cashfree API credentials saved successfully! Connection verified with Cashfree {$cfgData['environment']}.";
            } else {
                $notice = "Credentials saved. Gateway notice: " . htmlspecialchars($testRes['message']);
            }
        } else {
            $error = "Failed to save Cashfree API credentials.";
        }
    } else {
        $error = "Please fill in both Cashfree App ID and Secret Key.";
    }
}

// Handle Direct POST fallback for COD Settings
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_cod_settings') {
    $codEnabledPost = !empty($_POST['enable_cod']);
    $codChargeRupeesPost = max(0, (float)($_POST['cod_charge_rupees'] ?? 0));
    $codChargePaisePost = (int)round($codChargeRupeesPost * 100);
    if (CashfreePaymentService::setCodConfig(Context::getWebsiteId(), $codEnabledPost, $codChargePaisePost)) {
        $notice = 'Cash on Delivery (COD) ' . ($codEnabledPost ? 'activated' : 'deactivated') . ' successfully!';
    } else {
        $error = 'Failed to update Cash on Delivery settings.';
    }
}

$cfConfig = CashfreePaymentService::getConfig();
$shippingSettings = ShippingService::getSettings();
$codEnabled = !empty($cfConfig['enable_cod']);
$codChargeRupees = (int)round(((int)($shippingSettings['cod_charge_amount'] ?? 0)) / 100);
$fromDate = trim((string)($_GET['from_date'] ?? ''));
$toDate = trim((string)($_GET['to_date'] ?? ''));
$txStatus = strtoupper(trim((string)($_GET['tx_status'] ?? 'ALL')));
$hasTxFilter = ($fromDate !== '' || $toDate !== '' || $txStatus !== 'ALL');
$txFilterError = '';

if ($fromDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
    $txFilterError = 'Invalid From Date format.';
} elseif ($toDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
    $txFilterError = 'Invalid To Date format.';
} elseif ($fromDate !== '' && $toDate !== '' && $fromDate > $toDate) {
    $txFilterError = 'From Date cannot be later than To Date. Please select a valid date range.';
}

$transactions = $txFilterError !== ''
    ? []
    : CashfreePaymentService::getTransactions(
        Context::getWebsiteId(),
        $hasTxFilter ? 100 : 15,
        $fromDate ?: null,
        $toDate ?: null,
        $txStatus !== 'ALL' ? $txStatus : null
    );
$isSandbox = ($cfConfig['environment'] ?? 'SANDBOX') === 'SANDBOX';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cashfree Payment Gateway Integration &mdash; ProBird Sports Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css?v=20261209_pb">
    <style>
        :root {
            --admin-forest: #E50919;
            --admin-sage: #E50919;
            --cf-purple: #A78BFA;
            --cf-purple-light: #F5F3FF;
            --card-border: rgba(255, 255, 255, 0.11);
        }

        body.admin-body {
            background-color: #08080A !important;
            color: #FFFFFF;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            margin: 0;
            padding: 0;
        }

        .hero-banner {
            background: linear-gradient(135deg, #0A0A0D 0%, #14080A 55%, rgba(229, 9, 25, 0.16) 100%);
            border: 1px solid rgba(229, 9, 25, 0.35);
            border-radius: 16px;
            padding: 22px 28px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
            box-shadow: 0 8px 28px rgba(0, 0, 0, 0.45);
        }

        .hero-left {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .brand-badge {
            width: 52px;
            height: 52px;
            border-radius: 12px;
            background: #E50919;
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 22px;
            box-shadow: 0 4px 16px rgba(229, 9, 25, 0.35);
        }

        .status-pill-connected {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: rgba(229, 9, 25, 0.14);
            color: #FF5C6A;
            border: 1px solid rgba(229, 9, 25, 0.36);
            border-radius: 9999px;
            padding: 5px 14px;
            font-size: 12.5px;
            font-weight: 700;
        }

        .status-pill-connected .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #22C55E;
            box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.2);
        }

        .cod-switch {
            position: relative;
            display: inline-block;
            width: 48px;
            height: 26px;
            flex-shrink: 0;
        }
        .cod-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .cod-slider {
            position: absolute;
            cursor: pointer;
            inset: 0;
            background-color: #27272A;
            border: 1px solid rgba(255, 255, 255, 0.14);
            transition: 0.25s;
            border-radius: 9999px;
        }
        .cod-slider::before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: #FFFFFF;
            transition: 0.25s;
            border-radius: 50%;
        }
        .cod-switch input:checked + .cod-slider {
            background-color: #22C55E;
            border-color: #22C55E;
        }
        .cod-switch input:checked + .cod-slider::before {
            transform: translateX(22px);
        }

        .white-card {
            background: #0A0A0D;
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 24px 26px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
            margin-bottom: 22px;
        }

        .form-standard-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #D4D4D8;
            margin-bottom: 7px;
        }

        .form-standard-input {
            width: 100%;
            box-sizing: border-box;
            background: #08080A;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 13.5px;
            color: #FFFFFF;
            font-family: inherit;
            outline: none;
            transition: all 0.2s;
        }
        .form-standard-input:focus {
            background: #0A0A0D;
            border-color: #A78BFA;
            box-shadow: 0 0 0 3px rgba(109, 40, 217, 0.1);
        }

        .input-with-icon {
            position: relative;
            display: flex;
            align-items: center;
        }
        .input-with-icon input {
            width: 100%;
            box-sizing: border-box;
            background: #08080A;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 8px;
            padding: 10px 44px 10px 14px;
            font-size: 13.5px;
            color: #FFFFFF;
            font-family: inherit;
            outline: none;
            transition: all 0.2s;
        }
        .input-with-icon input:focus {
            background: #0A0A0D;
            border-color: #A78BFA;
            box-shadow: 0 0 0 3px rgba(109, 40, 217, 0.1);
        }
        .input-icon-btn {
            position: absolute;
            right: 8px;
            background: none;
            border: none;
            cursor: pointer;
            padding: 6px;
            color: #A1A1AA;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            transition: all 0.15s;
        }
        .input-icon-btn:hover {
            color: #FFFFFF;
            background: #141418;
        }

        .btn-save-changes {
            width: 100%;
            background: #E50919;
            color: #FFFFFF;
            border: none;
            border-radius: 8px;
            padding: 12px 18px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.2s;
            margin-top: 10px;
        }
        .btn-save-changes:hover {
            background: #0E2B1A;
            transform: translateY(-1px);
        }

        .btn-test-action {
            background: #0A0A0D;
            color: #A78BFA;
            border: 1px solid #DDD6FE;
            border-radius: 8px;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
        }
        .btn-test-action:hover {
            background: #F5F3FF;
            border-color: #C4B5FD;
        }

        .env-radio-group {
            display: flex;
            gap: 14px;
            background: #08080A;
            border: 1px solid rgba(255, 255, 255, 0.11);
            padding: 8px 14px;
            border-radius: 8px;
        }
        .env-radio-option {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            color: #D4D4D8;
        }

        .sim-tab-bar {
            display: flex;
            border-bottom: 1px solid rgba(255, 255, 255, 0.11);
            margin-bottom: 16px;
            gap: 4px;
        }
        .sim-tab-btn {
            background: none;
            border: none;
            padding: 8px 14px;
            font-size: 12.5px;
            font-weight: 600;
            color: #A1A1AA;
            cursor: pointer;
            border-bottom: 2px solid transparent;
            margin-bottom: -1px;
            transition: all 0.2s;
        }
        .sim-tab-btn.active {
            color: #A78BFA;
            border-bottom-color: #A78BFA;
        }

        .bank-badge-btn {
            background: #08080A;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 12px;
            font-weight: 600;
            color: #D4D4D8;
            cursor: pointer;
            text-align: center;
            transition: all 0.15s;
        }
        .bank-badge-btn:hover {
            border-color: #A78BFA;
            background: #F5F3FF;
            color: #A78BFA;
        }

        /* Store Manager Locked & Translucent Mode */
        .gov-content-locked {
            filter: blur(5px);
            opacity: 0.35;
            pointer-events: none;
            user-select: none;
            -webkit-user-select: none;
        }
        .gov-lock-screen-overlay {
            position: absolute;
            inset: 0;
            z-index: 40;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            background: rgba(249, 250, 251, 0.65);
            padding: 90px 24px 24px;
        }
        .gov-lock-card {
            background: #0A0A0D;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 20px;
            padding: 40px 36px;
            max-width: 460px;
            width: 100%;
            text-align: center;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.16);
            position: relative;
            z-index: 41;
        }
        @keyframes govLockPop {
            0% { opacity: 0; transform: scale(0.95) translateY(10px); }
            100% { opacity: 1; transform: scale(1) translateY(0); }
        }
        .gov-lock-icon {
            width: 68px;
            height: 68px;
            border-radius: 50%;
            background: rgba(245, 158, 11, 0.16);
            color: #D97706;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 18px;
            box-shadow: 0 6px 16px rgba(217, 119, 6, 0.18);
        }
        .gov-lock-tag {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #FBBF24;
            background: rgba(245, 158, 11, 0.16);
            padding: 4px 12px;
            border-radius: 9999px;
            margin-bottom: 12px;
        }
        .gov-lock-title {
            font-size: 22px;
            font-weight: 800;
            color: #FFFFFF;
            margin: 0 0 10px;
            font-family: var(--admin-font-serif, inherit);
        }
        .gov-lock-desc {
            font-size: 14.5px;
            color: #D4D4D8;
            line-height: 1.6;
            margin: 0 0 26px;
        }
    </style>
</head>
<body class="admin-body">

    <?php include __DIR__ . '/includes/header.php'; ?>

    <div class="admin-layout-container">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <main class="admin-main-stage" style="position: relative;">
            <div class="gov-content-wrap <?= !$isSuperAdmin ? 'gov-content-locked' : '' ?>">
            
            <!-- Integration Tabs Header (Shipping & Logistics vs Payment Gateway) -->
            <div style="display: flex; gap: 8px; margin-bottom: 22px; border-bottom: 1px solid rgba(255, 255, 255, 0.11); padding-bottom: 12px;">
                <a href="shipping.php" style="padding: 9px 18px; border-radius: 8px; font-size: 13.5px; font-weight: 600; text-decoration: none; display: flex; align-items: center; gap: 8px; background: #0A0A0D; color: #D4D4D8; border: 1px solid rgba(255, 255, 255, 0.11); transition: all 0.15s;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>
                    Shipping &amp; Logistics (Ekart)
                </a>
                <a href="payments.php" style="padding: 9px 18px; border-radius: 8px; font-size: 13.5px; font-weight: 700; text-decoration: none; display: flex; align-items: center; gap: 8px; background: #E50919; color: #FFFFFF; box-shadow: 0 2px 4px rgba(20, 61, 36, 0.15);">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                    Payment Gateway (Cashfree HERE)
                </a>
            </div>

            <!-- Page Title Section -->
            <div style="margin-bottom: 22px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <h1 style="font-family: 'Inter', 'Plus Jakarta Sans', system-ui, sans-serif; font-size: 26px; font-weight: 700; color: #FFFFFF; margin: 0; letter-spacing: -0.02em;">
                        Cashfree Payments Gateway Integration
                    </h1>
                </div>
                <p style="font-size: 13.5px; color: #A1A1AA; margin: 5px 0 0 0;">
                    Configure Cashfree payment gateway live API credentials, UPI, cards, net banking, and webhook verification.
                </p>
            </div>

            <!-- Notifications -->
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

            <!-- Hero Banner -->
            <div class="hero-banner">
                <div class="hero-left">
                    <div class="brand-badge">CF</div>
                    <div>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <h2 style="font-size: 19px; font-weight: 700; color: #FFFFFF; margin: 0;">
                                Cashfree Payments
                            </h2>
                            <span style="background: rgba(139, 92, 246, 0.18); color: #C4B5FD; border: 1px solid rgba(167, 139, 250, 0.35); font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 99px;">
                                MCP Apps Certified
                            </span>
                        </div>
                        <p style="font-size: 13px; color: #A1A1AA; margin: 4px 0 0 0;">
                            Unified UPI Intent, Dynamic QR, Cards &amp; Net Banking for Seamless D2C Checkout.
                        </p>
                    </div>
                </div>

                <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                    <span class="status-pill-connected">
                        <span class="dot"></span>
                        LIVE PRODUCTION GATEWAY
                    </span>
                </div>
            </div>

            <!-- 2-Column Responsive Layout -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(420px, 1fr)); gap: 24px;">
                
                <!-- LEFT COLUMN: API Credentials & Features -->
                <div>
                    <!-- API Credentials Card -->
                    <div class="white-card">
                        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 18px; border-bottom: 1px solid #141418; padding-bottom: 14px;">
                            <span style="font-size: 24px;">🔑</span>
                            <div>
                                <h3 style="font-size: 17px; font-weight: 700; color: #FFFFFF; margin: 0;">
                                    Cashfree API Credentials
                                </h3>
                                <p style="font-size: 12.5px; color: #A1A1AA; margin: 2px 0 0 0;">
                                    Enter your credentials from the Cashfree Merchant Dashboard.
                                </p>
                            </div>
                        </div>

                        <form method="POST" action="payments.php" id="cashfreeForm">
                            <input type="hidden" name="action" value="save_cashfree_credentials">

                            <!-- Environment -->
                            <div style="margin-bottom: 18px;">
                                <label class="form-standard-label">Payment Gateway Mode *</label>
                                <div style="display: flex; align-items: center; gap: 10px; background: #08080A; border: 1px solid rgba(255, 255, 255, 0.11); border-radius: 8px; padding: 10px 14px;">
                                    <span style="width: 8px; height: 8px; border-radius: 50%; background: #22C55E; display: inline-block;"></span>
                                    <span style="font-size: 13px; font-weight: 700; color: #FFFFFF;">Live Production Mode</span>
                                    <input type="hidden" name="environment" value="PRODUCTION">
                                </div>
                            </div>

                            <!-- App ID / Client ID -->
                            <div style="margin-bottom: 18px;">
                                <label class="form-standard-label">Cashfree App ID (Client ID) *</label>
                                <div class="input-with-icon">
                                    <input type="text" id="cfAppId" name="app_id" value="<?= htmlspecialchars($cfConfig['app_id']) ?>" placeholder="e.g. CF100982348271" required>
                                    <button type="button" class="input-icon-btn" onclick="window.copyToClipboard('cfAppId')" title="Copy App ID">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Secret Key -->
                            <div style="margin-bottom: 18px;">
                                <label class="form-standard-label">Cashfree Secret Key *</label>
                                <div class="input-with-icon">
                                    <input type="password" id="cfSecretKey" name="secret_key" value="<?= htmlspecialchars($cfConfig['secret_key']) ?>" placeholder="cfsk_ma_..." required>
                                    <button type="button" class="input-icon-btn" onclick="window.toggleSecretVisibility()" title="Toggle secret visibility">
                                        <svg id="eyeIcon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Webhook Secret -->
                            <div style="margin-bottom: 18px;">
                                <label class="form-standard-label">Webhook Secret (for Signature Verification)</label>
                                <input type="text" name="webhook_secret" class="form-standard-input" value="<?= htmlspecialchars($cfConfig['webhook_secret'] ?? '') ?>" placeholder="whsec_...">
                            </div>

                            <!-- Webhook URL (Copyable) -->
                            <div style="margin-bottom: 22px;">
                                <label class="form-standard-label">Webhook Endpoint URL</label>
                                <div class="input-with-icon">
                                    <input type="text" id="cfWebhookUrl" name="webhook_url" value="<?= htmlspecialchars($cfConfig['webhook_url']) ?>" readonly>
                                    <button type="button" class="input-icon-btn" onclick="window.copyToClipboard('cfWebhookUrl')" title="Copy Webhook URL">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Payment Features Checkboxes -->
                            <div style="background: #08080A; border: 1px solid rgba(255, 255, 255, 0.11); border-radius: 8px; padding: 14px 16px; margin-bottom: 20px;">
                                <span style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #A1A1AA; display: block; margin-bottom: 10px;">
                                    Enabled Checkout Methods
                                </span>
                                <div style="display: flex; flex-direction: column; gap: 9px;">
                                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: #FFFFFF; cursor: pointer;">
                                        <input type="checkbox" name="enable_upi" <?= !empty($cfConfig['enable_upi']) ? 'checked' : '' ?>>
                                        <span>UPI Intent &amp; Dynamic QR Code (GPay, PhonePe, Paytm, BHIM)</span>
                                    </label>
                                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: #FFFFFF; cursor: pointer;">
                                        <input type="checkbox" name="enable_cards" <?= !empty($cfConfig['enable_cards']) ? 'checked' : '' ?>>
                                        <span>Credit &amp; Debit Cards (PCI-DSS Instrument Vault)</span>
                                    </label>
                                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: #FFFFFF; cursor: pointer;">
                                        <input type="checkbox" name="enable_netbanking" <?= !empty($cfConfig['enable_netbanking']) ? 'checked' : '' ?>>
                                        <span>Net Banking (80+ Indian Banks)</span>
                                    </label>

                                </div>
                            </div>

                            <button type="submit" class="btn-save-changes">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                <span>Save Gateway Settings</span>
                            </button>
                        </form>
                    </div>

                </div>

                <!-- RIGHT COLUMN: COD Toggle & Recent Transactions -->
                <div>
                    <!-- Cash on Delivery (COD) Toggle Card -->
                    <div class="white-card">
                        <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; margin-bottom: 14px; border-bottom: 1px solid #141418; padding-bottom: 14px;">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(34, 197, 94, 0.14); border: 1px solid rgba(34, 197, 94, 0.3); color: #22C55E; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="20" height="12" rx="2"></rect><circle cx="12" cy="12" r="2"></circle><path d="M6 12h.01M18 12h.01"></path></svg>
                                </div>
                                <div>
                                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                        <h3 style="font-size: 16px; font-weight: 700; color: #FFFFFF; margin: 0;">
                                            Cash on Delivery (COD)
                                        </h3>
                                        <span id="codStatusBadge" style="font-size: 10.5px; font-weight: 700; padding: 2px 8px; border-radius: 99px; <?= $codEnabled ? 'background: rgba(34, 197, 94, 0.16); color: #4ADE80; border: 1px solid rgba(34, 197, 94, 0.35);' : 'background: rgba(161, 161, 170, 0.14); color: #A1A1AA; border: 1px solid rgba(255, 255, 255, 0.12);' ?>">
                                            <?= $codEnabled ? 'ACTIVE' : 'INACTIVE' ?>
                                        </span>
                                    </div>
                                    <p style="font-size: 12.5px; color: #A1A1AA; margin: 3px 0 0 0;">
                                        Toggle on anytime to let customers pay in cash at delivery.
                                    </p>
                                </div>
                            </div>

                            <label class="cod-switch" title="Toggle Cash on Delivery">
                                <input type="checkbox" id="codToggleInput" <?= $codEnabled ? 'checked' : '' ?> onchange="window.saveCodSettings(true)">
                                <span class="cod-slider"></span>
                            </label>
                        </div>

                        <form method="POST" action="payments.php" id="codSettingsForm" onsubmit="event.preventDefault(); window.saveCodSettings(false);" style="display: flex; align-items: flex-end; gap: 12px; flex-wrap: wrap;">
                            <input type="hidden" name="action" value="save_cod_settings">
                            <div style="flex: 1; min-width: 180px;">
                                <label class="form-standard-label" for="codChargeRupees" style="margin-bottom: 5px;">COD Handling Fee (₹)</label>
                                <input type="number" id="codChargeRupees" name="cod_charge_rupees" min="0" step="1" value="<?= htmlspecialchars((string)$codChargeRupees) ?>" class="form-standard-input" placeholder="e.g. 40 or 0">
                            </div>
                            <button type="submit" style="background: #141418; color: #FFFFFF; border: 1px solid rgba(255, 255, 255, 0.14); border-radius: 8px; padding: 10px 16px; font-size: 13px; font-weight: 600; cursor: pointer; white-space: nowrap;">
                                Save COD Fee
                            </button>
                        </form>
                        <div id="codSaveFeedback" style="font-size: 12px; margin-top: 10px; min-height: 16px; color: #4ADE80; display: none;"></div>
                    </div>

                    <!-- Recent Transactions Ledger -->
                    <div class="white-card">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; border-bottom: 1px solid #141418; padding-bottom: 10px;">
                            <h3 style="font-size: 16px; font-weight: 700; color: #FFFFFF; margin: 0;">
                                Recent Cashfree Transactions
                            </h3>
                            <span style="font-size: 12px; color: #A1A1AA;"><?= count($transactions) ?> logged</span>
                        </div>

                        <!-- Date & Status Filter Bar -->
                        <form method="GET" action="payments.php" id="txFilterForm" onsubmit="return validateTxDateFilter(event)" style="display: flex; flex-wrap: wrap; gap: 8px; align-items: flex-end; margin-bottom: 10px; padding: 10px 12px; background: #08080A; border: 1px solid rgba(255, 255, 255, 0.11); border-radius: 8px;">
                            <div style="flex: 1; min-width: 120px;">
                                <label style="display: block; font-size: 10.5px; font-weight: 700; color: #A1A1AA; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 3px;">From Date</label>
                                <input type="date" id="txFromDate" name="from_date" value="<?= htmlspecialchars($fromDate) ?>" style="width: 100%; height: 32px; padding: 0 8px; font-size: 12px; border: 1px solid <?= $txFilterError !== '' ? '#DC2626' : 'rgba(255, 255, 255, 0.11)' ?>; border-radius: 6px; background: #0A0A0D; color: #FFFFFF; box-sizing: border-box;">
                            </div>
                            <div style="flex: 1; min-width: 120px;">
                                <label style="display: block; font-size: 10.5px; font-weight: 700; color: #A1A1AA; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 3px;">To Date</label>
                                <input type="date" id="txToDate" name="to_date" value="<?= htmlspecialchars($toDate) ?>" style="width: 100%; height: 32px; padding: 0 8px; font-size: 12px; border: 1px solid <?= $txFilterError !== '' ? '#DC2626' : 'rgba(255, 255, 255, 0.11)' ?>; border-radius: 6px; background: #0A0A0D; color: #FFFFFF; box-sizing: border-box;">
                            </div>
                            <div style="min-width: 100px;">
                                <label style="display: block; font-size: 10.5px; font-weight: 700; color: #A1A1AA; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 3px;">Status</label>
                                <select name="tx_status" style="width: 100%; height: 32px; padding: 0 8px; font-size: 12px; border: 1px solid rgba(255, 255, 255, 0.11); border-radius: 6px; background: #0A0A0D; color: #FFFFFF;">
                                    <option value="ALL" <?= $txStatus === 'ALL' ? 'selected' : '' ?>>All</option>
                                    <option value="SUCCESS" <?= $txStatus === 'SUCCESS' ? 'selected' : '' ?>>Success</option>
                                    <option value="PENDING" <?= $txStatus === 'PENDING' ? 'selected' : '' ?>>Pending</option>
                                    <option value="FAILED" <?= $txStatus === 'FAILED' ? 'selected' : '' ?>>Failed</option>
                                </select>
                            </div>
                            <div style="display: flex; gap: 6px; align-items: center;">
                                <button type="submit" style="height: 32px; padding: 0 14px; background: #E50919; color: #FFFFFF; border: none; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer;">Fetch</button>
                                <?php if ($hasTxFilter): ?>
                                    <a href="payments.php" style="height: 32px; padding: 0 10px; display: inline-flex; align-items: center; background: #0A0A0D; color: #D4D4D8; border: 1px solid rgba(255, 255, 255, 0.11); border-radius: 6px; font-size: 12px; font-weight: 600; text-decoration: none;">Reset</a>
                                <?php endif; ?>
                            </div>
                        </form>
                        <div id="txDateErrorBanner" style="display: <?= $txFilterError !== '' ? 'flex' : 'none' ?>; align-items: center; gap: 8px; margin-bottom: 12px; padding: 9px 12px; background: rgba(239, 68, 68, 0.16); border: 1px solid rgba(239, 68, 68, 0.36); border-radius: 8px; color: #F87171; font-size: 12.5px; font-weight: 600;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" style="flex-shrink: 0;"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                            <span id="txDateErrorText"><?= htmlspecialchars($txFilterError) ?></span>
                        </div>
                        <script>
                        function validateTxDateFilter(e) {
                            const fromEl = document.getElementById('txFromDate');
                            const toEl = document.getElementById('txToDate');
                            const banner = document.getElementById('txDateErrorBanner');
                            const errTxt = document.getElementById('txDateErrorText');
                            const fromVal = fromEl ? fromEl.value.trim() : '';
                            const toVal = toEl ? toEl.value.trim() : '';

                            if (fromVal && toVal && fromVal > toVal) {
                                if (e) e.preventDefault();
                                if (fromEl) fromEl.style.borderColor = '#DC2626';
                                if (toEl) toEl.style.borderColor = '#DC2626';
                                if (errTxt) errTxt.textContent = 'From Date cannot be later than To Date. Please select a valid date range.';
                                if (banner) banner.style.display = 'flex';
                                return false;
                            }
                            if (fromEl) fromEl.style.borderColor = 'rgba(255, 255, 255, 0.11)';
                            if (toEl) toEl.style.borderColor = 'rgba(255, 255, 255, 0.11)';
                            if (banner) banner.style.display = 'none';
                            return true;
                        }
                        </script>

                        <div style="overflow-x: auto;">
                            <table style="width: 100%; border-collapse: collapse; font-size: 12.5px; text-align: left;">
                                <thead>
                                    <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.11); color: #A1A1AA;">
                                        <th style="padding: 6px 8px;">Order</th>
                                        <th style="padding: 6px 8px;">Amount</th>
                                        <th style="padding: 6px 8px;">Method</th>
                                        <th style="padding: 6px 8px;">Date</th>
                                        <th style="padding: 6px 8px;">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($transactions)): ?>
                                        <tr>
                                            <td colspan="5" style="padding: 24px 8px; text-align: center; color: #A1A1AA; font-size: 12.5px;">
                                                No Cashfree transactions found for the selected filter.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($transactions as $tx):
                                            $stUpper = strtoupper((string)($tx['status'] ?? 'SUCCESS'));
                                            if ($stUpper === 'SUCCESS') {
                                                $stBg = 'rgba(229, 9, 25, 0.14)'; $stColor = '#E50919';
                                            } elseif ($stUpper === 'FAILED') {
                                                $stBg = 'rgba(239, 68, 68, 0.16)'; $stColor = '#F87171';
                                            } else {
                                                $stBg = 'rgba(245, 158, 11, 0.16)'; $stColor = '#FBBF24';
                                            }
                                            $txDate = !empty($tx['created_at']) ? date('d M Y, h:i A', strtotime((string)$tx['created_at'])) : '—';
                                        ?>
                                            <tr style="border-bottom: 1px solid #141418;">
                                                <td style="padding: 8px; font-weight: 700; color: #FFFFFF;">
                                                    <?= htmlspecialchars((string)($tx['order_id'] ?? '')) ?>
                                                    <?php if (!empty($tx['mcp_invoked'])): ?>
                                                        <span style="font-size: 9.5px; background: rgba(139, 92, 246, 0.16); color: #A78BFA; padding: 1px 5px; border-radius: 4px; margin-left: 4px;">AI</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td style="padding: 8px; font-weight: 600;">
                                                    ₹<?= number_format((float)($tx['amount'] ?? 0), 2) ?>
                                                </td>
                                                <td style="padding: 8px; color: #D4D4D8;">
                                                    <?= htmlspecialchars((string)($tx['payment_method'] ?? 'UPI')) ?>
                                                    <?php if (!empty($tx['bank_code'])): ?>
                                                        <span style="font-size: 10px; color: #A1A1AA;">(<?= htmlspecialchars((string)$tx['bank_code']) ?>)</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td style="padding: 8px; color: #A1A1AA; font-size: 11.5px; white-space: nowrap;">
                                                    <?= htmlspecialchars($txDate) ?>
                                                </td>
                                                <td style="padding: 8px;">
                                                    <span style="background: <?= $stBg ?>; color: <?= $stColor ?>; font-size: 10.5px; font-weight: 700; padding: 2px 7px; border-radius: 99px;">
                                                        <?= htmlspecialchars($stUpper) ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div> <!-- /.gov-content-wrap -->

            <?php if (!$isSuperAdmin): ?>
            <!-- Store Manager Locked Access Overlay -->
            <div class="gov-lock-screen-overlay">
                <div class="gov-lock-card">
                    <div class="gov-lock-icon">
                        <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                    </div>
                    <span class="gov-lock-tag">Restricted Access</span>
                    <h2 class="gov-lock-title">Access Restricted</h2>
                    <p class="gov-lock-desc">Store Manager is not having the access. Please contact the Super Admin.</p>
                    <a href="orders.php" class="btn-save-changes" style="display: inline-flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 12px 20px; font-size: 14px; font-weight: 600; text-decoration: none; border-radius: 10px; margin-top: 0; background: #E50919; color: #FFFFFF;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                        <span>Return to Orders</span>
                    </a>
                </div>
            </div>
            <?php endif; ?>

        </main>
    </div>

    <!-- Client-Side Interactivity -->
    <script>
        function copyToClipboard(elementId) {
            const el = document.getElementById(elementId);
            if (!el) return;
            navigator.clipboard.writeText(el.value).then(() => {
                alert('Copied to clipboard: ' + el.value);
            }).catch(() => {
                el.select();
                document.execCommand('copy');
                alert('Copied to clipboard!');
            });
        }

        function toggleSecretVisibility() {
            const inp = document.getElementById('cfSecretKey');
            if (inp.type === 'password') {
                inp.type = 'text';
            } else {
                inp.type = 'password';
            }
        }

        function updateEnvNotice(env) {
            console.log('Switched env to ' + env);
        }

        function saveCodSettings(isToggle) {
            const toggleEl = document.getElementById('codToggleInput');
            const feeEl = document.getElementById('codChargeRupees');
            const badgeEl = document.getElementById('codStatusBadge');
            const feedbackEl = document.getElementById('codSaveFeedback');
            if (!toggleEl || !feeEl) return;

            const enabled = toggleEl.checked;
            const feeVal = feeEl.value === '' ? '0' : feeEl.value;

            if (badgeEl) {
                if (enabled) {
                    badgeEl.textContent = 'ACTIVE';
                    badgeEl.style.background = 'rgba(34, 197, 94, 0.16)';
                    badgeEl.style.color = '#4ADE80';
                    badgeEl.style.border = '1px solid rgba(34, 197, 94, 0.35)';
                } else {
                    badgeEl.textContent = 'INACTIVE';
                    badgeEl.style.background = 'rgba(161, 161, 170, 0.14)';
                    badgeEl.style.color = '#A1A1AA';
                    badgeEl.style.border = '1px solid rgba(255, 255, 255, 0.12)';
                }
            }

            fetch('payments.php?ajax=toggle_cod', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    enable_cod: enabled ? 1 : 0,
                    cod_charge_rupees: feeVal
                })
            })
            .then(r => r.json())
            .then(data => {
                if (feedbackEl) {
                    feedbackEl.style.display = 'block';
                    if (data && data.success) {
                        feedbackEl.style.color = '#4ADE80';
                        feedbackEl.textContent = isToggle
                            ? (enabled ? 'Cash on Delivery activated.' : 'Cash on Delivery deactivated.')
                            : 'COD settings saved (Fee: ₹' + feeVal + ').';
                    } else {
                        feedbackEl.style.color = '#F87171';
                        feedbackEl.textContent = (data && data.message) ? data.message : 'Failed to save COD settings.';
                    }
                }
            })
            .catch(() => {
                if (feedbackEl) {
                    feedbackEl.style.display = 'block';
                    feedbackEl.style.color = '#F87171';
                    feedbackEl.textContent = 'Network error while saving COD settings.';
                }
            });
        }

    </script>
</body>
</html>
