<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use Nutronyx\Context;
use Nutronyx\Services\AuthService;
use Nutronyx\Services\InventoryService;

AuthService::requireAuth();

$activePage = 'inventory';
$activeWebsite = Context::getWebsite();
$successMsg = '';
$errorMsg = '';

// Handle Adjust Stock POST Action
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'adjust_stock') {
    try {
        $variantId = trim($_POST['variant_id'] ?? '');
        $delta = (int)($_POST['delta_quantity'] ?? 0);
        $reason = trim($_POST['reason'] ?? '');
        if ($reason === '') {
            $reason = 'Manual stock adjustment';
        }
        $reference = trim($_POST['reference_number'] ?? '');
        $adjType = $_POST['adjustment_type'] ?? 'increase';

        if ($adjType === 'decrease') {
            $delta = -abs($delta);
        } elseif ($adjType === 'increase') {
            $delta = abs($delta);
        }

        if (empty($variantId)) {
            throw new \InvalidArgumentException('Please select a product variant to adjust.');
        }

        InventoryService::adjustStock($variantId, $delta, $reason, $reference ?: null);
        $successMsg = "Stock successfully adjusted by " . ($delta > 0 ? "+{$delta}" : "{$delta}") . " units (" . htmlspecialchars($reason) . ").";
    } catch (\Throwable $e) {
        $errorMsg = 'Error adjusting stock: ' . $e->getMessage();
    }
}

// Handle Reconcile Stock POST Action
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reconcile_stock') {
    try {
        $variantId = trim($_POST['variant_id'] ?? '');
        $physicalCount = (int)($_POST['physical_quantity'] ?? 0);
        $reason = trim($_POST['reason'] ?? 'Physical stock count reconciliation');
        $approvedBy = trim($_POST['approved_by'] ?? 'Warehouse Supervisor');

        $recRes = InventoryService::reconcileStock($variantId, $physicalCount, $reason, $approvedBy);
        $successMsg = "Reconciliation completed. Discrepancy of {$recRes['discrepancy']} units applied to ledger.";
    } catch (\Throwable $e) {
        $errorMsg = 'Error reconciling stock: ' . $e->getMessage();
    }
}

// Handle Bulk Stock Update POST Action
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'bulk_update') {
    try {
        $variantIds = isset($_POST['selected_variant_ids']) ? explode(',', $_POST['selected_variant_ids']) : [];
        $variantIds = array_filter(array_map('trim', $variantIds));
        $bulkOp = $_POST['bulk_operation'] ?? 'adjust';

        if (empty($variantIds)) {
            throw new \InvalidArgumentException('Please select at least one item.');
        }

        if ($bulkOp === 'adjust') {
            $delta = (int)($_POST['bulk_delta'] ?? 0);
            $reason = trim($_POST['bulk_reason'] ?? 'Bulk stock adjustment');
            $cnt = InventoryService::bulkAdjustStock($variantIds, $delta, $reason);
            $successMsg = "Successfully adjusted stock for {$cnt} item(s).";
        } elseif ($bulkOp === 'threshold') {
            $threshold = (int)($_POST['bulk_threshold'] ?? 20);
            $cnt = InventoryService::bulkUpdateThreshold($variantIds, $threshold);
            $successMsg = "Successfully updated low-stock threshold for {$cnt} item(s).";
        }
    } catch (\Throwable $e) {
        $errorMsg = 'Error in bulk update: ' . $e->getMessage();
    }
}

// Handle CSV Export (Filtered vs Selected/All)
if (isset($_GET['export']) && $_GET['export'] === 'filtered_csv') {
    $allFiltered = InventoryService::getInventoryList(
        trim($_GET['search'] ?? ''),
        $_GET['category'] ?? null,
        $_GET['stock_status'] ?? null,
        $_GET['stock_health'] ?? null,
        $_GET['tab'] ?? 'all',
        1,
        5000
    );
    $filteredIds = array_column($allFiltered['items'] ?? [], 'variant_id');
    InventoryService::exportInventoryCsv(!empty($filteredIds) ? $filteredIds : ['__none__']);
    exit;
}

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $selectedIds = !empty($_GET['ids']) ? explode(',', $_GET['ids']) : null;
    InventoryService::exportInventoryCsv($selectedIds);
    exit;
}

// Handle AJAX Product Details
if (isset($_GET['ajax_product_id'])) {
    header('Content-Type: application/json; charset=utf-8');
    $details = InventoryService::getProductInventoryDetails($_GET['ajax_product_id']);
    echo json_encode($details ?: ['error' => 'Product not found']);
    exit;
}

// Query parameters
$search = trim($_GET['search'] ?? '');
$category = $_GET['category'] ?? null;
$stockStatus = $_GET['stock_status'] ?? null;
$stockHealth = $_GET['stock_health'] ?? null;
$tab = $_GET['tab'] ?? 'all';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = max(5, min(100, (int)($_GET['per_page'] ?? 10)));

$inventoryData = InventoryService::getInventoryList(
    $search,
    $category,
    $stockStatus,
    $stockHealth,
    $tab,
    $page,
    $perPage
);
$inventoryItems = $inventoryData['items'];
$tabCounts = $inventoryData['tab_counts'];

// Selected product for Right Details Pane (only if explicitly specified via ?product_id=)
$selectedProductId = !empty($_GET['product_id']) ? trim((string)$_GET['product_id']) : null;
$activeProductDetails = $selectedProductId ? InventoryService::getProductInventoryDetails($selectedProductId) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory & Stock &mdash; ProBird Sports Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css?v=20261217_pb4">
</head>
<body class="admin-body inventory-page-layout">

    <?php include __DIR__ . '/includes/header.php'; ?>

    <div class="admin-layout-container">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <main class="admin-main-stage">

            <!-- Alerts -->
            <?php if (!empty($successMsg)): ?>
                <div style="background: rgba(229, 9, 25, 0.14); border: 1px solid rgba(229, 9, 25, 0.36); color: #FF5C6A; border-radius: 10px; padding: 12px 18px; margin-bottom: 20px; font-weight: 500; font-size: 13.5px; display: flex; align-items: center; gap: 8px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    <span><?= htmlspecialchars($successMsg) ?></span>
                </div>
            <?php endif; ?>
            <?php if (!empty($errorMsg)): ?>
                <div style="background: rgba(239, 68, 68, 0.16); border: 1px solid rgba(239, 68, 68, 0.36); color: #F87171; border-radius: 10px; padding: 12px 18px; margin-bottom: 20px; font-weight: 500; font-size: 13.5px; display: flex; align-items: center; gap: 8px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                    <span><?= htmlspecialchars($errorMsg) ?></span>
                </div>
            <?php endif; ?>

            <!-- Page Header (Matching Mockup) -->
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px; flex-wrap: wrap; gap: 16px;">
                <div>
                    <h1 style="font-family: 'Inter', 'Plus Jakarta Sans', system-ui, sans-serif; font-size: 28px; font-weight: 700; color: #FFFFFF; margin: 0; letter-spacing: -0.02em;">Inventory &amp; Stock</h1>
                    <p style="font-size: 13.5px; color: #A1A1AA; margin-top: 4px; margin-bottom: 0;">Track stock levels, manage adjustments, and keep your inventory accurate.</p>
                </div>
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <button type="button" class="btn-emerald-outline" onclick="openBulkReconcileFromSelection()" style="height: 38px; padding: 0 14px; font-size: 13px;">
                        <span>Reconcile Count</span>
                    </button>
                    <button type="button" class="btn-emerald-outline" onclick="openReportsModal()" style="height: 38px; padding: 0 14px; font-size: 13px;">
                        <span>Stock Reports</span>
                    </button>
                    <button type="button" class="btn-emerald-brand" onclick="openAdjustModal('')" style="height: 38px; padding: 0 14px; font-size: 13px;">
                        <span>+ Adjust Stock</span>
                    </button>
                </div>
            </div>

            <!-- Tab Navigation Bar -->
            <?php
            $invTabBaseQuery = ($search !== '' ? '&search=' . urlencode($search) : '')
                . (!empty($category) ? '&category=' . urlencode($category) : '')
                . '&per_page=' . (int)$perPage;
            ?>
            <div class="order-tabs-bar" style="margin-bottom: 16px;">
                <a href="?tab=all<?= $invTabBaseQuery ?>" class="order-tab-btn <?= ($tab === 'all' || empty($tab)) ? 'active' : '' ?>">
                    <span>All Inventory</span>
                    <span class="order-tab-counter"><?= $tabCounts['all'] ?></span>
                </a>
                <a href="?tab=low_stock<?= $invTabBaseQuery ?>" class="order-tab-btn <?= ($tab === 'low_stock') ? 'active' : '' ?>">
                    <span>Low Stock</span>
                    <span class="order-tab-counter" style="background: rgba(245, 158, 11, 0.16); color: #FBBF24;"><?= $tabCounts['low_stock'] ?></span>
                </a>
                <a href="?tab=out_of_stock<?= $invTabBaseQuery ?>" class="order-tab-btn <?= ($tab === 'out_of_stock') ? 'active' : '' ?>">
                    <span>Out of Stock</span>
                    <span class="order-tab-counter" style="background: rgba(239, 68, 68, 0.16); color: #F87171;"><?= $tabCounts['out_of_stock'] ?></span>
                </a>
            </div>

            <!-- Filter Toolbar -->
            <div style="background: #0A0A0D; border: 1px solid rgba(255, 255, 255, 0.11); border-radius: 12px; padding: 14px 18px; margin-bottom: 16px;">
                <form method="GET" action="inventory.php" id="inventoryFilterForm" style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
                    <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
                    <input type="hidden" name="page" value="1">
                    <input type="hidden" name="per_page" value="<?= (int)$perPage ?>">

                    <!-- Search Input -->
                    <div style="position: relative; flex: 1; min-width: 240px;">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#A1A1AA" stroke-width="2" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); pointer-events: none;"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        <input type="text" name="search" placeholder="Search by product name, SKU or variant..." value="<?= htmlspecialchars($search) ?>" oninput="clearTimeout(window._invSearchT); window._invSearchT = setTimeout(() => this.form.submit(), 450);" onkeydown="if(event.key==='Enter'){ clearTimeout(window._invSearchT); this.form.submit(); }" style="width: 100%; padding: 8px 12px 8px 36px; border: 1px solid rgba(255, 255, 255, 0.11); border-radius: 8px; font-size: 13px; color: #FFFFFF; background: #0A0A0D; outline: none;">
                    </div>

                    <!-- Category Filter -->
                    <div style="min-width: 165px;">
                        <select name="category" onchange="document.getElementById('inventoryFilterForm').submit()" style="width: 100%; padding: 8px 12px; border: 1px solid rgba(255, 255, 255, 0.11); border-radius: 8px; font-size: 13px; color: #D4D4D8; background: #0A0A0D; outline: none;">
                            <option value="">Category: All Categories</option>
                            <?php
                            $invCategories = \Nutronyx\Services\ProductService::getCategories();
                            foreach ($invCategories as $invCat):
                            ?>
                                <option value="<?= htmlspecialchars($invCat['id']) ?>" <?= ($category === $invCat['id']) ? 'selected' : '' ?>><?= htmlspecialchars($invCat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Export CSV Button -->
                    <a href="inventory.php?export=filtered_csv&tab=<?= urlencode($tab) ?>&category=<?= urlencode((string)$category) ?>&search=<?= urlencode($search) ?>" class="btn-bulk-item" style="padding: 8px 14px; font-size: 13px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                        <span>Export CSV</span>
                    </a>

                    <?php if ($search || $category || $tab !== 'all'): ?>
                        <a href="inventory.php" style="font-size: 13px; color: #DC2626; text-decoration: none; font-weight: 500; margin-left: 4px;">Reset</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Bulk Actions Bar -->
            <div class="order-bulk-bar" id="inventoryBulkBar" style="display: none;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <input type="checkbox" class="nutronyx-checkbox" id="bulkSelectAllToggle" onchange="toggleAllInventoryCheckboxes(this.checked)">
                    <span class="bulk-selected-pill" id="selectedCountPill">0 selected</span>
                </div>

                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <button type="button" class="btn-bulk-item" onclick="openBulkAdjustFromSelection()">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="7 10 12 15 17 10"></polyline><polyline points="17 14 12 9 7 14"></polyline></svg>
                        <span>Adjust Stock</span>
                    </button>

                    <button type="button" class="btn-bulk-item" onclick="openBulkUpdateModal()">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><ellipse cx="12" cy="5" rx="9" ry="3"></ellipse><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path></svg>
                        <span>Bulk Update</span>
                    </button>

                    <button type="button" class="btn-bulk-item" onclick="openBulkReconcileFromSelection()">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        <span>Reconcile Count</span>
                    </button>

                    <button type="button" class="btn-bulk-item" onclick="exportSelectedInventory()">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                        <span>Export Selected</span>
                    </button>

                    <button type="button" class="btn-bulk-item" onclick="clearSelectedCheckboxes()" title="Clear selected checkboxes">
                        <span>&times; Clear</span>
                    </button>
                </div>
            </div>

            <!-- Split-Screen Workspace (Master Directory Table + Right Detail Column) -->
            <div class="inventory-split-layout">
                
                <!-- Master Column: Inventory Directory Table -->
                <div class="inventory-master-column">
                    <div style="background: #0A0A0D; border: 1px solid rgba(255, 255, 255, 0.11); border-radius: 14px; overflow: visible; box-shadow: 0 1px 3px rgba(0,0,0,0.02); position: relative;">
                        <div class="table-responsive" style="overflow: visible;">
                            <table class="dash-table" style="margin: 0;">
                                <thead>
                                    <tr style="background: #08080A; border-bottom: 1px solid rgba(255, 255, 255, 0.11);">
                                        <th style="width: 38px; padding-left: 16px;">
                                            <input type="checkbox" class="nutronyx-checkbox" id="selectAllMaster" onchange="toggleAllInventoryCheckboxes(this.checked)">
                                        </th>
                                        <th>Product / Variant</th>
                                        <th>SKU</th>
                                        <th>On Hand</th>
                                        <th>Available</th>
                                        <th style="text-align: right; padding-right: 16px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($inventoryItems)): ?>
                                        <tr>
                                            <td colspan="6" style="text-align: center; padding: 48px 20px; color: #A1A1AA;">
                                                <div style="font-size: 15px; font-weight: 600; color: #D4D4D8;">No inventory records found</div>
                                                <p style="font-size: 13px; margin-top: 4px;">No products match your filter parameters.</p>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php 
                                        $rowIdx = 0;
                                        foreach ($inventoryItems as $it): 
                                            $rowIdx++;
                                            $isSelected = ($it['product_id'] === $selectedProductId);
                                            $isChecked = false;
                                        ?>
                                            <tr class="inventory-table-row <?= $isSelected ? 'selected-inventory-row' : '' ?>" 
                                                data-product-id="<?= htmlspecialchars($it['product_id']) ?>" 
                                                onclick="if (!event.target.closest('input') && !event.target.closest('button') && !event.target.closest('a')) selectInventoryProduct('<?= htmlspecialchars($it['product_id']) ?>')">
                                                
                                                <td style="padding-left: 16px;" onclick="event.stopPropagation()">
                                                    <input type="checkbox" class="nutronyx-checkbox inventory-row-checkbox" value="<?= htmlspecialchars($it['variant_id']) ?>" data-product-id="<?= htmlspecialchars($it['product_id']) ?>" <?= $isChecked ? 'checked' : '' ?> onchange="updateInventoryBulkBar()">
                                                </td>
                                                <td>
                                                    <div style="display: flex; align-items: center; gap: 12px;">
                                                        <?php
                                                        $rawInvImg = trim((string)($it['product_image'] ?? ''));
                                                        $invThumb = ($rawInvImg !== '' && (str_starts_with($rawInvImg, 'http') || str_starts_with($rawInvImg, '/')))
                                                            ? $rawInvImg
                                                            : ($rawInvImg !== '' ? ('../' . $rawInvImg) : '../Probirdsports logo.png');
                                                        ?>
                                                        <img src="<?= htmlspecialchars($invThumb) ?>" alt="<?= htmlspecialchars($it['product_title']) ?>" style="width: 36px; height: 36px; border-radius: 6px; object-fit: cover; background: #141418; border: 1px solid rgba(255, 255, 255, 0.11); flex-shrink: 0;" onerror="this.onerror=null; this.src='../Probirdsports logo.png'">
                                                        <div>
                                                            <div style="font-weight: 600; color: #FFFFFF; font-size: 13.5px;">
                                                                <?= htmlspecialchars($it['product_title']) ?>
                                                            </div>
                                                            <div style="font-size: 12px; color: #A1A1AA;">
                                                                <?= htmlspecialchars($it['variant_title']) ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td style="font-size: 13px; color: #D4D4D8; font-weight: 500;">
                                                    <?= htmlspecialchars($it['sku']) ?>
                                                </td>
                                                <td style="font-weight: 600; color: #FFFFFF; font-size: 13.5px;">
                                                    <?= number_format((int)$it['on_hand']) ?>
                                                </td>
                                                <td style="font-weight: 600; color: #FF5C6A; font-size: 13.5px;">
                                                    <?= number_format((int)$it['available']) ?>
                                                </td>
                                                <td style="text-align: right; padding-right: 16px;" onclick="event.stopPropagation()">
                                                    <div class="action-dropdown-wrap">
                                                        <button type="button" class="action-dots-btn" onclick="toggleInventoryRowMenu('inv-menu-<?= htmlspecialchars($it['variant_id']) ?>', event)" title="More options">
                                                            &bull;&bull;&bull;
                                                        </button>
                                                        <div id="inv-menu-<?= htmlspecialchars($it['variant_id']) ?>" class="action-dropdown-menu" style="width: 185px;">
                                                            <button type="button" class="action-menu-item" onclick="openAdjustModal('<?= htmlspecialchars($it['variant_id']) ?>')">
                                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="7 10 12 15 17 10"></polyline><polyline points="17 14 12 9 7 14"></polyline></svg>
                                                                <span>Adjust Stock</span>
                                                            </button>
                                                            <button type="button" class="action-menu-item" onclick="selectInventoryProduct('<?= htmlspecialchars($it['product_id']) ?>')">
                                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                                                <span>View Details</span>
                                                            </button>
                                                            <a href="products.php?edit=<?= urlencode($it['product_id']) ?>" class="action-menu-item">
                                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                                                <span>Edit Product</span>
                                                            </a>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Footer Pagination -->
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 14px 18px; border-top: 1px solid rgba(255, 255, 255, 0.11); font-size: 13px; color: #A1A1AA; flex-wrap: wrap; gap: 10px;">
                            <div>
                                Showing <?= $inventoryData['from'] ?>–<?= $inventoryData['to'] ?> of <?= number_format($inventoryData['total_count']) ?> items
                            </div>

                            <div style="display: flex; align-items: center; gap: 12px;">
                                <div>
                                    Rows per page
                                    <select onchange="location.href='?<?= htmlspecialchars(http_build_query(array_merge($_GET, ['page' => 1, 'per_page' => ''])), ENT_QUOTES) ?>' + this.value" style="border: 1px solid rgba(255, 255, 255, 0.11); border-radius: 6px; padding: 3px 6px; font-size: 12px; margin-left: 4px; background: #0A0A0D; color: #E4E4E7; cursor: pointer;">
                                        <option value="10" <?= ($perPage == 10) ? 'selected' : '' ?>>10</option>
                                        <option value="25" <?= ($perPage == 25) ? 'selected' : '' ?>>25</option>
                                        <option value="50" <?= ($perPage == 50) ? 'selected' : '' ?>>50</option>
                                    </select>
                                </div>

                                <div style="display: flex; align-items: center; gap: 6px;">
                                    <?php $totalPages = max(1, (int)($inventoryData['total_pages'] ?? 1)); ?>
                                    <?php if ($page > 1): ?>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="page-num-btn" style="text-decoration: none;" title="Previous">&lt;</a>
                                    <?php else: ?>
                                        <span class="page-num-btn" style="opacity: 0.4; cursor: not-allowed; text-decoration: none;">&lt;</span>
                                    <?php endif; ?>

                                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $p])) ?>" class="page-num-btn <?= ($page === $p) ? 'active' : '' ?>" style="text-decoration: none;"><?= $p ?></a>
                                    <?php endfor; ?>

                                    <?php if ($page < $totalPages): ?>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="page-num-btn" style="text-decoration: none;" title="Next">&gt;</a>
                                    <?php else: ?>
                                        <span class="page-num-btn" style="opacity: 0.4; cursor: not-allowed; text-decoration: none;">&gt;</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Detail Column: Product Inventory Workspace (Matching Mockup) -->
                <div class="inventory-detail-column" id="inventoryDetailWorkspace" style="<?= empty($activeProductDetails) ? 'display: none;' : '' ?>">
                    <?php
                        $prod = $activeProductDetails['product'] ?? [];
                        $so = $activeProductDetails['stock_overview'] ?? [];
                        $vars = $activeProductDetails['variants'] ?? [];
                        $movs = $activeProductDetails['movements'] ?? [];
                        $ords = $activeProductDetails['orders'] ?? [];
                        $val = $activeProductDetails['valuation'] ?? [];
                    ?>
                        <!-- Header -->
                        <div class="inv-profile-header">
                            <div class="inv-header-info">
                                <?php
                                $rawDtImg = trim((string)($prod['image_url'] ?? ''));
                                $dtThumb = ($rawDtImg !== '' && (str_starts_with($rawDtImg, 'http') || str_starts_with($rawDtImg, '/')))
                                    ? $rawDtImg
                                    : ($rawDtImg !== '' ? ('../' . $rawDtImg) : '../Probirdsports logo.png');
                                ?>
                                <img src="<?= htmlspecialchars($dtThumb) ?>" alt="<?= htmlspecialchars((string)($prod['title'] ?? '')) ?>" id="dtProductImg" class="inv-product-thumb" onerror="this.onerror=null; this.src='../Probirdsports logo.png'">
                                <div>
                                    <h3 class="inv-header-title" id="dtProductTitle"><?= htmlspecialchars((string)($prod['title'] ?? '')) ?></h3>
                                    <p class="inv-header-sku">
                                        SKU: <span id="dtProductSku"><?= htmlspecialchars((string)($activeProductDetails['primary_sku'] ?? '')) ?></span>
                                    </p>
                                    <div style="margin-top: 4px;">
                                        <span class="stock-status-badge badge-in" id="dtProductStatus" style="font-size: 10.5px; padding: 1px 7px;">
                                            ● Active
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <button type="button" class="btn-bulk-item" onclick="closeInventoryWorkspace()" title="Close details panel" style="padding: 6px 10px;">✕</button>
                        </div>

                        <!-- Workspace Tabs -->
                        <div class="cust-workspace-tabs" style="margin-top: 8px;">
                            <button type="button" class="cust-workspace-tab-btn active" onclick="switchInvTab('inventory', this)">Inventory</button>
                            <button type="button" class="cust-workspace-tab-btn" onclick="switchInvTab('orders', this)">Orders (<span id="dtTabOrdersCount"><?= count($ords) ?></span>)</button>
                            <button type="button" class="cust-workspace-tab-btn" onclick="switchInvTab('movements', this)">Movements (<span id="dtTabMovementsCount"><?= count($movs) ?></span>)</button>
                            <button type="button" class="cust-workspace-tab-btn" onclick="switchInvTab('reports', this)">Valuation</button>
                        </div>

                        <!-- TAB 1: INVENTORY (Exact Match to Mockup) -->
                        <div id="inv-pane-inventory" class="inv-tab-pane">
                            
                            <!-- Stock Overview Section -->
                            <div style="display: flex; align-items: center; gap: 8px; margin-top: 4px; margin-bottom: 8px;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#E50919" stroke-width="2.2"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>
                                <span style="font-size: 14px; font-weight: 700; color: #FFFFFF;">Stock Overview</span>
                            </div>

                            <div class="inv-overview-strip" style="grid-template-columns: repeat(2, 1fr);">
                                <div class="inv-overview-tile">
                                    <div class="tile-label">On Hand</div>
                                    <div class="tile-value" id="dtOnHand"><?= number_format((int)($so['on_hand'] ?? 0)) ?></div>
                                </div>
                                <div class="inv-overview-tile available-box">
                                    <div class="tile-label">Available</div>
                                    <div class="tile-value" id="dtAvailable"><?= number_format((int)($so['available'] ?? 0)) ?></div>
                                </div>
                            </div>

                            <!-- Variants List Section -->
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                <span style="font-size: 14px; font-weight: 700; color: #FFFFFF;">Variants (<span id="dtVariantCount"><?= count($vars) ?></span>)</span>
                            </div>

                            <div style="background: #0A0A0D; border: 1px solid rgba(255, 255, 255, 0.11); border-radius: 8px; overflow: hidden; margin-bottom: 20px;">
                                <table class="dash-table" style="font-size: 12.5px; margin: 0;">
                                    <thead>
                                        <tr style="background: #08080A;">
                                            <th>Variant</th>
                                            <th>SKU</th>
                                            <th>On Hand</th>
                                            <th>Available</th>
                                        </tr>
                                    </thead>
                                    <tbody id="dtVariantsBody">
                                        <?php foreach ($vars as $v): ?>
                                            <tr>
                                                <td style="font-weight: 600; color: #FFFFFF;"><?= htmlspecialchars($v['variant_title']) ?></td>
                                                <td style="color: #A1A1AA; font-family: monospace; font-size: 11.5px;"><?= htmlspecialchars($v['sku']) ?></td>
                                                <td style="font-weight: 600; color: #FFFFFF;"><?= number_format((int)$v['on_hand']) ?></td>
                                                <td style="font-weight: 600; color: #FF5C6A;"><?= number_format((int)$v['available']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Quick Actions Section -->
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#A1A1AA" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                                <span style="font-size: 14px; font-weight: 700; color: #FFFFFF;">Quick Actions</span>
                            </div>

                            <div class="inv-quick-actions-grid">
                                <button type="button" class="btn-inv-action-solid" onclick="openAdjustModalForActiveProduct()">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="7 10 12 15 17 10"></polyline><polyline points="17 14 12 9 7 14"></polyline></svg>
                                    <span>Adjust Stock</span>
                                </button>
                                <a href="products.php?edit=<?= urlencode((string)($prod['id'] ?? '')) ?>" id="dtEditProductLink" class="btn-inv-action-outline" style="text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 6px;">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                    <span>Edit Product</span>
                                </a>
                            </div>

                            <!-- Recent Movements Section (Matching Mockup) -->
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#A1A1AA" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                                    <span style="font-size: 14px; font-weight: 700; color: #FFFFFF;">Recent Movements</span>
                                </div>
                                <button type="button" onclick="switchInvTab('movements')" style="border: none; background: none; font-size: 12.5px; font-weight: 600; color: #FF5C6A; cursor: pointer;">View All &rarr;</button>
                            </div>

                            <div class="inv-movement-list" id="dtRecentMovementsList">
                                <?php foreach (array_slice($movs, 0, 3) as $mv): 
                                    $isAdd = ($mv['quantity_delta'] >= 0);
                                    $sign = $isAdd ? '+' : '';
                                ?>
                                    <div class="inv-movement-item">
                                        <div class="inv-mov-left">
                                            <div class="inv-mov-icon <?= $isAdd ? 'added' : 'deducted' ?>">
                                                <?= $isAdd ? '↑' : '↓' ?>
                                            </div>
                                            <div>
                                                <div class="inv-mov-title"><?= $isAdd ? 'Stock Added' : 'Stock Deducted' ?></div>
                                                <div class="inv-mov-desc"><?= htmlspecialchars($mv['reason']) ?></div>
                                            </div>
                                        </div>
                                        <div class="inv-mov-right">
                                            <div class="inv-mov-delta <?= $isAdd ? 'positive' : 'negative' ?>">
                                                <?= $sign ?><?= (int)$mv['quantity_delta'] ?> units
                                            </div>
                                            <div class="inv-mov-time">
                                                <?= date('M j, Y, h:i A', strtotime($mv['created_at'])) ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                        </div>

                        <!-- TAB 2: ORDERS -->
                        <div id="inv-pane-orders" class="inv-tab-pane" style="display: none;">
                            <div style="font-size: 14px; font-weight: 700; color: #FFFFFF; margin-bottom: 12px;">Recent Orders Containing this Product</div>
                            <div id="dtOrdersList">
                                <?php if (empty($ords)): ?>
                                    <p style="font-size: 13px; color: #A1A1AA;">No orders found for this product.</p>
                                <?php else: ?>
                                    <?php foreach ($ords as $ord): ?>
                                        <div style="background: #08080A; border: 1px solid rgba(255, 255, 255, 0.11); border-radius: 8px; padding: 12px; margin-bottom: 10px;">
                                            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                                <div>
                                                    <a href="order-detail.php?id=<?= urlencode($ord['id']) ?>" style="font-weight: 700; color: #FF5C6A; text-decoration: none; font-size: 13.5px;">
                                                        <?= htmlspecialchars($ord['order_number']) ?>
                                                    </a>
                                                    <div style="font-size: 12px; color: #A1A1AA; margin-top: 2px;">
                                                        <?= date('M d, Y', strtotime($ord['created_at'])) ?> &bull; <?= (int)$ord['quantity'] ?> units
                                                    </div>
                                                </div>
                                                <div style="text-align: right;">
                                                    <div style="font-weight: 700; color: #FFFFFF; font-size: 13.5px;">
                                                        ₹<?= number_format((int)$ord['total_amount'] / 100, 0) ?>
                                                    </div>
                                                    <span class="stock-status-badge badge-in" style="font-size: 10px; padding: 1px 6px;">
                                                        <?= htmlspecialchars($ord['fulfillment_status'] ?? 'Delivered') ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- TAB 3: MOVEMENTS -->
                        <div id="inv-pane-movements" class="inv-tab-pane" style="display: none;">
                            <div style="font-size: 14px; font-weight: 700; color: #FFFFFF; margin-bottom: 12px;">Complete Stock Movement Ledger</div>
                            <div class="inv-movement-list" id="dtAllMovementsList">
                                <?php foreach ($movs as $mv): 
                                    $isAdd = ($mv['quantity_delta'] >= 0);
                                    $sign = $isAdd ? '+' : '';
                                ?>
                                    <div class="inv-movement-item">
                                        <div class="inv-mov-left">
                                            <div class="inv-mov-icon <?= $isAdd ? 'added' : 'deducted' ?>">
                                                <?= $isAdd ? '↑' : '↓' ?>
                                            </div>
                                            <div>
                                                <div class="inv-mov-title"><?= htmlspecialchars($mv['movement_type']) ?></div>
                                                <div class="inv-mov-desc"><?= htmlspecialchars($mv['reason']) ?></div>
                                                <div style="font-size: 11px; color: #A1A1AA; margin-top: 2px;">
                                                    Actor: <?= htmlspecialchars($mv['actor_email'] ?? 'system') ?>
                                                    <?= !empty($mv['reference_number']) ? ' &bull; Ref: ' . htmlspecialchars($mv['reference_number']) : '' ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="inv-mov-right">
                                            <div class="inv-mov-delta <?= $isAdd ? 'positive' : 'negative' ?>">
                                                <?= $sign ?><?= (int)$mv['quantity_delta'] ?> units
                                            </div>
                                            <div class="inv-mov-time">
                                                <?= date('M j, Y, h:i A', strtotime($mv['created_at'])) ?>
                                            </div>
                                            <div style="font-size: 11px; color: #A1A1AA; margin-top: 2px;">
                                                Bal: <?= number_format((int)$mv['balance_after']) ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- TAB 4: REPORTS -->
                        <div id="inv-pane-reports" class="inv-tab-pane" style="display: none;">
                            <div style="font-size: 14px; font-weight: 700; color: #FFFFFF; margin-bottom: 12px;">Stock Valuation & Turnover Metrics</div>
                            <div style="background: #08080A; border: 1px solid rgba(255, 255, 255, 0.11); border-radius: 8px; padding: 14px; margin-bottom: 12px;">
                                <div style="display: flex; justify-content: space-between; padding-bottom: 8px; border-bottom: 1px solid rgba(255, 255, 255, 0.11);">
                                    <span style="font-size: 13px; color: #A1A1AA;">Unit Cost Price</span>
                                    <span id="dtReportCostPrice" style="font-size: 13.5px; font-weight: 700; color: #FFFFFF;"><?= htmlspecialchars((string)($val['cost_price_formatted'] ?? '₹0.00')) ?></span>
                                </div>
                                <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid rgba(255, 255, 255, 0.11);">
                                    <span style="font-size: 13px; color: #A1A1AA;">On-Hand Stock</span>
                                    <span id="dtReportUnits" style="font-size: 13.5px; font-weight: 700; color: #FFFFFF;"><?= number_format((int)($val['total_units'] ?? 0)) ?> units</span>
                                </div>
                                <div style="display: flex; justify-content: space-between; padding-top: 8px;">
                                    <span style="font-size: 13px; font-weight: 700; color: #FF5C6A;">Total Stock Valuation</span>
                                    <span id="dtReportValuation" style="font-size: 15px; font-weight: 700; color: #FF5C6A;"><?= htmlspecialchars((string)($val['total_valuation_formatted'] ?? '₹0.00')) ?></span>
                                </div>
                            </div>

                            <div style="background: #0A0A0D; border: 1px solid rgba(255, 255, 255, 0.11); border-radius: 8px; padding: 14px;">
                                <div style="font-size: 13px; font-weight: 600; color: #D4D4D8; margin-bottom: 6px;">Inventory Health Diagnostics</div>
                                <p style="font-size: 12.5px; color: #A1A1AA; margin: 0; line-height: 1.5;">
                                    Stock level currently has <strong id="dtReportAvailable"><?= number_format((int)($so['available'] ?? 0)) ?></strong> available units ready for dispatch and bulk institutional allocations.
                                </p>
                            </div>
                        </div>

                </div>

            </div>

        </main>
    </div>

    <!-- Adjust Stock Modal -->
    <div class="modal-overlay" id="adjustStockModal">
        <div class="modal-card" style="max-width: 520px;">
            <div class="modal-header">
                <h3 class="modal-title">Adjust Stock Level</h3>
                <button type="button" class="modal-close-btn" onclick="window.NutronyxModal.close('adjustStockModal')">&times;</button>
            </div>
            <form method="POST" action="inventory.php">
                <input type="hidden" name="action" value="adjust_stock">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">Product Variant *</label>
                        <select name="variant_id" id="modalAdjustVariantSelect" required class="form-control">
                            <?php foreach ($inventoryItems as $it): ?>
                                <option value="<?= htmlspecialchars($it['variant_id']) ?>">
                                    <?= htmlspecialchars($it['product_title']) ?> - <?= htmlspecialchars($it['variant_title']) ?> (<?= htmlspecialchars($it['sku']) ?>) - Curr: <?= (int)$it['on_hand'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Adjustment Type</label>
                            <select name="adjustment_type" class="form-control">
                                <option value="increase">Increase (+ Stock)</option>
                                <option value="decrease">Decrease (- Stock)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Quantity *</label>
                            <input type="number" name="delta_quantity" required min="1" placeholder="e.g. 50" class="form-control">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Adjustment Reason *</label>
                        <input type="text" name="reason" required placeholder="e.g. Damaged goods write-off, New stock arrival" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-bulk-item" onclick="window.NutronyxModal.close('adjustStockModal')">Cancel</button>
                    <button type="submit" class="btn-inv-action-solid">Apply Adjustment</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Bulk Update Modal -->
    <div class="modal-overlay" id="bulkUpdateModal">
        <div class="modal-card" style="max-width: 500px;">
            <div class="modal-header">
                <h3 class="modal-title">Bulk Stock Update</h3>
                <button type="button" class="modal-close-btn" onclick="window.NutronyxModal.close('bulkUpdateModal')">&times;</button>
            </div>
            <form method="POST" action="inventory.php">
                <input type="hidden" name="action" value="bulk_update">
                <input type="hidden" name="selected_variant_ids" id="bulkModalVariantIds" value="">
                <div class="modal-body">
                    <p style="font-size: 13px; color: #D4D4D8; margin-top: 0;">Apply batch adjustments to <strong id="bulkSelectedCountText">3 selected items</strong>:</p>

                    <div class="form-group">
                        <label class="form-label">Operation Type</label>
                        <select name="bulk_operation" class="form-control" onchange="toggleBulkOpFields(this.value)">
                            <option value="adjust">Add / Deduct Stock (+ / -)</option>
                            <option value="threshold">Update Low Stock Alert Threshold</option>
                        </select>
                    </div>

                    <div id="bulkAdjustFields">
                        <div class="form-group">
                            <label class="form-label">Quantity Delta (+ to increase, - to decrease)</label>
                            <input type="number" name="bulk_delta" value="50" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Adjustment Reason</label>
                            <input type="text" name="bulk_reason" value="Bulk stock receipt" class="form-control">
                        </div>
                    </div>

                    <div id="bulkThresholdFields" style="display: none;">
                        <div class="form-group">
                            <label class="form-label">New Low-Stock Threshold</label>
                            <input type="number" name="bulk_threshold" value="30" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-bulk-item" onclick="window.NutronyxModal.close('bulkUpdateModal')">Cancel</button>
                    <button type="submit" class="btn-inv-action-solid">Apply to All Selected</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Inventory Reports Modal -->
    <div class="modal-overlay" id="inventoryReportsModal">
        <div class="modal-card" style="max-width: 580px;">
            <div class="modal-header">
                <h3 class="modal-title">Inventory Reports & Accounting</h3>
                <button type="button" class="modal-close-btn" onclick="window.NutronyxModal.close('inventoryReportsModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <a href="inventory.php?export=csv" class="inv-overview-tile" style="text-decoration: none; display: block;">
                        <div class="tile-label">Export All Stock</div>
                        <div style="font-weight: 700; color: #FF5C6A; font-size: 14px; margin-top: 4px;">Download CSV &rarr;</div>
                        <div style="font-size: 11px; color: #A1A1AA; margin-top: 4px;">Full catalogue on-hand, reserved, and threshold report.</div>
                    </a>
                    <a href="inventory.php?tab=low_stock&export=csv" class="inv-overview-tile" style="text-decoration: none; display: block;">
                        <div class="tile-label">Low Stock Reorder</div>
                        <div style="font-weight: 700; color: #FBBF24; font-size: 14px; margin-top: 4px;">Download CSV &rarr;</div>
                        <div style="font-size: 11px; color: #A1A1AA; margin-top: 4px;">Procurement replenishment list for warehouse restocking.</div>
                    </a>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-bulk-item" onclick="window.NutronyxModal.close('inventoryReportsModal')">Close</button>
            </div>
        </div>
    </div>

    <!-- Reconcile Physical Stock Count Modal -->
    <div class="modal-overlay" id="reconcileStockModal">
        <div class="modal-card" style="max-width: 520px;">
            <div class="modal-header">
                <h3 class="modal-title">Reconcile Physical Stock Count</h3>
                <button type="button" class="modal-close-btn" onclick="window.NutronyxModal.close('reconcileStockModal')">&times;</button>
            </div>
            <form method="POST" action="inventory.php">
                <input type="hidden" name="action" value="reconcile_stock">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">Product Variant *</label>
                        <select name="variant_id" id="modalReconcileVariantSelect" required class="form-control">
                            <?php foreach ($inventoryItems as $it): ?>
                                <option value="<?= htmlspecialchars($it['variant_id']) ?>">
                                    <?= htmlspecialchars($it['product_title']) ?> - <?= htmlspecialchars($it['variant_title']) ?> (<?= htmlspecialchars($it['sku']) ?>) - System: <?= (int)$it['on_hand'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Verified Physical Count *</label>
                            <input type="number" name="physical_quantity" min="0" required placeholder="e.g. 42" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Verified By</label>
                            <input type="text" name="approved_by" value="Warehouse Supervisor" class="form-control">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Reconciliation Notes</label>
                        <input type="text" name="reason" value="Physical stock count reconciliation" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-bulk-item" onclick="window.NutronyxModal.close('reconcileStockModal')">Cancel</button>
                    <button type="submit" class="btn-inv-action-solid">Save Physical Count</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Client-Side Interactive Controller -->
    <script>
        let currentActiveProductId = '<?= htmlspecialchars($selectedProductId ?? '') ?>';
        let currentActiveFirstVariantId = '<?= htmlspecialchars((string)($vars[0]['variant_id'] ?? '')) ?>';

        function selectInventoryProduct(productId) {
            currentActiveProductId = productId;

            // Highlight table rows for selected product
            document.querySelectorAll('.inventory-table-row').forEach(r => {
                if (r.getAttribute('data-product-id') === productId) {
                    r.classList.add('selected-inventory-row');
                } else {
                    r.classList.remove('selected-inventory-row');
                }
            });

            // Show drawer
            const workspace = document.getElementById('inventoryDetailWorkspace');
            workspace.style.display = 'flex';

            // Fetch product inventory bundle via AJAX
            fetch('inventory.php?ajax_product_id=' + encodeURIComponent(productId))
                .then(res => res.json())
                .then(data => {
                    if (data.error || !data.product) {
                        console.error(data.error);
                        return;
                    }

                    const p = data.product;
                    const so = data.stock_overview || {};
                    const vars = data.variants || [];
                    const movs = data.movements || [];
                    const ords = data.orders || [];
                    const val = data.valuation || {};

                    currentActiveFirstVariantId = (vars[0] && vars[0].variant_id) ? vars[0].variant_id : '';

                    // Ensure active product variants exist in Adjust & Reconcile select dropdowns
                    ['modalAdjustVariantSelect', 'modalReconcileVariantSelect'].forEach(selId => {
                        const sel = document.getElementById(selId);
                        if (!sel) return;
                        vars.forEach(v => {
                            if (!Array.from(sel.options).some(opt => opt.value === v.variant_id)) {
                                const opt = document.createElement('option');
                                opt.value = v.variant_id;
                                opt.textContent = `${p.title} - ${v.variant_title} (${v.sku}) - Curr: ${v.on_hand || 0}`;
                                sel.appendChild(opt);
                            }
                        });
                    });

                    // Header
                    document.getElementById('dtProductTitle').textContent = p.title;
                    document.getElementById('dtProductSku').textContent = data.primary_sku || 'PBS-SKU-001';
                    const imgElem = document.getElementById('dtProductImg');
                    if (imgElem) {
                        const rawImg = (p.image_url || '').trim();
                        imgElem.src = rawImg
                            ? ((rawImg.startsWith('http') || rawImg.startsWith('/')) ? rawImg : ('../' + rawImg))
                            : '../Probirdsports logo.png';
                        imgElem.alt = p.title;
                    }

                    // Stock Overview Tiles
                    const ohEl = document.getElementById('dtOnHand');
                    if (ohEl) ohEl.textContent = Number(so.on_hand || 0).toLocaleString();
                    const resEl = document.getElementById('dtReserved');
                    if (resEl) resEl.textContent = Number(so.reserved || 0).toLocaleString();
                    const avEl = document.getElementById('dtAvailable');
                    if (avEl) avEl.textContent = Number(so.available || 0).toLocaleString();
                    const editLink = document.getElementById('dtEditProductLink');
                    if (editLink) editLink.href = 'products.php?edit=' + encodeURIComponent(productId);

                    // Variants Table
                    const vcEl = document.getElementById('dtVariantCount');
                    if (vcEl) vcEl.textContent = vars.length.toString();
                    let varsHtml = '';
                    vars.forEach(v => {
                        varsHtml += `
                            <tr>
                                <td style="font-weight: 600; color: #FFFFFF;">${escapeHtml(v.variant_title)}</td>
                                <td style="color: #A1A1AA; font-family: monospace; font-size: 11.5px;">${escapeHtml(v.sku)}</td>
                                <td style="font-weight: 600; color: #FFFFFF;">${Number(v.on_hand || 0).toLocaleString()}</td>
                                <td style="font-weight: 600; color: #FF5C6A;">${Number(v.available || 0).toLocaleString()}</td>
                            </tr>
                        `;
                    });
                    const vbEl = document.getElementById('dtVariantsBody');
                    if (vbEl) vbEl.innerHTML = varsHtml;

                    // Tab Counts
                    const ocEl = document.getElementById('dtTabOrdersCount');
                    if (ocEl) ocEl.textContent = ords.length.toString();
                    const mcEl = document.getElementById('dtTabMovementsCount');
                    if (mcEl) mcEl.textContent = movs.length.toString();

                    // Recent Movements List (Overview Snippet)
                    let movsHtml = '';
                    movs.slice(0, 3).forEach(m => {
                        const isAdd = (m.quantity_delta >= 0);
                        const sign = isAdd ? '+' : '';
                        const dateStr = new Date(m.created_at).toLocaleString('en-IN', { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' });
                        movsHtml += `
                            <div class="inv-movement-item">
                                <div class="inv-mov-left">
                                    <div class="inv-mov-icon ${isAdd ? 'added' : 'deducted'}">
                                        ${isAdd ? '↑' : '↓'}
                                    </div>
                                    <div>
                                        <div class="inv-mov-title">${isAdd ? 'Stock Added' : 'Stock Deducted'}</div>
                                        <div class="inv-mov-desc">${escapeHtml(m.reason || '')}</div>
                                    </div>
                                </div>
                                <div class="inv-mov-right">
                                    <div class="inv-mov-delta ${isAdd ? 'positive' : 'negative'}">
                                        ${sign}${Number(m.quantity_delta || 0)} units
                                    </div>
                                    <div class="inv-mov-time">${escapeHtml(dateStr)}</div>
                                </div>
                            </div>
                        `;
                    });
                    const recentMovEl = document.getElementById('dtRecentMovementsList');
                    if (recentMovEl) {
                        recentMovEl.innerHTML = movsHtml || '<p style="font-size: 12.5px; color: #A1A1AA; margin: 0;">No recent movements logged.</p>';
                    }

                    // Complete Movements Tab
                    const allMovEl = document.getElementById('dtAllMovementsList');
                    if (allMovEl) {
                        if (movs.length === 0) {
                            allMovEl.innerHTML = '<p style="font-size: 13px; color: #A1A1AA; margin: 0;">No stock movements recorded for this product.</p>';
                        } else {
                            let allMovHtml = '';
                            movs.forEach(m => {
                                const isAdd = (m.quantity_delta >= 0);
                                const sign = isAdd ? '+' : '';
                                const dateStr = new Date(m.created_at).toLocaleString('en-IN', { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' });
                                allMovHtml += `
                                    <div class="inv-movement-item">
                                        <div class="inv-mov-left">
                                            <div class="inv-mov-icon ${isAdd ? 'added' : 'deducted'}">
                                                ${isAdd ? '↑' : '↓'}
                                            </div>
                                            <div>
                                                <div class="inv-mov-title">${escapeHtml(m.movement_type || (isAdd ? 'ADDED' : 'DEDUCTED'))}</div>
                                                <div class="inv-mov-desc">${escapeHtml(m.reason || '')}</div>
                                                <div style="font-size: 11px; color: #A1A1AA; margin-top: 2px;">
                                                    Actor: ${escapeHtml(m.actor_email || 'system')}${m.reference_number ? ' &bull; Ref: ' + escapeHtml(m.reference_number) : ''}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="inv-mov-right">
                                            <div class="inv-mov-delta ${isAdd ? 'positive' : 'negative'}">${sign}${Number(m.quantity_delta || 0)} units</div>
                                            <div class="inv-mov-time">${escapeHtml(dateStr)}</div>
                                            <div style="font-size: 11px; color: #A1A1AA; margin-top: 2px;">Bal: ${Number(m.balance_after || 0).toLocaleString()}</div>
                                        </div>
                                    </div>
                                `;
                            });
                            allMovEl.innerHTML = allMovHtml;
                        }
                    }

                    // Orders Tab
                    const ordersEl = document.getElementById('dtOrdersList');
                    if (ordersEl) {
                        if (ords.length === 0) {
                            ordersEl.innerHTML = '<p style="font-size: 13px; color: #A1A1AA;">No orders found for this product.</p>';
                        } else {
                            let ordsHtml = '';
                            ords.forEach(ord => {
                                const ordDate = new Date(ord.created_at).toLocaleDateString('en-IN', { month: 'short', day: 'numeric', year: 'numeric' });
                                const amt = Math.round((ord.total_amount || 0) / 100).toLocaleString('en-IN');
                                ordsHtml += `
                                    <div style="background: #08080A; border: 1px solid rgba(255, 255, 255, 0.11); border-radius: 8px; padding: 12px; margin-bottom: 10px;">
                                        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                            <div>
                                                <a href="order-detail.php?id=${encodeURIComponent(ord.id)}" style="font-weight: 700; color: #FF5C6A; text-decoration: none; font-size: 13.5px;">
                                                    ${escapeHtml(ord.order_number)}
                                                </a>
                                                <div style="font-size: 12px; color: #A1A1AA; margin-top: 2px;">
                                                    ${escapeHtml(ordDate)} &bull; ${Number(ord.quantity || 1)} units
                                                </div>
                                            </div>
                                            <div style="text-align: right;">
                                                <div style="font-weight: 700; color: #FFFFFF; font-size: 13.5px;">₹${amt}</div>
                                                <span class="stock-status-badge badge-in" style="font-size: 10px; padding: 1px 6px;">
                                                    ${escapeHtml(ord.fulfillment_status || 'Delivered')}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                `;
                            });
                            ordersEl.innerHTML = ordsHtml;
                        }
                    }

                    // Valuation Tab
                    const repCost = document.getElementById('dtReportCostPrice');
                    if (repCost) repCost.textContent = val.cost_price_formatted || '₹0.00';
                    const repUnits = document.getElementById('dtReportUnits');
                    if (repUnits) repUnits.textContent = Number(val.total_units || 0).toLocaleString() + ' units';
                    const repVal = document.getElementById('dtReportValuation');
                    if (repVal) repVal.textContent = val.total_valuation_formatted || '₹0.00';
                    const repAvail = document.getElementById('dtReportAvailable');
                    if (repAvail) repAvail.textContent = Number(so.available || 0).toLocaleString();
                })
                .catch(err => console.error(err));
        }

        function closeInventoryWorkspace() {
            document.getElementById('inventoryDetailWorkspace').style.display = 'none';
            document.querySelectorAll('.inventory-table-row').forEach(r => r.classList.remove('selected-inventory-row'));
        }

        function switchInvTab(tabName, btnElem) {
            document.querySelectorAll('.cust-workspace-tab-btn').forEach(btn => btn.classList.remove('active'));
            if (btnElem) {
                btnElem.classList.add('active');
            } else {
                document.querySelectorAll('.cust-workspace-tab-btn').forEach(btn => {
                    if (btn.textContent.trim().toLowerCase().includes(tabName)) btn.classList.add('active');
                });
            }

            document.querySelectorAll('.inv-tab-pane').forEach(p => p.style.display = 'none');
            const target = document.getElementById('inv-pane-' + tabName);
            if (target) target.style.display = 'block';
        }

        function toggleInventoryRowMenu(menuId, event) {
            if (window.NutronyxDropdown) {
                window.NutronyxDropdown.toggle(menuId, event);
            }
        }
        window.toggleRowMenu = toggleInventoryRowMenu;

        // Checkbox & Bulk Actions
        function toggleAllInventoryCheckboxes(checked) {
            document.querySelectorAll('.inventory-row-checkbox').forEach(cb => cb.checked = checked);
            updateInventoryBulkBar();
        }

        function clearSelectedCheckboxes() {
            document.querySelectorAll('.inventory-row-checkbox').forEach(cb => cb.checked = false);
            updateInventoryBulkBar();
        }

        function updateInventoryBulkBar() {
            const checked = document.querySelectorAll('.inventory-row-checkbox:checked');
            const bulkBar = document.getElementById('inventoryBulkBar');
            const pill = document.getElementById('selectedCountPill');

            if (checked.length > 0) {
                bulkBar.style.display = 'flex';
                pill.textContent = checked.length + ' selected';
            } else {
                bulkBar.style.display = 'none';
            }
        }

        function openBulkUpdateModal() {
            const checked = document.querySelectorAll('.inventory-row-checkbox:checked');
            const ids = Array.from(checked).map(c => c.value);
            document.getElementById('bulkModalVariantIds').value = ids.join(',');
            document.getElementById('bulkSelectedCountText').textContent = (ids.length > 0 ? ids.length : 'all') + ' selected item(s)';
            window.NutronyxModal.open('bulkUpdateModal');
        }

        function openBulkAdjustFromSelection() {
            openBulkUpdateModal();
        }

        function openBulkReconcileFromSelection() {
            const checked = document.querySelectorAll('.inventory-row-checkbox:checked');
            const recSel = document.getElementById('modalReconcileVariantSelect');
            if (recSel) {
                if (checked.length > 0 && checked[0].value) {
                    recSel.value = checked[0].value;
                } else if (currentActiveFirstVariantId) {
                    recSel.value = currentActiveFirstVariantId;
                }
            }
            window.NutronyxModal.open('reconcileStockModal');
        }

        function exportSelectedInventory() {
            const checked = document.querySelectorAll('.inventory-row-checkbox:checked');
            const ids = Array.from(checked).map(c => c.value);
            window.location.href = 'inventory.php?export=csv' + (ids.length > 0 ? '&ids=' + encodeURIComponent(ids.join(',')) : '');
        }

        function toggleBulkOpFields(op) {
            document.getElementById('bulkAdjustFields').style.display = (op === 'adjust') ? 'block' : 'none';
            document.getElementById('bulkThresholdFields').style.display = (op === 'threshold') ? 'block' : 'none';
        }

        function openAdjustModal(variantId) {
            if (variantId) {
                document.getElementById('modalAdjustVariantSelect').value = variantId;
            }
            window.NutronyxModal.open('adjustStockModal');
        }

        function openAdjustModalForActiveProduct() {
            if (currentActiveFirstVariantId) {
                document.getElementById('modalAdjustVariantSelect').value = currentActiveFirstVariantId;
            }
            window.NutronyxModal.open('adjustStockModal');
        }

        function openReportsModal() {
            window.NutronyxModal.open('inventoryReportsModal');
        }

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Close dropdowns on outside click
        window.addEventListener('click', (e) => {
            if (!e.target.closest('.action-dropdown-wrap')) {
                document.querySelectorAll('.action-dropdown-menu.show').forEach(m => m.classList.remove('show'));
            }
        });
    </script>
    <script src="../assets/js/admin.js?v=<?= filemtime(__DIR__ . '/../assets/js/admin.js') ?>"></script>
</body>
</html>