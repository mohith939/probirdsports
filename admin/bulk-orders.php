<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use Nutronyx\Context;
use Nutronyx\Services\AuthService;
use Nutronyx\Services\BulkOrderService;

AuthService::requireAuth();

$activePage = 'bulk_orders';
$activeWebsite = Context::getWebsite();
$notice = '';
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'update_bulk_order' && !empty($_POST['id'])) {
        $quotedRupees = (float)($_POST['quoted_amount_rupees'] ?? 0);
        $quotedPaise = max(0, (int)round($quotedRupees * 100));
        $status = (string)($_POST['status'] ?? 'QUOTED');
        $notes = (string)($_POST['admin_notes'] ?? '');
        if (BulkOrderService::updateOrder((string)$_POST['id'], $status, $quotedPaise, $notes)) {
            $notice = 'Bulk order quote updated successfully.';
        } else {
            $error = 'Failed to update bulk order.';
        }
    } elseif ($action === 'delete_bulk_order' && !empty($_POST['id'])) {
        if (BulkOrderService::deleteOrder((string)$_POST['id'])) {
            $notice = 'Bulk order request deleted.';
        } else {
            $error = 'Failed to delete bulk order.';
        }
    }
}

$statusFilter = strtoupper(trim((string)($_GET['status'] ?? 'ALL')));
$search = trim((string)($_GET['search'] ?? ''));

$data = BulkOrderService::getBulkOrders([
    'status' => $statusFilter,
    'search' => $search,
]);
$orders = $data['orders'];
$stats = $data['stats'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Orders &amp; Quotes &mdash; ProBird Sports Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        body.admin-body { background-color: #08080A !important; color: #FFFFFF; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; margin: 0; }
        .blk-stage { padding: clamp(20px, 2.5vw, 34px) clamp(20px, 3vw, 44px); }
        .blk-kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin: 22px 0; }
        .blk-kpi-card { background: #0A0A0D; border: 1px solid rgba(255,255,255,0.11); border-radius: 14px; padding: 18px 20px; }
        .blk-kpi-label { font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #A1A1AA; margin-bottom: 6px; }
        .blk-kpi-val { font-size: 26px; font-weight: 800; color: #FFFFFF; }
        .blk-tabs { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 18px; align-items: center; justify-content: space-between; }
        .blk-tab-group { display: flex; gap: 8px; flex-wrap: wrap; }
        .blk-tab { padding: 8px 14px; border-radius: 10px; font-size: 13px; font-weight: 600; text-decoration: none; background: #0A0A0D; color: #D4D4D8; border: 1px solid rgba(255,255,255,0.11); }
        .blk-tab.active { background: #E50919; color: #FFFFFF; border-color: #E50919; }
        .blk-table-card { background: #0A0A0D; border: 1px solid rgba(255,255,255,0.11); border-radius: 16px; overflow: hidden; }
        .blk-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .blk-table th { text-align: left; padding: 13px 16px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #A1A1AA; border-bottom: 1px solid rgba(255,255,255,0.1); background: #08080A; }
        .blk-table td { padding: 14px 16px; border-bottom: 1px solid rgba(255,255,255,0.06); vertical-align: middle; color: #E4E4E7; }
        .blk-table tr:hover td { background: rgba(255,255,255,0.02); }
        .blk-pill { display: inline-flex; align-items: center; gap: 5px; font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 999px; }
        .blk-pill.NEW { background: rgba(229,9,25,0.16); color: #FF5C6A; border: 1px solid rgba(229,9,25,0.35); }
        .blk-pill.QUOTED { background: rgba(245,158,11,0.16); color: #FBBF24; border: 1px solid rgba(245,158,11,0.35); }
        .blk-pill.APPROVED, .blk-pill.FULFILLED { background: rgba(34,197,94,0.16); color: #4ADE80; border: 1px solid rgba(34,197,94,0.35); }
        .blk-pill.CANCELLED { background: #141418; color: #A1A1AA; border: 1px solid rgba(255,255,255,0.12); }
        .blk-btn { padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 600; border: 1px solid rgba(255,255,255,0.14); background: #141418; color: #FFFFFF; cursor: pointer; }
        .blk-btn-primary { background: #E50919; border-color: #E50919; }
        .blk-modal-backdrop { position: fixed; inset: 0; background: rgba(0,0,0,0.7); display: none; align-items: center; justify-content: center; z-index: 9999; padding: 16px; }
        .blk-modal { background: #0A0A0D; border: 1px solid rgba(255,255,255,0.14); border-radius: 16px; width: 100%; max-width: 480px; padding: 24px; }
        .blk-input { width: 100%; box-sizing: border-box; background: #08080A; border: 1px solid rgba(255,255,255,0.12); border-radius: 8px; padding: 10px 12px; color: #FFFFFF; font-size: 13.5px; margin-top: 5px; }
    </style>
</head>
<body class="admin-body">
    <?php include __DIR__ . '/includes/header.php'; ?>

    <div class="admin-layout-container">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <main class="admin-main-stage">
            <div class="blk-stage">
                <div>
                    <h1 style="font-size: 26px; font-weight: 800; margin: 0; letter-spacing: -0.02em;">Bulk Orders &amp; Quotes</h1>
                    <p style="font-size: 13.5px; color: #A1A1AA; margin: 5px 0 0 0;">
                        Manage institutional and wholesale bulk quote requests submitted from the storefront.
                    </p>
                </div>

                <?php if ($notice !== ''): ?>
                    <div style="margin-top: 16px; padding: 12px 16px; border-radius: 10px; background: rgba(34,197,94,0.14); border: 1px solid rgba(34,197,94,0.35); color: #4ADE80; font-size: 13.5px; font-weight: 600;">
                        <?= htmlspecialchars($notice) ?>
                    </div>
                <?php endif; ?>
                <?php if ($error !== ''): ?>
                    <div style="margin-top: 16px; padding: 12px 16px; border-radius: 10px; background: rgba(239,68,68,0.16); border: 1px solid rgba(239,68,68,0.35); color: #F87171; font-size: 13.5px; font-weight: 600;">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <div class="blk-kpi-grid">
                    <div class="blk-kpi-card">
                        <div class="blk-kpi-label">Total Bulk Requests</div>
                        <div class="blk-kpi-val"><?= number_format($stats['total']) ?></div>
                    </div>
                    <div class="blk-kpi-card">
                        <div class="blk-kpi-label">New Requests</div>
                        <div class="blk-kpi-val" style="color: #FF5C6A;"><?= number_format($stats['new']) ?></div>
                    </div>
                    <div class="blk-kpi-card">
                        <div class="blk-kpi-label">Quoted</div>
                        <div class="blk-kpi-val" style="color: #FBBF24;"><?= number_format($stats['quoted']) ?></div>
                    </div>
                    <div class="blk-kpi-card">
                        <div class="blk-kpi-label">Approved / Fulfilled</div>
                        <div class="blk-kpi-val" style="color: #4ADE80;"><?= number_format($stats['approved']) ?></div>
                    </div>
                </div>

                <div class="blk-tabs">
                    <div class="blk-tab-group">
                        <?php foreach (['ALL' => 'All', 'NEW' => 'New', 'QUOTED' => 'Quoted', 'APPROVED' => 'Approved', 'FULFILLED' => 'Fulfilled'] as $k => $lbl): ?>
                            <a href="bulk-orders.php?status=<?= $k ?><?= $search !== '' ? '&search=' . urlencode($search) : '' ?>" class="blk-tab <?= $statusFilter === $k ? 'active' : '' ?>">
                                <?= $lbl ?>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <form method="GET" action="bulk-orders.php" style="display: flex; gap: 8px;">
                        <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>">
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search quote #, buyer, item..." style="background: #0A0A0D; border: 1px solid rgba(255,255,255,0.12); border-radius: 8px; padding: 8px 12px; color: #FFFFFF; font-size: 13px; width: 230px;">
                        <button type="submit" class="blk-btn">Search</button>
                    </form>
                </div>

                <div class="blk-table-card">
                    <div style="overflow-x: auto;">
                        <table class="blk-table">
                            <thead>
                                <tr>
                                    <th>Quote #</th>
                                    <th>Buyer &amp; Organization</th>
                                    <th>Contact</th>
                                    <th>Equipment &amp; Qty</th>
                                    <th>Quoted Price</th>
                                    <th>Status</th>
                                    <th style="text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($orders)): ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; padding: 48px 16px; color: #A1A1AA;">
                                            No bulk order requests found yet. Requests submitted from <code>/bulk-quote</code> will appear here.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($orders as $o):
                                        $quotedRs = ((int)($o['quoted_amount_paise'] ?? 0)) / 100;
                                    ?>
                                        <tr>
                                            <td>
                                                <div style="font-weight: 700; color: #FFFFFF; font-family: monospace;"><?= htmlspecialchars($o['quote_number']) ?></div>
                                                <div style="font-size: 11px; color: #A1A1AA; margin-top: 2px;"><?= date('d M Y, h:i A', strtotime($o['created_at'])) ?></div>
                                            </td>
                                            <td>
                                                <div style="font-weight: 700; color: #FFFFFF;"><?= htmlspecialchars($o['customer_name']) ?></div>
                                                <?php if (!empty($o['organization'])): ?>
                                                    <div style="font-size: 12px; color: #A1A1AA;"><?= htmlspecialchars($o['organization']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div><?= htmlspecialchars($o['phone']) ?></div>
                                                <?php if (!empty($o['email'])): ?>
                                                    <div style="font-size: 11.5px; color: #A1A1AA;"><?= htmlspecialchars($o['email']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div style="font-weight: 600; color: #FFFFFF;"><?= htmlspecialchars($o['product_item']) ?></div>
                                                <div style="font-size: 12px; color: #FF5C6A; font-weight: 700;">Qty: <?= (int)$o['quantity'] ?> units</div>
                                                <?php if (!empty($o['delivery_location'])): ?>
                                                    <div style="font-size: 11px; color: #A1A1AA;">Loc: <?= htmlspecialchars($o['delivery_location']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td style="font-weight: 700; color: #FFFFFF;">
                                                <?= $quotedRs > 0 ? ('₹' . number_format($quotedRs, 0)) : '—' ?>
                                            </td>
                                            <td>
                                                <span class="blk-pill <?= htmlspecialchars($o['status']) ?>"><?= htmlspecialchars($o['status']) ?></span>
                                            </td>
                                            <td style="text-align: right; white-space: nowrap;">
                                                <button type="button" class="blk-btn blk-btn-primary" onclick='openBulkModal(<?= json_encode($o) ?>)'>Update Quote</button>
                                                <form method="POST" action="bulk-orders.php" style="display: inline;" onsubmit="return confirm('Delete this bulk order request?');">
                                                    <input type="hidden" name="action" value="delete_bulk_order">
                                                    <input type="hidden" name="id" value="<?= htmlspecialchars($o['id']) ?>">
                                                    <button type="submit" class="blk-btn">Delete</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <div class="blk-modal-backdrop" id="bulkEditModal">
        <div class="blk-modal">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                <h3 style="margin: 0; font-size: 17px; font-weight: 700;" id="bulkModalTitle">Update Bulk Quote</h3>
                <button type="button" onclick="document.getElementById('bulkEditModal').style.display='none'" style="background: none; border: none; color: #A1A1AA; font-size: 22px; cursor: pointer;">&times;</button>
            </div>
            <form method="POST" action="bulk-orders.php">
                <input type="hidden" name="action" value="update_bulk_order">
                <input type="hidden" name="id" id="blkModalId">

                <div style="margin-bottom: 14px;">
                    <label style="font-size: 12px; font-weight: 600; color: #D4D4D8;">Status</label>
                    <select name="status" id="blkModalStatus" class="blk-input">
                        <option value="NEW">NEW</option>
                        <option value="QUOTED">QUOTED</option>
                        <option value="APPROVED">APPROVED</option>
                        <option value="FULFILLED">FULFILLED</option>
                        <option value="CANCELLED">CANCELLED</option>
                    </select>
                </div>

                <div style="margin-bottom: 14px;">
                    <label style="font-size: 12px; font-weight: 600; color: #D4D4D8;">Quoted Total Amount (₹)</label>
                    <input type="number" name="quoted_amount_rupees" id="blkModalAmount" min="0" step="1" class="blk-input" placeholder="e.g. 45000">
                </div>

                <div style="margin-bottom: 18px;">
                    <label style="font-size: 12px; font-weight: 600; color: #D4D4D8;">Admin Notes / Customer Message</label>
                    <textarea name="admin_notes" id="blkModalNotes" rows="3" class="blk-input" placeholder="Notes on discount tier, delivery timeline..."></textarea>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="blk-btn" onclick="document.getElementById('bulkEditModal').style.display='none'">Cancel</button>
                    <button type="submit" class="blk-btn blk-btn-primary">Save Quote</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openBulkModal(order) {
            document.getElementById('blkModalId').value = order.id || '';
            document.getElementById('bulkModalTitle').textContent = 'Update ' + (order.quote_number || 'Bulk Quote');
            document.getElementById('blkModalStatus').value = order.status || 'QUOTED';
            document.getElementById('blkModalAmount').value = Math.round((order.quoted_amount_paise || 0) / 100);
            document.getElementById('blkModalNotes').value = order.admin_notes || order.notes || '';
            document.getElementById('bulkEditModal').style.display = 'flex';
        }
    </script>
</body>
</html>
