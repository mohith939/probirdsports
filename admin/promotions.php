<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use Nutronyx\Context;
use Nutronyx\Database;
use Nutronyx\Services\AuthService;
use Nutronyx\Services\PromotionService;

AuthService::requireAuth();

$currentUser = AuthService::user();
$currentUserRole = strtoupper($currentUser['role'] ?? 'STORE_MANAGER');
$isSuperAdmin = ($currentUserRole === 'SUPER_ADMIN');
if (!$isSuperAdmin && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' || isset($_GET['ajax']))) {
    http_response_code(403);
    die('Access Denied: Store Manager is not permitted to access or modify Discounts & Coupons. Please contact the Super Admin.');
}

$activePage = 'promotions';
$activeWebsite = Context::getWebsite();
$currentTab = 'coupons';
$notice = $_SESSION['admin_notice'] ?? '';
$error = $_SESSION['admin_error'] ?? '';
unset($_SESSION['admin_notice'], $_SESSION['admin_error']);

PromotionService::ensureTables();

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. Create Coupon
    if ($action === 'create_coupon') {
        $codeVal = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string)($_POST['code'] ?? ''))) ?? '');
        if ($codeVal === '') {
            $_SESSION['admin_error'] = 'Coupon code cannot be empty.';
            header('Location: promotions.php?tab=coupons');
            exit;
        }
        try {
            $id = PromotionService::createPromotion([
                'code' => $codeVal,
                'name' => trim((string)($_POST['name'] ?? '')),
                'campaign_name' => trim((string)($_POST['campaign_name'] ?? 'General Storewide Promotion')),
                'description' => trim((string)($_POST['description'] ?? '')),
                'discount_type' => $_POST['discount_type'] ?? 'PERCENTAGE',
                'discount_value' => (int)($_POST['discount_value'] ?? 0),
                'max_discount_rupees' => (int)($_POST['max_discount_rupees'] ?? 0),
                'minimum_order_rupees' => (int)($_POST['minimum_order_rupees'] ?? 0),
                'usage_limit' => (int)($_POST['usage_limit'] ?? 0),
                'per_customer_limit' => (int)($_POST['per_customer_limit'] ?? 1),
                'status' => $_POST['status'] ?? 'ACTIVE',
                'show_in_cart' => (int)($_POST['show_in_cart'] ?? 1),
                'expires_at' => !empty($_POST['expires_at']) ? $_POST['expires_at'] : null
            ]);
            $_SESSION['admin_notice'] = "Coupon '{$codeVal}' published successfully.";
        } catch (\Throwable $e) {
            $msg = str_contains($e->getMessage(), 'UNIQUE') ? "Coupon code '{$codeVal}' already exists." : $e->getMessage();
            $_SESSION['admin_error'] = 'Error creating coupon: ' . $msg;
        }
        header('Location: promotions.php?tab=coupons');
        exit;
    }

    // 2. Edit Coupon
    if ($action === 'update_coupon') {
        $id = $_POST['id'] ?? '';
        $codeVal = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string)($_POST['code'] ?? ''))) ?? '');
        if ($id) {
            try {
                PromotionService::updatePromotion($id, [
                    'code' => $codeVal,
                    'name' => trim((string)($_POST['name'] ?? '')),
                    'campaign_name' => trim((string)($_POST['campaign_name'] ?? 'General Storewide Promotion')),
                    'description' => trim((string)($_POST['description'] ?? '')),
                    'discount_type' => $_POST['discount_type'] ?? 'PERCENTAGE',
                    'discount_value' => (int)($_POST['discount_value'] ?? 0),
                    'max_discount_rupees' => (int)($_POST['max_discount_rupees'] ?? 0),
                    'minimum_order_rupees' => (int)($_POST['minimum_order_rupees'] ?? 0),
                    'usage_limit' => (int)($_POST['usage_limit'] ?? 0),
                    'per_customer_limit' => (int)($_POST['per_customer_limit'] ?? 1),
                    'status' => $_POST['status'] ?? 'ACTIVE',
                    'show_in_cart' => (int)($_POST['show_in_cart'] ?? 1),
                    'expires_at' => !empty($_POST['expires_at']) ? $_POST['expires_at'] : null
                ]);
                $_SESSION['admin_notice'] = "Coupon updated successfully.";
            } catch (\Throwable $e) {
                $msg = str_contains($e->getMessage(), 'UNIQUE') ? "Coupon code '{$codeVal}' is already used by another coupon." : $e->getMessage();
                $_SESSION['admin_error'] = 'Error updating coupon: ' . $msg;
            }
        }
        header('Location: promotions.php?tab=coupons');
        exit;
    }

    // 3. Duplicate Coupon
    if ($action === 'duplicate_coupon') {
        $id = $_POST['id'] ?? '';
        if ($id) {
            $newId = PromotionService::duplicatePromotion($id);
            if ($newId) {
                $_SESSION['admin_notice'] = "Coupon duplicated successfully as a new draft/active code.";
            }
        }
        header('Location: promotions.php?tab=coupons');
        exit;
    }

    // 4. Delete Coupon
    if ($action === 'delete_coupon') {
        $id = $_POST['id'] ?? '';
        if ($id) {
            PromotionService::deletePromotion($id);
            $_SESSION['admin_notice'] = "Coupon deleted successfully.";
        }
        header('Location: promotions.php?tab=coupons');
        exit;
    }

    // 5. Toggle Active
    if ($action === 'toggle_active') {
        $id = $_POST['id'] ?? '';
        $active = (int)($_POST['active'] ?? 0);
        if ($id) {
            PromotionService::toggleActive($id, $active);
            $_SESSION['admin_notice'] = "Coupon status updated to " . ($active ? 'Active' : 'Inactive') . ".";
        }
        header('Location: promotions.php?tab=coupons');
        exit;
    }

    // 6. Renew / Extend Coupon Expiry
    if ($action === 'renew_coupon') {
        $id = $_POST['id'] ?? '';
        if ($id) {
            PromotionService::renewPromotion($id, 30);
            $_SESSION['admin_notice'] = "Coupon renewed successfully (+30 days active).";
        }
        header('Location: promotions.php?tab=coupons');
        exit;
    }

    // 7. Bulk Enable / Disable
    if ($action === 'bulk_toggle') {
        $ids = array_filter(explode(',', (string)($_POST['ids'] ?? '')));
        $active = (int)($_POST['active'] ?? 1);
        $count = PromotionService::bulkToggle($ids, $active);
        $_SESSION['admin_notice'] = "{$count} coupon(s) marked " . ($active ? 'Active' : 'Inactive') . ".";
        header('Location: promotions.php?tab=coupons');
        exit;
    }

    // 8. Bulk Delete
    if ($action === 'bulk_delete') {
        $ids = array_filter(explode(',', (string)($_POST['ids'] ?? '')));
        $count = PromotionService::bulkDelete($ids);
        $_SESSION['admin_notice'] = "{$count} coupon(s) deleted.";
        header('Location: promotions.php?tab=coupons');
        exit;
    }
}

// Direct URL Toggle for backward compatibility
if (isset($_GET['toggle_promo']) && isset($_GET['id'])) {
    PromotionService::toggleActive($_GET['id'], (int)$_GET['toggle_promo']);
    header('Location: promotions.php?tab=coupons');
    exit;
}

// Fetch Real Data
$kpis = PromotionService::getKpis();
$promos = PromotionService::getPromotions();

// Default selected coupon for right-side overview card
$selectedPromo = !empty($promos) ? $promos[0] : null;
if (!empty($_GET['selected_id'])) {
    foreach ($promos as $p) {
        if ($p['id'] === $_GET['selected_id']) {
            $selectedPromo = $p;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Discounts &amp; Coupons &mdash; ProBird Sports Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css?v=20261217_pb3">
    <style>
        :root {
            --brand-forest: #E50919;
            --brand-forest-dark: #C90817;
            --brand-forest-light: rgba(229, 9, 25, 0.14);
            --border-light: rgba(255, 255, 255, 0.11);
            --border-card: rgba(255, 255, 255, 0.11);
            --text-dark: #FFFFFF;
            --text-muted: #A1A1AA;
            --bg-page: #08080A;
        }

        body.admin-body {
            background-color: var(--bg-page);
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--text-dark);
            margin: 0;
            padding: 0;
        }

        .admin-main-stage {
            background: #08080A;
            min-height: calc(100vh - 68px);
            padding: clamp(20px, 2.5vw, 36px) clamp(24px, 3.5vw, 48px);
        }

        /* Page Header */
        .promo-header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 24px;
        }

        .promo-header-title {
            font-family: 'Inter', 'Plus Jakarta Sans', system-ui, sans-serif;
            font-size: clamp(28px, 2.8vw, 36px);
            font-weight: 700;
            color: #FFFFFF;
            letter-spacing: -0.02em;
            margin: 0 0 4px 0;
            line-height: 1.15;
        }

        .promo-header-subtitle {
            font-size: 13.5px;
            color: #A1A1AA;
            margin: 0;
        }

        .header-actions-group {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .store-selector-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #0A0A0D;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 10px;
            padding: 8px 14px;
            font-size: 13px;
            font-weight: 600;
            color: #D4D4D8;
            box-shadow: 0 1px 2px rgba(0,0,0,0.03);
            cursor: pointer;
        }

        .btn-header-secondary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #0A0A0D;
            color: #D4D4D8;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 10px;
            padding: 9px 16px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 1px 2px rgba(0,0,0,0.03);
            transition: all 0.2s ease;
            text-decoration: none;
        }
        .btn-header-secondary:hover {
            background: #08080A;
            border-color: #A1A1AA;
        }

        .btn-header-primary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--brand-forest);
            color: #FFFFFF;
            border: none;
            border-radius: 10px;
            padding: 9px 18px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 2px 4px rgba(20, 77, 41, 0.2);
            transition: all 0.2s ease;
            text-decoration: none;
        }
        .btn-header-primary:hover {
            background: var(--brand-forest-dark);
            transform: translateY(-1px);
        }

        /* 5 KPI Summary Cards */
        .kpi-cards-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }

        @media (max-width: 1200px) {
            .kpi-cards-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        @media (max-width: 768px) {
            .kpi-cards-grid {
                grid-template-columns: 1fr;
            }
        }

        .kpi-metric-card {
            background: #0A0A0D;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 14px;
            padding: 18px 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
            display: flex;
            align-items: flex-start;
            gap: 14px;
            position: relative;
        }

        .kpi-icon-box {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 18px;
        }
        .kpi-icon-green { background: rgba(229, 9, 25, 0.14); color: #FF5C6A; }
        .kpi-icon-amber { background: rgba(245, 158, 11, 0.16); color: #D97706; }
        .kpi-icon-coral { background: rgba(239, 68, 68, 0.16); color: #DC2626; }
        .kpi-icon-blue  { background: rgba(59, 130, 246, 0.16); color: #2563EB; }

        .kpi-label {
            font-size: 12.5px;
            font-weight: 600;
            color: #A1A1AA;
            margin-bottom: 4px;
        }
        .kpi-value {
            font-size: 24px;
            font-weight: 800;
            color: #FFFFFF;
            letter-spacing: -0.03em;
            line-height: 1.2;
            margin-bottom: 4px;
        }
        .kpi-trend {
            font-size: 11.5px;
            font-weight: 700;
            color: #FF5C6A;
            display: flex;
            align-items: center;
            gap: 3px;
        }

        /* Segmented Navigation */
        .promo-nav-tabs {
            display: flex;
            align-items: center;
            gap: 8px;
            background: #0A0A0D;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 12px;
            padding: 6px;
            margin-bottom: 24px;
            overflow-x: auto;
            box-shadow: 0 1px 2px rgba(0,0,0,0.02);
        }

        .promo-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 18px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            color: #D4D4D8;
            text-decoration: none;
            transition: all 0.2s ease;
            white-space: nowrap;
        }
        .promo-tab-btn:hover {
            color: #FFFFFF;
            background: #08080A;
        }
        .promo-tab-btn.active {
            background: var(--brand-forest);
            color: #FFFFFF;
            box-shadow: 0 2px 6px rgba(20, 77, 41, 0.25);
        }

        /* 1-Column Spacious Main Workspace */
        .promo-workspace-grid {
            display: block;
            width: 100%;
        }

        /* Left Table Card */
        .coupons-table-card {
            background: #0A0A0D;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 8px 28px rgba(0, 0, 0, 0.28);
            overflow: visible;
        }

        .promo-quick-tabs {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }
        .promo-quick-tab {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 999px;
            background: #141418;
            border: 1px solid rgba(255, 255, 255, 0.10);
            color: #A1A1AA;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .promo-quick-tab:hover {
            color: #FFFFFF;
            border-color: rgba(255, 255, 255, 0.25);
        }
        .promo-quick-tab.active {
            background: rgba(229, 9, 25, 0.16);
            border-color: rgba(229, 9, 25, 0.45);
            color: #FF5C6A;
        }
        .promo-quick-count {
            background: rgba(255, 255, 255, 0.08);
            color: inherit;
            border-radius: 999px;
            padding: 1px 6px;
            font-size: 10.5px;
            font-weight: 700;
        }

        .btn-share-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: rgba(229, 9, 25, 0.12);
            border: 1px solid rgba(229, 9, 25, 0.34);
            color: #FF5C6A;
            border-radius: 8px;
            padding: 6px 10px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .btn-share-pill:hover {
            background: #E50919;
            border-color: #E50919;
            color: #FFFFFF;
        }

        .bulk-dropdown-menu {
            display: none;
            position: absolute;
            right: 0;
            top: 40px;
            background: #141418;
            border: 1px solid rgba(255, 255, 255, 0.16);
            border-radius: 10px;
            box-shadow: 0 14px 32px rgba(0, 0, 0, 0.65);
            width: 185px;
            z-index: 40;
            padding: 5px;
        }
        .bulk-dropdown-item {
            display: block;
            padding: 8px 11px;
            font-size: 12.5px;
            font-weight: 600;
            color: #D4D4D8;
            text-decoration: none;
            border-radius: 6px;
        }
        .bulk-dropdown-item:hover {
            background: rgba(255, 255, 255, 0.08);
            color: #FFFFFF;
        }

        .coupons-empty-state {
            display: none;
            padding: 36px 20px;
            text-align: center;
            border: 1px dashed rgba(255, 255, 255, 0.14);
            border-radius: 12px;
            background: #08080A;
            margin-top: 12px;
        }

        .table-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }

        .table-card-title {
            font-size: 18px;
            font-weight: 800;
            color: #FFFFFF;
            margin: 0 0 2px 0;
            letter-spacing: -0.01em;
        }
        .table-card-subtitle {
            font-size: 12.5px;
            color: #A1A1AA;
            margin: 0;
        }

        /* Filter Toolbar */
        .coupons-filter-toolbar {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 18px;
            padding-bottom: 16px;
            border-bottom: 1px solid #141418;
        }

        .search-box-input {
            position: relative;
            flex: 1;
            min-width: 200px;
        }
        .search-box-input input {
            width: 100%;
            background: #08080A;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 8px;
            padding: 8px 12px 8px 34px;
            font-size: 13px;
            color: #FFFFFF;
            outline: none;
            transition: border-color 0.2s;
        }
        .search-box-input input:focus {
            border-color: var(--brand-forest);
            background: #0A0A0D;
        }
        .search-box-input svg {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            stroke: #A1A1AA;
        }

        .filter-select {
            background: #08080A;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 12.5px;
            font-weight: 600;
            color: #D4D4D8;
            outline: none;
            cursor: pointer;
        }

        /* Clean Table */
        .coupons-data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            text-align: left;
        }
        .coupons-data-table th {
            padding: 10px 12px;
            font-size: 11.5px;
            font-weight: 700;
            color: #A1A1AA;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            border-bottom: 1px solid rgba(255, 255, 255, 0.11);
            background: transparent;
        }
        .coupons-data-table td {
            padding: 14px 12px;
            border-bottom: 1px solid #141418;
            vertical-align: middle;
            color: #FFFFFF;
        }
        .coupons-data-table tr.selected-row {
            background: rgba(229, 9, 25, 0.14);
        }
        .coupons-data-table tr:hover {
            background: #08080A;
            cursor: pointer;
        }

        /* Code Badge with Copy Icon */
        .code-badge-wrap {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #141418;
            border: 1px solid rgba(255, 255, 255, 0.11);
            padding: 4px 8px;
            border-radius: 6px;
            font-family: monospace;
            font-size: 12.5px;
            font-weight: 700;
            color: #FFFFFF;
        }
        .code-badge-copy-btn {
            background: none;
            border: none;
            padding: 0;
            cursor: pointer;
            color: #A1A1AA;
            display: inline-flex;
            align-items: center;
        }
        .code-badge-copy-btn:hover {
            color: var(--brand-forest);
        }

        /* Discount Badges */
        .badge-discount-percent {
            background: rgba(229, 9, 25, 0.14);
            color: #FF5C6A;
            font-weight: 700;
            font-size: 12px;
            padding: 3px 8px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .badge-discount-fixed {
            background: rgba(245, 158, 11, 0.16);
            color: #FBBF24;
            border: 1px solid rgba(245, 158, 11, 0.30);
            font-weight: 700;
            font-size: 12px;
            padding: 3px 8px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
        }
        .badge-discount-shipping {
            background: rgba(59, 130, 246, 0.16);
            color: #60A5FA;
            border: 1px solid rgba(59, 130, 246, 0.28);
            font-weight: 700;
            font-size: 12px;
            padding: 3px 8px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .badge-discount-bogo {
            background: rgba(168, 85, 247, 0.16);
            color: #C084FC;
            border: 1px solid rgba(168, 85, 247, 0.28);
            font-weight: 700;
            font-size: 12px;
            padding: 3px 8px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        /* Action Dropdown Styling */
        .action-dropdown-wrap {
            position: relative;
            display: inline-block;
        }
        .action-dots-btn {
            background: #0A0A0D;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 6px;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            line-height: 1;
            cursor: pointer;
            color: #A1A1AA;
            transition: all 0.15s;
        }
        .action-dots-btn:hover {
            background: #141418;
            color: #FFFFFF;
            border-color: rgba(255, 255, 255, 0.11);
        }
        .action-dropdown-menu {
            display: none;
            position: absolute;
            right: 0;
            top: 100%;
            margin-top: 4px;
            width: 190px;
            background: #0A0A0D;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05);
            z-index: 1050;
            padding: 6px;
            text-align: left;
        }
        .action-dropdown-menu.show {
            display: block;
        }

        /* Status Pills */
        .badge-status-active {
            background: rgba(34, 197, 94, 0.14);
            color: #4ADE80;
            border: 1px solid rgba(34, 197, 94, 0.30);
            font-size: 12px;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .badge-status-scheduled {
            background: rgba(245, 158, 11, 0.16);
            color: #FBBF24;
            font-size: 12px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .badge-status-exhausted {
            background: rgba(239, 68, 68, 0.16);
            color: #F87171;
            font-size: 12px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .badge-status-inactive {
            background: #141418;
            color: #D4D4D8;
            font-size: 12px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .badge-status-expired {
            background: rgba(245, 158, 11, 0.16);
            color: #FBBF24;
            font-size: 12px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border: 1px solid rgba(251, 191, 36, 0.35);
        }

        /* Progress Bar */
        .progress-bar-container {
            width: 90px;
            height: 6px;
            background: rgba(255, 255, 255, 0.11);
            border-radius: 10px;
            overflow: hidden;
            margin-top: 4px;
        }
        .progress-bar-fill {
            height: 100%;
            background: #22C55E;
            border-radius: 10px;
            transition: width 0.25s ease;
        }

        /* Right Column Overview Card */
        .coupon-overview-card {
            background: #0A0A0D;
            border: 1px solid var(--card-border);
            border-radius: 14px;
            padding: 22px 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
            position: sticky;
            top: 20px;
        }

        .overview-title {
            font-size: 16px;
            font-weight: 800;
            color: #FFFFFF;
            margin: 0 0 16px 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .overview-main-badge {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            padding-bottom: 14px;
            border-bottom: 1px solid #141418;
        }

        .overview-detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 7px 0;
            font-size: 13px;
        }
        .overview-detail-label {
            color: #A1A1AA;
        }
        .overview-detail-val {
            font-weight: 600;
            color: #FFFFFF;
        }

        .btn-view-details {
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            background: var(--brand-forest);
            color: #FFFFFF;
            border: none;
            border-radius: 10px;
            padding: 10px 16px;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            margin: 18px 0 16px 0;
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn-view-details:hover {
            background: var(--brand-forest-dark);
        }

        .quick-actions-box {
            border-top: 1px solid #141418;
            padding-top: 14px;
        }
        .quick-actions-title {
            font-size: 13px;
            font-weight: 700;
            color: #D4D4D8;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .quick-actions-btns {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 8px;
            margin-bottom: 14px;
        }
        .btn-qa {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 4px;
            background: #0A0A0D;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 8px;
            padding: 7px 4px;
            font-size: 12px;
            font-weight: 600;
            color: #D4D4D8;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-qa:hover {
            background: #08080A;
            border-color: #A1A1AA;
        }

        /* Switch Toggle */
        .switch-toggle-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 12px;
            background: #08080A;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.11);
        }
        .switch-lbl {
            font-size: 12.5px;
            font-weight: 600;
            color: #D4D4D8;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .switch-input {
            position: relative;
            display: inline-block;
            width: 38px;
            height: 22px;
        }
        .switch-input input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .slider-round {
            position: absolute;
            cursor: pointer;
            top: 0; left: 0; right: 0; bottom: 0;
            background-color: rgba(255, 255, 255, 0.11);
            transition: .3s;
            border-radius: 24px;
        }
        .slider-round:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 3px;
            bottom: 3px;
            background-color: #0A0A0D;
            transition: .3s;
            border-radius: 50%;
        }
        input:checked + .slider-round {
            background-color: var(--brand-forest);
        }
        input:checked + .slider-round:before {
            transform: translateX(16px);
        }

        /* Modal Styles */
        .modal-backdrop-custom {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(17, 24, 39, 0.6);
            backdrop-filter: blur(5px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .modal-card-custom {
            background: #0A0A0D;
            width: 100%;
            max-width: 620px;
            max-height: 90vh;
            border-radius: 18px;
            box-shadow: 0 25px 60px rgba(0,0,0,0.2);
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }
        .modal-header-custom {
            padding: 20px 24px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.11);
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            background: #0A0A0D;
        }

        /* Segmented Discount Type Pills */
        .discount-pill-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 14px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            background: #0A0A0D;
            border: 1.5px solid rgba(255, 255, 255, 0.11);
            color: #D4D4D8;
            transition: all 0.15s ease;
        }
        .discount-pill-btn:hover {
            border-color: #A1A1AA;
            color: #FFFFFF;
            background: #08080A;
        }
        .discount-pill-btn.active {
            background: #E50919;
            border-color: #FF5C6A;
            color: #FFFFFF;
            box-shadow: 0 2px 6px rgba(20, 77, 41, 0.2);
        }

        .coupon-form-group-card {
            background: #0A0A0D;
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 14px;
            padding: 16px 18px;
            margin-bottom: 16px;
        }
        .coupon-form-group-title {
            font-size: 11.5px;
            font-weight: 700;
            color: #FFFFFF;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .modal-body-custom {
            padding: 24px;
            overflow-y: auto;
        }
        .modal-footer-custom {
            padding: 16px 24px;
            border-top: 1px solid rgba(255, 255, 255, 0.11);
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            background: #08080A;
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

        /* Toast notification */
        #promoToast {
            display: none;
            position: fixed;
            bottom: 24px;
            right: 24px;
            background: #141418;
            color: #FFFFFF;
            padding: 12px 20px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            box-shadow: 0 10px 25px rgba(0,0,0,0.25);
            z-index: 100000;
            align-items: center;
            gap: 8px;
        }
    </style>
</head>
<body class="admin-body">

    <?php include __DIR__ . '/includes/header.php'; ?>

    <div class="admin-layout-container">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <main class="admin-main-stage" style="position: relative;">
            <div class="gov-content-wrap <?= !$isSuperAdmin ? 'gov-content-locked' : '' ?>">
            
            <!-- Main Page Header -->
            <div class="promo-header-container">
                <div>
                    <h1 class="promo-header-title">Discounts &amp; Coupons</h1>
                    <p class="promo-header-subtitle">
                        Create and manage discount coupons for your store.
                    </p>
                </div>
                <div class="header-actions-group">
                    <button type="button" class="btn-header-primary" onclick="window.openCreateCouponModal()">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        <span>Create Coupon</span>
                    </button>
                </div>
            </div>

            <!-- Notice / Alert Banner -->
            <?php if (!empty($notice)): ?>
                <div style="background: rgba(229, 9, 25, 0.14); border: 1px solid rgba(229, 9, 25, 0.36); color: #FF5C6A; padding: 12px 18px; border-radius: 10px; margin-bottom: 20px; font-size: 13.5px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    <span><?= htmlspecialchars($notice) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div style="background: rgba(239, 68, 68, 0.16); border: 1px solid rgba(239, 68, 68, 0.36); color: #F87171; padding: 12px 18px; border-radius: 10px; margin-bottom: 20px; font-size: 13.5px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <!-- ================= TAB 1: COUPONS MANAGEMENT ================= -->
            <?php if ($currentTab === 'coupons'):
                $cntAll = count($promos);
                $cntActive = 0;
                $cntSecret = 0;
                $cntExpired = 0;
                $cntExhausted = 0;
                $cntInactive = 0;
                foreach ($promos as $pr) {
                    $st = strtoupper((string)($pr['effective_status'] ?? 'ACTIVE'));
                    if ($st === 'ACTIVE') $cntActive++;
                    elseif ($st === 'EXPIRED') $cntExpired++;
                    elseif ($st === 'EXHAUSTED') $cntExhausted++;
                    elseif ($st === 'INACTIVE') $cntInactive++;
                    if (isset($pr['show_in_cart']) && (int)$pr['show_in_cart'] === 0) $cntSecret++;
                }
            ?>
                <div class="promo-workspace-grid">
                    
                    <div class="coupons-table-card">
                        <div class="table-card-header">
                            <div>
                                <h2 class="table-card-title">Coupons &amp; Shareable Offers (<span id="couponsTotalBadge"><?= $cntAll ?></span>)</h2>
                                <p class="table-card-subtitle">Create public cart offers or private shareable promo links for WhatsApp, email, and social campaigns.</p>
                            </div>
                            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                <button type="button" class="btn-header-secondary" onclick="window.exportCouponsCSV()">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                                    <span>Export CSV</span>
                                </button>
                                <div style="position: relative; display: inline-block;">
                                    <button type="button" class="btn-header-secondary" id="bulkActionsBtn" onclick="window.toggleBulkMenu(event)">
                                        <span id="bulkBtnLabel">Bulk Actions</span>
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                    </button>
                                    <div id="bulkActionsDropdown" class="bulk-dropdown-menu">
                                        <a href="javascript:void(0)" class="bulk-dropdown-item" style="color: #4ADE80;" onclick="window.bulkSetStatus('ACTIVE')">&#10003; Enable Selected</a>
                                        <a href="javascript:void(0)" class="bulk-dropdown-item" onclick="window.bulkSetStatus('INACTIVE')">&bull; Disable Selected</a>
                                        <a href="javascript:void(0)" class="bulk-dropdown-item" style="color: #F87171; border-top: 1px solid rgba(255,255,255,0.08); margin-top: 4px; padding-top: 8px;" onclick="window.bulkDeleteCoupons()">&#128465; Delete Selected</a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Filter Pills -->
                        <div class="promo-quick-tabs" id="quickStatusTabs">
                            <button type="button" class="promo-quick-tab active" data-quick="ALL" onclick="window.setQuickFilter('ALL', this)">
                                <span>All</span><span class="promo-quick-count"><?= $cntAll ?></span>
                            </button>
                            <button type="button" class="promo-quick-tab" data-quick="ACTIVE" onclick="window.setQuickFilter('ACTIVE', this)">
                                <span>Active</span><span class="promo-quick-count"><?= $cntActive ?></span>
                            </button>
                            <button type="button" class="promo-quick-tab" data-quick="SECRET" onclick="window.setQuickFilter('SECRET', this)">
                                <span>Private Shareable</span><span class="promo-quick-count"><?= $cntSecret ?></span>
                            </button>
                            <button type="button" class="promo-quick-tab" data-quick="EXPIRED" onclick="window.setQuickFilter('EXPIRED', this)">
                                <span>Expired</span><span class="promo-quick-count"><?= $cntExpired ?></span>
                            </button>
                            <button type="button" class="promo-quick-tab" data-quick="EXHAUSTED" onclick="window.setQuickFilter('EXHAUSTED', this)">
                                <span>Exhausted</span><span class="promo-quick-count"><?= $cntExhausted ?></span>
                            </button>
                            <button type="button" class="promo-quick-tab" data-quick="INACTIVE" onclick="window.setQuickFilter('INACTIVE', this)">
                                <span>Inactive</span><span class="promo-quick-count"><?= $cntInactive ?></span>
                            </button>
                        </div>

                        <!-- Filter Toolbar -->
                        <div class="coupons-filter-toolbar">
                            <div class="search-box-input">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                <input type="text" id="couponSearchInp" placeholder="Search by code, offer name, or campaign..." oninput="window.filterCouponsTable()">
                            </div>

                            <select class="filter-select" id="filterStatus" onchange="window.filterCouponsTable()">
                                <option value="ALL">Status: All</option>
                                <option value="ACTIVE">Active</option>
                                <option value="EXPIRED">Expired</option>
                                <option value="EXHAUSTED">Exhausted</option>
                                <option value="SCHEDULED">Scheduled</option>
                                <option value="INACTIVE">Inactive</option>
                            </select>

                            <select class="filter-select" id="filterType" onchange="window.filterCouponsTable()">
                                <option value="ALL">Type: All</option>
                                <option value="PERCENTAGE">Percentage</option>
                                <option value="FIXED_AMOUNT">Fixed Amount</option>
                                <option value="FREE_SHIPPING">Free Shipping</option>
                                <option value="BUY_X_GET_Y">Buy X Get Y</option>
                            </select>

                            <select class="filter-select" id="filterVisibility" onchange="window.filterCouponsTable()">
                                <option value="ALL">Visibility: All</option>
                                <option value="CART">Show in Cart</option>
                                <option value="SECRET">Private Shareable Only</option>
                            </select>

                            <select class="filter-select" id="filterCampaign" onchange="window.filterCouponsTable()">
                                <option value="ALL">Campaign: All</option>
                                <?php 
                                $uniqueCamps = array_unique(array_filter(array_map(fn($item) => $item['campaign_name'] ?? '', $promos)));
                                foreach ($uniqueCamps as $camp): 
                                ?>
                                    <option value="<?= htmlspecialchars($camp) ?>"><?= htmlspecialchars($camp) ?></option>
                                <?php endforeach; ?>
                            </select>

                            <button type="button" class="btn-header-secondary" onclick="window.resetCouponFilters()" title="Reset Filters" style="padding: 8px 12px; font-size: 12px;">Reset</button>
                        </div>

                        <!-- Data Table -->
                        <div class="coupons-table-wrapper" style="overflow: visible; position: relative;">
                            <table class="coupons-data-table" id="couponsTable">
                                <thead>
                                    <tr>
                                        <th style="width: 34px; text-align: center;">
                                            <input type="checkbox" id="selectAllCoupons" onchange="window.toggleAllCouponCheckboxes(this.checked)" style="accent-color: #E50919; cursor: pointer;">
                                        </th>
                                        <th>Coupon Code</th>
                                        <th>Offer &amp; Campaign</th>
                                        <th>Discount</th>
                                        <th>Min. Order</th>
                                        <th>Redemption</th>
                                        <th>Discount Given</th>
                                        <th>Expiry</th>
                                        <th>Status</th>
                                        <th style="text-align: right;">Share &amp; Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($promos as $p): 
                                        $type = strtoupper((string)($p['discount_type'] ?? 'PERCENTAGE'));
                                        $val = (int)($p['discount_value'] ?? 0);
                                        $maxDiscRupees = (int)round(((int)($p['max_discount_amount'] ?? 0)) / 100);
                                        $minRupees = (int)round(((int)($p['minimum_order_amount'] ?? 0)) / 100);
                                        $limit = (int)($p['usage_limit'] ?? 0);
                                        $used = (int)($p['usage_count'] ?? 0);
                                        $pctUsed = $limit > 0 ? min(100, round(($used / $limit) * 100)) : ($used > 0 ? 100 : 0);
                                        $status = strtoupper((string)($p['effective_status'] ?? $p['status'] ?? ($p['is_active'] ? 'ACTIVE' : 'INACTIVE')));
                                        $isExpired = ($status === 'EXPIRED');
                                        $discountGiven = (int)round(((int)($p['discount_given_amount'] ?? 0)) / 100);
                                        $expiryStr = !empty($p['expires_at']) ? date('d M, Y', strtotime((string)$p['expires_at'])) : 'Never';
                                        $showInCart = ((int)($p['show_in_cart'] ?? 1) === 1);
                                        $offerTitle = trim((string)($p['name'] ?? '')) ?: ((string)$p['code'] . ' Offer');
                                    ?>
                                    <tr class="coupon-row" 
                                        data-id="<?= htmlspecialchars((string)$p['id']) ?>"
                                        data-code="<?= htmlspecialchars((string)$p['code']) ?>"
                                        data-name="<?= htmlspecialchars($offerTitle) ?>"
                                        data-desc="<?= htmlspecialchars((string)($p['description'] ?? '')) ?>"
                                        data-campaign="<?= htmlspecialchars((string)($p['campaign_name'] ?? '')) ?>"
                                        data-type="<?= htmlspecialchars($type) ?>"
                                        data-visibility="<?= $showInCart ? 'CART' : 'SECRET' ?>"
                                        data-status="<?= htmlspecialchars($status) ?>"
                                        onclick="window.openCouponDetailsDrawer('<?= htmlspecialchars((string)$p['id']) ?>')">

                                        <td style="text-align: center;" onclick="event.stopPropagation();">
                                            <input type="checkbox" class="coupon-select-cb" value="<?= htmlspecialchars((string)$p['id']) ?>" onchange="window.updateBulkSelectionState()" style="accent-color: #E50919; cursor: pointer;">
                                        </td>

                                        <td>
                                            <div class="code-badge-wrap">
                                                <span><?= htmlspecialchars((string)$p['code']) ?></span>
                                                <button type="button" class="code-badge-copy-btn" onclick="window.copyToClipboard('<?= htmlspecialchars((string)$p['code']) ?>', event)" title="Copy Code">
                                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                                                </button>
                                            </div>
                                            <div style="margin-top: 6px;">
                                                <?php if ($showInCart): ?>
                                                    <span style="font-size: 10px; font-weight: 700; background: rgba(34, 197, 94, 0.12); color: #4ADE80; border: 1px solid rgba(34, 197, 94, 0.28); padding: 2px 7px; border-radius: 999px; display: inline-block;">&#10003; Shown in Cart</span>
                                                <?php else: ?>
                                                    <span style="font-size: 10px; font-weight: 700; background: rgba(245, 158, 11, 0.12); color: #FBBF24; border: 1px solid rgba(245, 158, 11, 0.28); padding: 2px 7px; border-radius: 999px; display: inline-block;">Private Shareable</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>

                                        <td>
                                            <div style="font-weight: 700; color: #FFFFFF;"><?= htmlspecialchars($offerTitle) ?></div>
                                            <div style="font-size: 11.5px; color: #A1A1AA; margin-top: 2px;"><?= htmlspecialchars((string)($p['campaign_name'] ?? 'General Storewide')) ?></div>
                                        </td>

                                        <td>
                                            <?php if ($type === 'PERCENTAGE'): ?>
                                                <span class="badge-discount-percent"><?= $val ?>% OFF</span>
                                                <?php if ($maxDiscRupees > 0): ?>
                                                    <div style="font-size: 10.5px; color: #A1A1AA; margin-top: 4px;">Max cap ₹<?= number_format($maxDiscRupees) ?></div>
                                                <?php endif; ?>
                                            <?php elseif ($type === 'FIXED_AMOUNT' || $type === 'FIXED'): ?>
                                                <span class="badge-discount-fixed">₹<?= number_format($val / 100) ?> OFF</span>
                                            <?php elseif ($type === 'FREE_SHIPPING'): ?>
                                                <span class="badge-discount-shipping">
                                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>
                                                    <span>Free Shipping</span>
                                                </span>
                                            <?php elseif ($type === 'BUY_X_GET_Y'): ?>
                                                <span class="badge-discount-bogo">
                                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 12 20 22 4 22 4 12"></polyline><rect x="2" y="7" width="20" height="5"></rect><line x1="12" y1="22" x2="12" y2="7"></line></svg>
                                                    <span>Buy 2 Get 1</span>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge-discount-percent">Promo</span>
                                            <?php endif; ?>
                                        </td>

                                        <td style="font-weight: 600; color: #D4D4D8;"><?= $minRupees > 0 ? '₹' . number_format($minRupees) : '<span style="color:#71717A;">None</span>' ?></td>

                                        <td>
                                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                                                <span style="font-size: 12px; font-weight: 600;"><?= $used ?> / <?= $limit > 0 ? $limit : '∞' ?></span>
                                                <?php if ($limit > 0): ?>
                                                    <span style="font-size: 11px; color: #A1A1AA;"><?= $pctUsed ?>%</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="progress-bar-container">
                                                <div class="progress-bar-fill" style="width: <?= $pctUsed ?>%; background: <?= ($pctUsed >= 90 && $limit > 0) ? '#EF4444' : '#22C55E' ?>;"></div>
                                            </div>
                                        </td>

                                        <td style="font-weight: 600; color: #FFFFFF;">₹<?= number_format($discountGiven) ?></td>

                                        <td style="font-size: 12px; color: #D4D4D8;"><?= $expiryStr ?></td>

                                        <td>
                                            <?php if ($status === 'ACTIVE'): ?>
                                                <span class="badge-status-active"><span style="width: 5px; height: 5px; border-radius: 50%; background: #22C55E;"></span> Active</span>
                                            <?php elseif ($status === 'EXPIRED'): ?>
                                                <span class="badge-status-expired"><span style="width: 5px; height: 5px; border-radius: 50%; background: #D97706;"></span> Expired</span>
                                            <?php elseif ($status === 'SCHEDULED'): ?>
                                                <span class="badge-status-scheduled"><span style="width: 5px; height: 5px; border-radius: 50%; background: #F59E0B;"></span> Scheduled</span>
                                            <?php elseif ($status === 'EXHAUSTED'): ?>
                                                <span class="badge-status-exhausted"><span style="width: 5px; height: 5px; border-radius: 50%; background: #EF4444;"></span> Exhausted</span>
                                            <?php else: ?>
                                                <span class="badge-status-inactive"><span style="width: 5px; height: 5px; border-radius: 50%; background: #A1A1AA;"></span> Inactive</span>
                                            <?php endif; ?>
                                        </td>

                                        <td style="text-align: right; padding-right: 12px;" onclick="event.stopPropagation();">
                                            <div style="display: inline-flex; align-items: center; gap: 6px; justify-content: flex-end;">
                                                <button type="button" class="btn-share-pill" onclick="window.openShareCouponModal('<?= htmlspecialchars((string)$p['id']) ?>', event)" title="Share link & WhatsApp promo">
                                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line></svg>
                                                    <span>Share</span>
                                                </button>
                                                <div class="action-dropdown-wrap">
                                                    <button type="button" class="action-dots-btn" onclick="window.toggleRowMenu('<?= htmlspecialchars((string)$p['id']) ?>', event)" title="More options">
                                                        &bull;&bull;&bull;
                                                    </button>
                                                    <div id="rowMenu_<?= htmlspecialchars((string)$p['id']) ?>" class="action-dropdown-menu" style="width: 195px;">
                                                        <button type="button" class="action-menu-item" onclick="window.openCouponDetailsDrawer('<?= htmlspecialchars((string)$p['id']) ?>')">
                                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                                            <span>View Analytics</span>
                                                        </button>
                                                        <button type="button" class="action-menu-item" onclick="window.openEditCouponModal('<?= htmlspecialchars((string)$p['id']) ?>')">
                                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                                            <span>Edit Coupon</span>
                                                        </button>
                                                        <button type="button" class="action-menu-item" onclick="window.duplicateCouponAction('<?= htmlspecialchars((string)$p['id']) ?>')">
                                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                                                            <span>Duplicate</span>
                                                        </button>
                                                        <button type="button" class="action-menu-item" onclick="window.openShareCouponModal('<?= htmlspecialchars((string)$p['id']) ?>', event)">
                                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line></svg>
                                                            <span>Share Offer Link</span>
                                                        </button>
                                                        <?php if ($isExpired || $status === 'INACTIVE'): ?>
                                                        <button type="button" class="action-menu-item" onclick="window.renewCouponAction('<?= htmlspecialchars((string)$p['id']) ?>')">
                                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"></polyline><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path></svg>
                                                            <span style="color: #4ADE80; font-weight: 600;">Renew (+30 Days)</span>
                                                        </button>
                                                        <?php endif; ?>
                                                        <div style="height: 1px; background: #141418; margin: 4px 0;"></div>
                                                        <button type="button" class="action-menu-item" onclick="window.toggleCouponStatus('<?= htmlspecialchars((string)$p['id']) ?>', <?= $p['is_active'] ? 0 : 1 ?>)">
                                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                                                            <span><?= $p['is_active'] ? 'Disable Coupon' : 'Enable Coupon' ?></span>
                                                        </button>
                                                        <button type="button" class="action-menu-item danger" onclick="window.deleteCouponAction('<?= htmlspecialchars((string)$p['id']) ?>', '<?= htmlspecialchars(addslashes((string)$p['code'])) ?>')">
                                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                                            <span>Delete Coupon</span>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>

                            <div id="couponsEmptyState" class="coupons-empty-state">
                                <div style="font-size: 15px; font-weight: 700; color: #FFFFFF; margin-bottom: 4px;"><?= $cntAll === 0 ? 'No coupons created yet' : 'No coupons match your filters' ?></div>
                                <div style="font-size: 12.5px; color: #A1A1AA; margin-bottom: 14px;"><?= $cntAll === 0 ? 'Publish your first discount or shareable coupon link.' : 'Try clearing search or switching status filters.' ?></div>
                                <?php if ($cntAll === 0): ?>
                                    <button type="button" class="btn-header-primary" onclick="window.openCreateCouponModal()">+ Create Coupon</button>
                                <?php else: ?>
                                    <button type="button" class="btn-header-secondary" onclick="window.resetCouponFilters()" style="border-color: #E50919; color: #FF5C6A;">Reset Filters</button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Pagination Footer -->
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-top: 18px; padding-top: 16px; border-top: 1px solid #141418; font-size: 12.5px; color: #A1A1AA;">
                            <div id="couponsShowingText">Showing 0 of 0 coupons</div>
                            <div style="display: flex; align-items: center; gap: 16px;">
                                <div style="display: flex; align-items: center; gap: 6px;">
                                    <span>Rows per page</span>
                                    <select id="couponsPerPageSelect" class="filter-select" onchange="window.changeCouponsPerPage(this.value)" style="padding: 4px 8px; font-size: 12px;">
                                        <option value="10" selected>10</option>
                                        <option value="25">25</option>
                                        <option value="50">50</option>
                                    </select>
                                </div>
                                <div id="couponsPaginationControls" style="display: flex; gap: 4px; align-items: center;"></div>
                            </div>
                        </div>
                    </div>

                </div>

            <?php endif; ?>

            </div> <!-- /.gov-content-wrap -->

            <?php if (!$isSuperAdmin): ?>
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
                    <a href="orders.php" class="btn-save-changes" style="display: inline-flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 12px 20px; font-size: 14px; font-weight: 600; text-decoration: none; border-radius: 10px; margin-top: 0;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                        <span>Return to Orders</span>
                    </a>
                </div>
            </div>
            <?php endif; ?>

        </main>
    </div>

    <!-- Hidden POST Forms for One-Click & Bulk Actions -->
    <form method="POST" action="promotions.php" id="actionForm" style="display: none;">
        <input type="hidden" name="action" id="formActionVal">
        <input type="hidden" name="id" id="formIdVal">
        <input type="hidden" name="ids" id="formIdsVal">
        <input type="hidden" name="active" id="formActiveVal">
    </form>

    <!-- MODAL 1: CREATE / EDIT COUPON (CLEAN MODERN UI) -->
    <div class="modal-backdrop-custom" id="createCouponModal">
        <div class="modal-card-custom" style="max-width: 620px; border-radius: 18px; box-shadow: 0 25px 60px rgba(0,0,0,0.18);">
            <div class="modal-header-custom" style="padding: 20px 24px; border-bottom: 1px solid rgba(255, 255, 255, 0.11); display: flex; justify-content: space-between; align-items: flex-start; background: #0A0A0D; border-top-left-radius: 18px; border-top-right-radius: 18px;">
                <div>
                    <h3 id="modalCouponTitle" style="font-family: 'Inter', 'Plus Jakarta Sans', system-ui, sans-serif; font-size: 21px; font-weight: 700; color: #FFFFFF; margin: 0; letter-spacing: -0.01em;">Create Discount Coupon</h3>
                    <p style="font-size: 13px; color: #A1A1AA; margin: 4px 0 0 0;">Create a promotional discount code for your customers to use at checkout.</p>
                </div>
                <button type="button" onclick="window.closeCreateCouponModal()" style="background: none; border: none; font-size: 24px; line-height: 1; cursor: pointer; color: #A1A1AA; padding: 4px; border-radius: 6px; transition: color 0.15s;" onmouseover="this.style.color='#FFFFFF'" onmouseout="this.style.color='#A1A1AA'">&times;</button>
            </div>

            <form method="POST" action="promotions.php" id="createCouponForm" oninput="window.updateCouponLiveSummary()">
                <input type="hidden" name="action" id="modalCouponAction" value="create_coupon">
                <input type="hidden" name="id" id="modalCouponId" value="">

                <div class="modal-body-custom" style="padding: 22px 24px; max-height: calc(88vh - 140px); overflow-y: auto;">
                    
                    <!-- Card 1: Coupon Code & Name -->
                    <div class="coupon-form-group-card">
                        <div class="coupon-form-group-title">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>
                            <span>Coupon Code &amp; Details</span>
                        </div>

                        <label style="display: block; font-size: 12px; font-weight: 700; color: #D4D4D8; margin-bottom: 5px;">Coupon Code *</label>
                        <div style="display: flex; gap: 8px; align-items: stretch; margin-bottom: 14px;">
                            <input type="text" name="code" id="couponCodeInp" required placeholder="e.g. PROBIRD15" class="form-control" style="font-family: monospace; font-size: 15px; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; border-radius: 10px; padding: 10px 14px; border: 1.5px solid rgba(255, 255, 255, 0.11); background: #08080A; flex: 1;">
                            <button type="button" onclick="window.autoGenCode()" class="btn-header-secondary" style="font-size: 12.5px; font-weight: 600; white-space: nowrap; border-radius: 10px; padding: 0 16px; background: #141418; border: 1px solid rgba(255, 255, 255, 0.11); color: #FF5C6A; display: flex; align-items: center; gap: 6px;">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
                                <span>Generate Code</span>
                            </button>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                            <div>
                                <label style="display: block; font-size: 12px; font-weight: 600; color: #D4D4D8; margin-bottom: 4px;">Offer Title</label>
                                <input type="text" name="name" id="couponNameInp" placeholder="e.g. Season Kickoff 15% Off" class="form-control" style="border-radius: 8px; font-size: 13px; border: 1px solid rgba(255, 255, 255, 0.11); background: #08080A;">
                            </div>
                            <div>
                                <label style="display: block; font-size: 12px; font-weight: 600; color: #D4D4D8; margin-bottom: 4px;">Campaign Tag</label>
                                <input type="text" name="campaign_name" id="couponCampaignSelect" value="General Storewide Promotion" placeholder="e.g. Cricket Season Sale" class="form-control" style="border-radius: 8px; font-size: 13px; border: 1px solid rgba(255, 255, 255, 0.11); background: #08080A;">
                            </div>
                        </div>

                        <div style="margin-bottom: 12px;">
                            <label style="display: block; font-size: 12px; font-weight: 600; color: #D4D4D8; margin-bottom: 4px;">Customer Promo Note (Optional)</label>
                            <input type="text" name="description" id="couponDescInp" placeholder="Shown on shareable coupon landing card..." class="form-control" style="border-radius: 8px; font-size: 13px; border: 1px solid rgba(255, 255, 255, 0.11); background: #08080A;">
                        </div>

                        <div style="margin-top: 10px; padding: 12px; background: #08080A; border-radius: 10px; border: 1px solid rgba(255, 255, 255, 0.11);">
                            <label style="display: block; font-size: 12px; font-weight: 700; color: #FFFFFF; margin-bottom: 6px;">Visibility &amp; Sharing Mode</label>
                            <div style="display: flex; gap: 16px; align-items: center; flex-wrap: wrap;">
                                <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; color: #D4D4D8; cursor: pointer;">
                                    <input type="radio" name="show_in_cart" id="modalShowInCartYes" value="1" checked style="accent-color: #E50919; width: 16px; height: 16px;">
                                    <span>Public (Show in Checkout + Shareable Link)</span>
                                </label>
                                <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; color: #D4D4D8; cursor: pointer;">
                                    <input type="radio" name="show_in_cart" id="modalShowInCartNo" value="0" style="accent-color: #E50919; width: 16px; height: 16px;">
                                    <span>Private (Shareable Link / Secret Code Only)</span>
                                </label>
                            </div>
                            <span style="font-size: 11px; color: #A1A1AA; margin-top: 5px; display: block;">Every coupon gets a shareable link (/coupon/CODE). Private codes stay hidden until shared.</span>
                        </div>
                    </div>

                    <!-- Card 2: Discount Benefit (Segmented Buttons) -->
                    <div class="coupon-form-group-card">
                        <div class="coupon-form-group-title">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><path d="M12 6v12M15 9.5H10.5a2 2 0 0 0 0 4h3a2 2 0 0 1 0 4H9"></path></svg>
                            <span>Discount Benefit *</span>
                        </div>
                        
                        <!-- Segmented Pill Selector -->
                        <input type="hidden" name="discount_type" id="modalDiscountType" value="PERCENTAGE">
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px; margin-bottom: 14px;" id="discountTypeSelectorGroup">
                            <button type="button" class="discount-pill-btn active" data-type="PERCENTAGE" onclick="window.selectDiscountType('PERCENTAGE')">
                                <span style="font-size: 15px; font-weight: 700;">%</span>
                                <span>Percentage</span>
                            </button>
                            <button type="button" class="discount-pill-btn" data-type="FIXED_AMOUNT" onclick="window.selectDiscountType('FIXED_AMOUNT')">
                                <span style="font-size: 15px; font-weight: 700;">₹</span>
                                <span>Fixed Amount</span>
                            </button>
                            <button type="button" class="discount-pill-btn" data-type="FREE_SHIPPING" onclick="window.selectDiscountType('FREE_SHIPPING')">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>
                                <span>Free Shipping</span>
                            </button>
                        </div>

                        <!-- Dynamic Discount Value + Max Cap Inputs -->
                        <div id="modalDiscountValBox" style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                            <div>
                                <label style="display: block; font-size: 12px; font-weight: 600; color: #D4D4D8; margin-bottom: 4px;" id="modalDiscountValLabel">Discount Percentage (% OFF)</label>
                                <div style="position: relative;">
                                    <input type="number" name="discount_value" id="modalDiscountValInput" value="15" min="1" max="100" required class="form-control" style="border-radius: 8px; font-size: 16px; font-weight: 700; padding: 8px 60px 8px 12px; border: 1px solid rgba(255, 255, 255, 0.11);">
                                    <span id="modalDiscountUnitAddon" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); font-size: 12.5px; font-weight: 700; color: #A1A1AA; pointer-events: none;">% OFF</span>
                                </div>
                            </div>
                            <div id="modalDiscountCapBox">
                                <label style="display: block; font-size: 12px; font-weight: 600; color: #D4D4D8; margin-bottom: 4px;">Max Discount Cap (₹)</label>
                                <div style="position: relative;">
                                    <span style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); font-size: 13px; font-weight: 600; color: #A1A1AA;">₹</span>
                                    <input type="number" name="max_discount_rupees" id="couponMaxDiscInp" value="0" min="0" placeholder="0 = No Cap" class="form-control" style="border-radius: 8px; font-size: 14px; font-weight: 600; padding: 8px 12px 8px 24px; border: 1px solid rgba(255, 255, 255, 0.11);">
                                </div>
                                <span style="font-size: 10.5px; color: #A1A1AA; margin-top: 3px; display: block;">0 = Unlimited percentage savings</span>
                            </div>
                        </div>

                        <div id="modalFreeShippingNotice" style="display: none; background: rgba(229, 9, 25, 0.14); border: 1px solid rgba(229, 9, 25, 0.36); border-radius: 8px; padding: 10px 14px; font-size: 13px; color: #FF5C6A; align-items: center; gap: 8px;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            <span>Applies 100% free delivery to customer carts at checkout.</span>
                        </div>
                    </div>

                    <!-- Card 3: Requirements & Usage Limits -->
                    <div class="coupon-form-group-card">
                        <div class="coupon-form-group-title">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 14"></polyline></svg>
                            <span>Usage Limits &amp; Requirements</span>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 12px;">
                            <div>
                                <label style="display: block; font-size: 12px; font-weight: 600; color: #D4D4D8; margin-bottom: 4px;">Minimum Cart Value</label>
                                <div style="position: relative;">
                                    <span style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); font-size: 13px; font-weight: 600; color: #A1A1AA;">₹</span>
                                    <input type="number" name="minimum_order_rupees" id="couponMinCartInp" value="0" min="0" placeholder="0" class="form-control" style="border-radius: 8px; padding-left: 24px; font-size: 13px; border: 1px solid rgba(255, 255, 255, 0.11);">
                                </div>
                                <span style="font-size: 11px; color: #A1A1AA; margin-top: 3px; display: block;">Enter 0 for no minimum cart requirement</span>
                            </div>
                            <div>
                                <label style="display: block; font-size: 12px; font-weight: 600; color: #D4D4D8; margin-bottom: 4px;">Total Redemptions Cap</label>
                                <input type="number" name="usage_limit" id="couponUsageLimitInp" value="0" min="0" placeholder="0 = Unlimited" class="form-control" style="border-radius: 8px; font-size: 13px; border: 1px solid rgba(255, 255, 255, 0.11);">
                                <span style="font-size: 11px; color: #A1A1AA; margin-top: 3px; display: block;">0 = Unlimited redemptions</span>
                            </div>
                        </div>

                        <!-- Per-Customer Checkbox -->
                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 10px 12px; background: #08080A; border-radius: 8px; border: 1px solid rgba(255, 255, 255, 0.11); margin: 0;">
                            <input type="checkbox" id="couponPerCustomerLimit" checked onchange="document.getElementById('couponPerCustomerLimitVal').value = this.checked ? '1' : '0'" style="width: 16px; height: 16px; accent-color: #FF5C6A; cursor: pointer;">
                            <input type="hidden" name="per_customer_limit" id="couponPerCustomerLimitVal" value="1">
                            <div>
                                <div style="font-size: 13px; font-weight: 600; color: #FFFFFF;">Limit to 1 use per customer</div>
                                <div style="font-size: 11.5px; color: #A1A1AA;">Prevents a customer from redeeming this code repeatedly</div>
                            </div>
                        </label>
                    </div>

                    <!-- Card 4: Validity & Schedule -->
                    <div class="coupon-form-group-card">
                        <div class="coupon-form-group-title">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                            <span>Schedule &amp; Expiry</span>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1.4fr 1fr; gap: 14px; align-items: start;">
                            <div>
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                                    <label style="display: block; font-size: 12px; font-weight: 600; color: #D4D4D8; margin: 0;">Expiry Date</label>
                                    <label style="display: inline-flex; align-items: center; gap: 5px; font-size: 11.5px; color: #D4D4D8; cursor: pointer; margin: 0;">
                                        <input type="checkbox" id="couponNoExpiryCb" onchange="window.toggleNoExpiry(this.checked)" style="accent-color: #E50919; cursor: pointer;">
                                        <span>Never Expires</span>
                                    </label>
                                </div>
                                <input type="date" name="expires_at" id="couponExpiryInp" value="<?= date('Y-m-d', strtotime('+60 days')) ?>" class="form-control" style="border-radius: 8px; font-size: 13px; border: 1px solid rgba(255, 255, 255, 0.11); width: 100%;">
                                <span id="couponExpiryNote" style="font-size: 11px; color: #A1A1AA; margin-top: 3px; display: block;">Expires at end of day (23:59:59)</span>
                            </div>
                            <div>
                                <label style="display: block; font-size: 12px; font-weight: 600; color: #D4D4D8; margin-bottom: 4px;">Coupon Status</label>
                                <select name="status" id="couponStatusSelect" class="form-control" style="border-radius: 8px; font-size: 13px; border: 1px solid rgba(255, 255, 255, 0.11); background: #08080A;">
                                    <option value="ACTIVE">Active (Live)</option>
                                    <option value="INACTIVE">Inactive (Paused)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Live Summary Preview Banner -->
                    <div style="background: #141418; border: 1px solid rgba(255, 255, 255, 0.11); border-radius: 12px; padding: 12px 16px; display: flex; align-items: flex-start; gap: 12px;">
                        <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(229, 9, 25, 0.14); display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: #FF5C6A;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>
                        </div>
                        <div>
                            <div style="font-size: 10.5px; font-weight: 700; color: #A1A1AA; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 2px;">Summary Preview</div>
                            <div id="couponLiveSummaryText" style="font-size: 13px; color: #FFFFFF; line-height: 1.45;">
                                Customers get <strong>15% OFF</strong> using code <strong style="font-family: monospace; color: #FF5C6A; background: rgba(255, 255, 255, 0.11); padding: 2px 6px; border-radius: 4px;">PROBIRD15</strong>.
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Modal Footer -->
                <div class="modal-footer-custom" style="padding: 16px 24px; border-top: 1px solid rgba(255, 255, 255, 0.11); display: flex; justify-content: flex-end; align-items: center; gap: 10px; background: #08080A; border-bottom-left-radius: 18px; border-bottom-right-radius: 18px;">
                    <button type="button" class="btn-header-secondary" onclick="window.closeCreateCouponModal()" style="padding: 9px 18px; font-size: 13px; border-radius: 10px;">Cancel</button>
                    <button type="submit" class="btn-header-primary" style="padding: 9px 22px; font-size: 13px; border-radius: 10px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        <span id="modalSubmitBtnText">Publish Coupon</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 4: COUPON DETAILS DRAWER -->
    <div class="modal-backdrop-custom" id="couponDetailsDrawer">
        <div class="modal-card-custom" style="max-width: 600px;">
            <div class="modal-header-custom">
                <div>
                    <h3 style="font-size: 17px; font-weight: 800; color: #FFFFFF; margin: 0;" id="drawerTitle">Coupon Analytics</h3>
                    <p style="font-size: 12px; color: #A1A1AA; margin: 2px 0 0 0;" id="drawerSub">Redemption performance and sharing details.</p>
                </div>
                <button type="button" onclick="document.getElementById('couponDetailsDrawer').style.display='none'" style="background: none; border: none; font-size: 22px; cursor: pointer; color: #A1A1AA;">&times;</button>
            </div>
            <div class="modal-body-custom" id="drawerBody"></div>
            <div class="modal-footer-custom">
                <button type="button" class="btn-header-secondary" onclick="document.getElementById('couponDetailsDrawer').style.display='none'">Close</button>
            </div>
        </div>
    </div>

    <!-- MODAL 5: SHAREABLE COUPON KIT MODAL -->
    <div class="modal-backdrop-custom" id="shareCouponModal">
        <div class="modal-card-custom" style="max-width: 540px;">
            <div class="modal-header-custom">
                <div>
                    <h3 style="font-size: 18px; font-weight: 800; color: #FFFFFF; margin: 0;">Share Coupon &amp; Direct Link</h3>
                    <p style="font-size: 12.5px; color: #A1A1AA; margin: 3px 0 0 0;">Customers who open this link automatically unlock the offer at checkout.</p>
                </div>
                <button type="button" onclick="window.closeShareCouponModal()" style="background: none; border: none; font-size: 22px; cursor: pointer; color: #A1A1AA;">&times;</button>
            </div>
            <div class="modal-body-custom">
                <div style="background: linear-gradient(135deg, rgba(229, 9, 25, 0.14) 0%, #141418 100%); border: 1px solid rgba(229, 9, 25, 0.35); border-radius: 14px; padding: 18px; margin-bottom: 18px; display: flex; justify-content: space-between; align-items: center; gap: 14px; flex-wrap: wrap;">
                    <div>
                        <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #FF5C6A;" id="shareCardMeta">Offer</div>
                        <div style="font-size: 22px; font-weight: 800; color: #FFFFFF; font-family: monospace; margin: 3px 0;" id="shareCardCode">PROBIRD15</div>
                        <div style="font-size: 12.5px; color: #D4D4D8;" id="shareCardBenefit">15% OFF</div>
                    </div>
                    <button type="button" class="btn-header-secondary" onclick="window.copyToClipboard(document.getElementById('shareCardCode').textContent)">Copy Code</button>
                </div>

                <label style="display: block; font-size: 12px; font-weight: 700; color: #D4D4D8; margin-bottom: 6px;">Shareable Auto-Apply Link</label>
                <div style="display: flex; gap: 8px; margin-bottom: 16px;">
                    <input type="text" id="shareLinkInput" readonly class="form-control" style="font-family: monospace; font-size: 12.5px; background: #08080A; border: 1px solid rgba(255,255,255,0.14); border-radius: 8px; color: #4ADE80; flex: 1;">
                    <button type="button" class="btn-header-primary" onclick="window.copyShareUrl()">Copy Link</button>
                </div>

                <label style="display: block; font-size: 12px; font-weight: 700; color: #D4D4D8; margin-bottom: 6px;">Promo Message (WhatsApp / SMS / Instagram)</label>
                <textarea id="sharePromoMsg" rows="3" class="form-control" style="font-size: 13px; background: #08080A; border: 1px solid rgba(255,255,255,0.14); border-radius: 8px; color: #FFFFFF; margin-bottom: 14px;"></textarea>

                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px;">
                    <button type="button" class="btn-header-secondary" style="justify-content: center;" onclick="window.copyShareMessage()">Copy Message</button>
                    <a id="shareWhatsappBtn" href="#" target="_blank" class="btn-header-secondary" style="justify-content: center; border-color: rgba(34, 197, 94, 0.35); color: #4ADE80;">WhatsApp</a>
                    <a id="shareOpenPreviewBtn" href="#" target="_blank" class="btn-header-secondary" style="justify-content: center;">Preview Page</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast Notification Element -->
    <div id="promoToast">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#22C55E" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
        <span id="promoToastMsg">Copied!</span>
    </div>

    <!-- Interactive JavaScript Logic -->
    <script>
    window.COUPONS_DATA = <?= json_encode(array_column($promos, null, 'id'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?> || {};
    window.COUPON_PAGINATION = { page: 1, perPage: 10, quickTab: 'ALL' };

    window.showToast = function(msg) {
        const toast = document.getElementById('promoToast');
        const txt = document.getElementById('promoToastMsg');
        if (toast && txt) {
            txt.textContent = msg;
            toast.style.display = 'flex';
            clearTimeout(window._toastTimer);
            window._toastTimer = setTimeout(() => { toast.style.display = 'none'; }, 2600);
        }
    };

    window.copyToClipboard = function(code, e) {
        if (e) e.stopPropagation();
        navigator.clipboard.writeText(code).then(() => {
            window.showToast('Copied coupon code "' + code + '"!');
        }).catch(() => {
            window.showToast('Coupon code: ' + code);
        });
    };

    window.buildShareUrl = function(code) {
        return window.location.origin + '/coupon/' + encodeURIComponent(String(code || '').trim().toUpperCase());
    };

    window.formatBenefitText = function(c) {
        const type = String(c.discount_type || 'PERCENTAGE').toUpperCase();
        const val = parseInt(c.discount_value || 0, 10);
        const maxR = Math.round((c.max_discount_amount || 0) / 100);
        if (type === 'PERCENTAGE') {
            return val + '% OFF' + (maxR > 0 ? ' (up to ₹' + maxR.toLocaleString('en-IN') + ')' : '');
        }
        if (type === 'FIXED_AMOUNT' || type === 'FIXED') {
            return '₹' + Math.round(val / 100).toLocaleString('en-IN') + ' OFF';
        }
        if (type === 'FREE_SHIPPING') return 'FREE Shipping';
        if (type === 'BUY_X_GET_Y') return 'Buy 2 Get 1 Free';
        return 'Special Discount';
    };

    window.shareCouponLink = function(code) {
        const url = window.buildShareUrl(code);
        navigator.clipboard.writeText(url).then(() => {
            window.showToast('Shareable link copied: ' + url);
        });
    };

    window.openShareCouponModal = function(id, e) {
        if (e) e.stopPropagation();
        const c = window.COUPONS_DATA ? window.COUPONS_DATA[id] : null;
        if (!c) return;
        const code = String(c.code || '').toUpperCase();
        const url = window.buildShareUrl(code);
        const benefit = window.formatBenefitText(c);
        const minR = Math.round((c.minimum_order_amount || 0) / 100);
        const minPart = minR > 0 ? ` on orders above ₹${minR.toLocaleString('en-IN')}` : '';
        const msg = `Play Strong with ProBird Sports! Use code ${code} for ${benefit}${minPart}, or tap here to auto-apply: ${url}`;

        document.getElementById('shareCardCode').textContent = code;
        document.getElementById('shareCardBenefit').textContent = benefit + (minR > 0 ? ` • Min. ₹${minR.toLocaleString('en-IN')}` : ' • No minimum order');
        document.getElementById('shareCardMeta').textContent = (parseInt(c.show_in_cart ?? 1, 10) === 1) ? 'Public + Shareable Link' : 'Private Shareable Link';
        document.getElementById('shareLinkInput').value = url;
        document.getElementById('sharePromoMsg').value = msg;
        document.getElementById('shareWhatsappBtn').href = 'https://wa.me/?text=' + encodeURIComponent(msg);
        document.getElementById('shareOpenPreviewBtn').href = url;
        document.getElementById('shareCouponModal').style.display = 'flex';
    };

    window.closeShareCouponModal = function() {
        document.getElementById('shareCouponModal').style.display = 'none';
    };

    window.copyShareUrl = function() {
        const val = document.getElementById('shareLinkInput')?.value || '';
        navigator.clipboard.writeText(val).then(() => window.showToast('Shareable link copied!'));
    };

    window.copyShareMessage = function() {
        const val = document.getElementById('sharePromoMsg')?.value || '';
        navigator.clipboard.writeText(val).then(() => window.showToast('Promo message copied!'));
    };

    window.autoGenCode = function() {
        const prefixes = ['PROBIRD', 'SPORT', 'MATCH', 'TEAM', 'VICTORY', 'SAVE'];
        const p = prefixes[Math.floor(Math.random() * prefixes.length)];
        const num = Math.floor(10 + Math.random() * 89);
        const inp = document.getElementById('couponCodeInp');
        if (inp) {
            inp.value = p + num;
            window.updateCouponLiveSummary();
        }
    };

    window.selectDiscountType = function(type) {
        const hiddenType = document.getElementById('modalDiscountType');
        if (hiddenType) hiddenType.value = type;

        document.querySelectorAll('.discount-pill-btn').forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('data-type') === type);
        });

        const valBox = document.getElementById('modalDiscountValBox');
        const capBox = document.getElementById('modalDiscountCapBox');
        const notice = document.getElementById('modalFreeShippingNotice');
        const lbl = document.getElementById('modalDiscountValLabel');
        const inp = document.getElementById('modalDiscountValInput');
        const addon = document.getElementById('modalDiscountUnitAddon');

        if (type === 'FREE_SHIPPING') {
            if (valBox) valBox.style.display = 'none';
            if (notice) notice.style.display = 'flex';
            if (inp) inp.required = false;
        } else {
            if (valBox) valBox.style.display = 'grid';
            if (notice) notice.style.display = 'none';
            if (inp) inp.required = true;

            if (type === 'PERCENTAGE') {
                if (capBox) capBox.style.display = 'block';
                if (lbl) lbl.textContent = 'Discount Percentage (% OFF)';
                if (addon) addon.textContent = '% OFF';
                if (inp) {
                    inp.max = 100;
                    if (!inp.value || parseInt(inp.value, 10) > 100) inp.value = 15;
                }
            } else if (type === 'FIXED_AMOUNT' || type === 'FIXED') {
                if (capBox) capBox.style.display = 'none';
                if (lbl) lbl.textContent = 'Flat Rupee Amount (₹ OFF)';
                if (addon) addon.textContent = '₹ OFF';
                if (inp) {
                    inp.removeAttribute('max');
                    if (!inp.value || parseInt(inp.value, 10) === 15) inp.value = 150;
                }
            }
        }
        window.updateCouponLiveSummary();
    };

    window.updateCouponLiveSummary = function() {
        const code = (document.getElementById('couponCodeInp')?.value || 'COUPON').trim().toUpperCase();
        const type = document.getElementById('modalDiscountType')?.value || 'PERCENTAGE';
        const val = document.getElementById('modalDiscountValInput')?.value || '15';
        const maxCap = parseInt(document.getElementById('couponMaxDiscInp')?.value || '0', 10);
        const minCart = parseInt(document.getElementById('couponMinCartInp')?.value || '0', 10);
        const expDate = document.getElementById('couponExpiryInp')?.value;
        const noExpiry = document.getElementById('couponNoExpiryCb')?.checked;
        const summaryEl = document.getElementById('couponLiveSummaryText');
        if (!summaryEl) return;

        let discountTxt = (type === 'PERCENTAGE') ? `<strong>${val}% OFF</strong>` + (maxCap > 0 ? ` (up to ₹${maxCap.toLocaleString('en-IN')})` : '') :
                          (type === 'FIXED_AMOUNT' || type === 'FIXED') ? `<strong>₹${val} OFF</strong>` :
                          (type === 'FREE_SHIPPING') ? `<strong>FREE Delivery</strong>` : `<strong>Discount</strong>`;
        let minTxt = minCart > 0 ? ` on orders over <strong>₹${minCart.toLocaleString('en-IN')}</strong>` : ' with no minimum order';
        let expTxt = noExpiry ? ' &bull; Never Expires' : (expDate ? ` &bull; Expires ${expDate}` : '');

        summaryEl.innerHTML = `Customers get ${discountTxt}${minTxt} using code <strong style="font-family: monospace; color: #FF5C6A; background: rgba(255, 255, 255, 0.11); padding: 2px 6px; border-radius: 4px;">${code}</strong>${expTxt}.`;
    };

    window.toggleNoExpiry = function(isNever) {
        const inp = document.getElementById('couponExpiryInp');
        const note = document.getElementById('couponExpiryNote');
        if (inp) {
            inp.disabled = isNever;
            if (isNever) {
                inp.dataset.prevVal = inp.value;
                inp.value = '';
            } else if (inp.dataset.prevVal) {
                inp.value = inp.dataset.prevVal;
            } else {
                const d = new Date();
                d.setDate(d.getDate() + 60);
                inp.value = d.toISOString().split('T')[0];
            }
        }
        if (note) {
            note.textContent = isNever ? 'Coupon will never expire' : 'Expires at end of day (23:59:59)';
        }
        window.updateCouponLiveSummary();
    };

    window.openCreateCouponModal = function() {
        const form = document.getElementById('createCouponForm');
        if (form) form.reset();

        document.getElementById('modalCouponAction').value = 'create_coupon';
        document.getElementById('modalCouponId').value = '';
        document.getElementById('modalCouponTitle').textContent = 'Create Discount Coupon';
        document.getElementById('modalSubmitBtnText').textContent = 'Publish Coupon';

        window.autoGenCode();
        window.selectDiscountType('PERCENTAGE');
        document.getElementById('modalDiscountValInput').value = '15';
        document.getElementById('couponMaxDiscInp').value = '0';
        document.getElementById('couponNameInp').value = '';
        document.getElementById('couponCampaignSelect').value = 'General Storewide Promotion';
        document.getElementById('couponDescInp').value = '';
        document.getElementById('modalShowInCartYes').checked = true;
        document.getElementById('couponMinCartInp').value = '0';
        document.getElementById('couponUsageLimitInp').value = '0';
        document.getElementById('couponPerCustomerLimit').checked = true;
        document.getElementById('couponPerCustomerLimitVal').value = '1';
        document.getElementById('couponStatusSelect').value = 'ACTIVE';

        const noExpCb = document.getElementById('couponNoExpiryCb');
        if (noExpCb) {
            noExpCb.checked = false;
            window.toggleNoExpiry(false);
        }

        window.updateCouponLiveSummary();
        document.getElementById('createCouponModal').style.display = 'flex';
    };

    window.openEditCouponModal = function(id) {
        const coupon = window.COUPONS_DATA ? window.COUPONS_DATA[id] : null;
        if (!coupon) return;

        const form = document.getElementById('createCouponForm');
        if (form) form.reset();

        document.getElementById('modalCouponAction').value = 'update_coupon';
        document.getElementById('modalCouponId').value = id;
        document.getElementById('modalCouponTitle').textContent = 'Edit Discount Coupon';
        document.getElementById('modalSubmitBtnText').textContent = 'Save Changes';

        document.getElementById('couponCodeInp').value = coupon.code || '';
        document.getElementById('couponNameInp').value = coupon.name || '';
        document.getElementById('couponCampaignSelect').value = coupon.campaign_name || 'General Storewide Promotion';
        document.getElementById('couponDescInp').value = coupon.description || '';

        const showInCart = (coupon.show_in_cart !== undefined && coupon.show_in_cart !== null) ? parseInt(coupon.show_in_cart, 10) : 1;
        document.getElementById(showInCart === 1 ? 'modalShowInCartYes' : 'modalShowInCartNo').checked = true;

        const dType = String(coupon.discount_type || 'PERCENTAGE').toUpperCase();
        window.selectDiscountType(dType === 'FIXED' ? 'FIXED_AMOUNT' : dType);

        if (dType === 'FIXED_AMOUNT' || dType === 'FIXED') {
            document.getElementById('modalDiscountValInput').value = coupon.discount_value ? Math.round(coupon.discount_value / 100) : 0;
        } else {
            document.getElementById('modalDiscountValInput').value = coupon.discount_value || 0;
        }

        document.getElementById('couponMaxDiscInp').value = Math.round((coupon.max_discount_amount || 0) / 100);
        document.getElementById('couponMinCartInp').value = Math.round((coupon.minimum_order_amount || 0) / 100);
        document.getElementById('couponUsageLimitInp').value = coupon.usage_limit || 0;

        const perCust = parseInt(coupon.per_customer_limit ?? 1, 10);
        document.getElementById('couponPerCustomerLimit').checked = perCust > 0;
        document.getElementById('couponPerCustomerLimitVal').value = perCust > 0 ? '1' : '0';

        const noExpCb = document.getElementById('couponNoExpiryCb');
        const isNever = !coupon.expires_at || coupon.expires_at === '' || String(coupon.expires_at).startsWith('0000');
        if (noExpCb) {
            noExpCb.checked = isNever;
            window.toggleNoExpiry(isNever);
        }
        if (!isNever && coupon.expires_at) {
            document.getElementById('couponExpiryInp').value = String(coupon.expires_at).split(' ')[0];
        }

        document.getElementById('couponStatusSelect').value = parseInt(coupon.is_active ?? 1, 10) === 1 ? 'ACTIVE' : 'INACTIVE';

        window.updateCouponLiveSummary();
        document.getElementById('createCouponModal').style.display = 'flex';
    };

    window.closeCreateCouponModal = function() {
        document.getElementById('createCouponModal').style.display = 'none';
    };

    // Bulk Selection & Actions
    window.getSelectedCouponIds = function() {
        return Array.from(document.querySelectorAll('.coupon-select-cb:checked')).map(cb => cb.value);
    };

    window.updateBulkSelectionState = function() {
        const count = window.getSelectedCouponIds().length;
        const lbl = document.getElementById('bulkBtnLabel');
        if (lbl) lbl.textContent = count > 0 ? `Bulk Actions (${count})` : 'Bulk Actions';
    };

    window.toggleAllCouponCheckboxes = function(checked) {
        document.querySelectorAll('#couponsTable tbody tr.coupon-row').forEach(row => {
            if (row.dataset.filteredOut !== '1') {
                const cb = row.querySelector('.coupon-select-cb');
                if (cb) cb.checked = checked;
            }
        });
        window.updateBulkSelectionState();
    };

    window.toggleBulkMenu = function(e) {
        if (e) e.stopPropagation();
        const menu = document.getElementById('bulkActionsDropdown');
        if (menu) menu.style.display = (menu.style.display === 'block') ? 'none' : 'block';
    };

    window.bulkSetStatus = function(statusStr) {
        const ids = window.getSelectedCouponIds();
        if (!ids.length) {
            window.showToast('Select at least one coupon first.');
            return;
        }
        document.getElementById('formActionVal').value = 'bulk_toggle';
        document.getElementById('formIdsVal').value = ids.join(',');
        document.getElementById('formActiveVal').value = (statusStr === 'ACTIVE') ? '1' : '0';
        document.getElementById('actionForm').submit();
    };

    window.bulkDeleteCoupons = function() {
        const ids = window.getSelectedCouponIds();
        if (!ids.length) {
            window.showToast('Select at least one coupon first.');
            return;
        }
        if (confirm(`Delete ${ids.length} selected coupon(s)? This cannot be undone.`)) {
            document.getElementById('formActionVal').value = 'bulk_delete';
            document.getElementById('formIdsVal').value = ids.join(',');
            document.getElementById('actionForm').submit();
        }
    };

    window.renewCouponAction = function(id) {
        document.getElementById('formActionVal').value = 'renew_coupon';
        document.getElementById('formIdVal').value = id;
        document.getElementById('actionForm').submit();
    };

    window.toggleRowMenu = function(id, e) {
        if (window.NutronyxDropdown) {
            window.NutronyxDropdown.toggle('rowMenu_' + id, e);
        }
    };

    window.toggleCouponStatus = function(id, activeState) {
        document.getElementById('formActionVal').value = 'toggle_active';
        document.getElementById('formIdVal').value = id;
        document.getElementById('formActiveVal').value = activeState;
        document.getElementById('actionForm').submit();
    };

    window.duplicateCouponAction = function(id) {
        document.getElementById('formActionVal').value = 'duplicate_coupon';
        document.getElementById('formIdVal').value = id;
        document.getElementById('actionForm').submit();
    };

    window.deleteCouponAction = function(id, code) {
        if (confirm('Are you sure you want to delete coupon "' + code + '"?')) {
            document.getElementById('formActionVal').value = 'delete_coupon';
            document.getElementById('formIdVal').value = id;
            document.getElementById('actionForm').submit();
        }
    };

    window.openCouponDetailsDrawer = function(id) {
        const coupon = window.COUPONS_DATA ? window.COUPONS_DATA[id] : null;
        if (!coupon) return;

        const code = String(coupon.code || '').toUpperCase();
        const campaign = coupon.campaign_name || 'General Storewide Promotion';
        const benefit = window.formatBenefitText(coupon);
        const status = String(coupon.effective_status || coupon.status || 'ACTIVE').toUpperCase();
        const minR = Math.round((coupon.minimum_order_amount || 0) / 100);
        const used = parseInt(coupon.usage_count || 0, 10);
        const limit = parseInt(coupon.usage_limit || 0, 10);
        const discGiven = Math.round((coupon.discount_given_amount || 0) / 100);
        const revGen = Math.round((coupon.revenue_generated_amount || 0) / 100);
        const expText = coupon.expires_at ? new Date(coupon.expires_at).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : 'Never Expires';
        const shareUrl = window.buildShareUrl(code);

        document.getElementById('drawerTitle').textContent = 'Coupon: ' + code;
        document.getElementById('drawerSub').textContent = (coupon.name || code) + ' • ' + campaign;
        document.getElementById('drawerBody').innerHTML = `
            <div style="background: #08080A; border: 1px solid rgba(255, 255, 255, 0.11); border-radius: 12px; padding: 16px; margin-bottom: 16px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <span style="font-size: 18px; font-weight: 800; font-family: monospace; color: #FFFFFF;">${code}</span>
                    <span class="badge-status-active">${status}</span>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 12.5px; color: #D4D4D8;">
                    <div>Benefit: <strong style="color:#FFFFFF;">${benefit}</strong></div>
                    <div>Min. Order: <strong style="color:#FFFFFF;">${minR > 0 ? '₹' + minR.toLocaleString('en-IN') : 'None'}</strong></div>
                    <div>Redemptions: <strong style="color:#FFFFFF;">${used} / ${limit > 0 ? limit : '∞'}</strong></div>
                    <div>Expiry: <strong style="color:#FFFFFF;">${expText}</strong></div>
                    <div>Discount Given: <strong style="color:#FF5C6A;">₹${discGiven.toLocaleString('en-IN')}</strong></div>
                    <div>Revenue Generated: <strong style="color:#4ADE80;">₹${revGen.toLocaleString('en-IN')}</strong></div>
                </div>
            </div>
            <h4 style="font-size: 12.5px; font-weight: 700; color: #FFFFFF; margin: 14px 0 8px 0;">Shareable Auto-Apply URL</h4>
            <div style="background: #141418; color: #4ADE80; padding: 11px 12px; border-radius: 8px; font-family: monospace; font-size: 12px; border: 1px solid rgba(255,255,255,0.1); word-break: break-all;">
                ${shareUrl}
            </div>
            <div style="margin-top: 16px; display: flex; gap: 8px; flex-wrap: wrap;">
                <button type="button" class="btn-header-primary" onclick="document.getElementById('couponDetailsDrawer').style.display='none'; window.openShareCouponModal('${id}')">Open Share Kit</button>
                <button type="button" class="btn-header-secondary" onclick="window.copyToClipboard('${code}')">Copy Code</button>
                <button type="button" class="btn-header-secondary" onclick="document.getElementById('couponDetailsDrawer').style.display='none'; window.openEditCouponModal('${id}')">Edit Coupon</button>
            </div>
        `;
        document.getElementById('couponDetailsDrawer').style.display = 'flex';
    };

    window.setQuickFilter = function(mode, btn) {
        window.COUPON_PAGINATION.quickTab = mode;
        window.COUPON_PAGINATION.page = 1;
        document.querySelectorAll('.promo-quick-tab').forEach(b => b.classList.remove('active'));
        if (btn) btn.classList.add('active');

        const stSel = document.getElementById('filterStatus');
        const visSel = document.getElementById('filterVisibility');
        if (mode === 'SECRET') {
            if (stSel) stSel.value = 'ALL';
            if (visSel) visSel.value = 'SECRET';
        } else {
            if (visSel) visSel.value = 'ALL';
            if (stSel) stSel.value = mode;
        }
        window.filterCouponsTable();
    };

    window.filterCouponsTable = function() {
        const q = (document.getElementById('couponSearchInp')?.value || '').toLowerCase().trim();
        const st = (document.getElementById('filterStatus')?.value || 'ALL');
        const tp = (document.getElementById('filterType')?.value || 'ALL');
        const vis = (document.getElementById('filterVisibility')?.value || 'ALL');
        const cp = (document.getElementById('filterCampaign')?.value || 'ALL').toLowerCase();

        document.querySelectorAll('#couponsTable tbody tr.coupon-row').forEach(row => {
            const code = (row.getAttribute('data-code') || '').toLowerCase();
            const name = (row.getAttribute('data-name') || '').toLowerCase();
            const desc = (row.getAttribute('data-desc') || '').toLowerCase();
            const camp = (row.getAttribute('data-campaign') || '').toLowerCase();
            const rType = row.getAttribute('data-type') || '';
            const rVis = row.getAttribute('data-visibility') || 'CART';
            const rStatus = row.getAttribute('data-status') || '';

            const matchQ = !q || code.includes(q) || name.includes(q) || desc.includes(q) || camp.includes(q);
            const matchSt = (st === 'ALL') || (rStatus === st);
            const matchTp = (tp === 'ALL') || (rType === tp);
            const matchVis = (vis === 'ALL') || (rVis === vis);
            const matchCp = (cp === 'all') || camp.includes(cp);

            row.dataset.filteredOut = (matchQ && matchSt && matchTp && matchVis && matchCp) ? '0' : '1';
        });

        window.COUPON_PAGINATION.page = 1;
        window.renderCouponsPagination();
    };

    window.changeCouponsPerPage = function(val) {
        window.COUPON_PAGINATION.perPage = parseInt(val, 10) || 10;
        window.COUPON_PAGINATION.page = 1;
        window.renderCouponsPagination();
    };

    window.goToCouponsPage = function(p) {
        window.COUPON_PAGINATION.page = p;
        window.renderCouponsPagination();
    };

    window.renderCouponsPagination = function() {
        const allRows = Array.from(document.querySelectorAll('#couponsTable tbody tr.coupon-row'));
        const matchingRows = allRows.filter(r => r.dataset.filteredOut !== '1');
        const total = matchingRows.length;
        const perPage = window.COUPON_PAGINATION.perPage;
        const totalPages = Math.max(1, Math.ceil(total / perPage));
        let page = Math.min(Math.max(1, window.COUPON_PAGINATION.page), totalPages);
        window.COUPON_PAGINATION.page = page;

        const startIdx = (page - 1) * perPage;
        const endIdx = startIdx + perPage;

        allRows.forEach(r => { r.style.display = 'none'; });
        matchingRows.slice(startIdx, endIdx).forEach(r => { r.style.display = ''; });

        const emptyEl = document.getElementById('couponsEmptyState');
        if (emptyEl) emptyEl.style.display = (total === 0) ? 'block' : 'none';

        const showingEl = document.getElementById('couponsShowingText');
        if (showingEl) {
            showingEl.textContent = total === 0
                ? 'Showing 0 coupons'
                : `Showing ${startIdx + 1}–${Math.min(endIdx, total)} of ${total} ${total === 1 ? 'coupon' : 'coupons'}`;
        }

        const ctrlEl = document.getElementById('couponsPaginationControls');
        if (ctrlEl) {
            let html = `<button type="button" class="btn-header-secondary" style="padding: 4px 9px; font-size: 11px; ${page <= 1 ? 'opacity:0.45;cursor:default;' : ''}" ${page <= 1 ? 'disabled' : `onclick="window.goToCouponsPage(${page - 1})"`}>&lt;</button>`;
            for (let i = 1; i <= totalPages; i++) {
                const cls = (i === page) ? 'btn-header-primary' : 'btn-header-secondary';
                html += `<button type="button" class="${cls}" style="padding: 4px 10px; font-size: 11px;" onclick="window.goToCouponsPage(${i})">${i}</button>`;
            }
            html += `<button type="button" class="btn-header-secondary" style="padding: 4px 9px; font-size: 11px; ${page >= totalPages ? 'opacity:0.45;cursor:default;' : ''}" ${page >= totalPages ? 'disabled' : `onclick="window.goToCouponsPage(${page + 1})"`}>&gt;</button>`;
            ctrlEl.innerHTML = html;
        }
    };

    window.resetCouponFilters = function() {
        if (document.getElementById('couponSearchInp')) document.getElementById('couponSearchInp').value = '';
        if (document.getElementById('filterStatus')) document.getElementById('filterStatus').value = 'ALL';
        if (document.getElementById('filterType')) document.getElementById('filterType').value = 'ALL';
        if (document.getElementById('filterVisibility')) document.getElementById('filterVisibility').value = 'ALL';
        if (document.getElementById('filterCampaign')) document.getElementById('filterCampaign').value = 'ALL';
        document.querySelectorAll('.promo-quick-tab').forEach(b => b.classList.toggle('active', b.dataset.quick === 'ALL'));
        window.filterCouponsTable();
    };

    window.exportCouponsCSV = function() {
        const esc = v => '"' + String(v ?? '').replace(/"/g, '""') + '"';
        let csv = 'Code,Title,Campaign,Type,Benefit,Min Order (INR),Redemptions,Limit,Discount Given (INR),Expiry,Status,Shareable Link\n';
        Object.values(window.COUPONS_DATA || {}).forEach(c => {
            const minR = Math.round((c.minimum_order_amount || 0) / 100);
            const givenR = Math.round((c.discount_given_amount || 0) / 100);
            csv += [
                esc(c.code),
                esc(c.name || ''),
                esc(c.campaign_name || ''),
                esc(c.discount_type),
                esc(window.formatBenefitText(c)),
                esc(minR),
                esc(c.usage_count || 0),
                esc(c.usage_limit || 'Unlimited'),
                esc(givenR),
                esc(c.expires_at || 'Never'),
                esc(c.effective_status || c.status || ''),
                esc(window.buildShareUrl(c.code || ''))
            ].join(',') + '\n';
        });
        const blob = new Blob([csv], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'probird_coupons_' + Date.now() + '.csv';
        a.click();
        window.showToast('Exported coupons CSV.');
    };

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.action-dropdown-wrap')) {
            document.querySelectorAll('.action-dropdown-menu.show').forEach(m => m.classList.remove('show'));
        }
        const bd = document.getElementById('bulkActionsDropdown');
        if (bd && !e.target.closest('#bulkActionsDropdown') && !e.target.closest('#bulkActionsBtn')) {
            bd.style.display = 'none';
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        window.updateCouponLiveSummary();
        window.renderCouponsPagination();
    });
    </script>
    <script src="../assets/js/admin.js?v=<?= filemtime(__DIR__ . '/../assets/js/admin.js') ?>"></script>
</body>
</html>
