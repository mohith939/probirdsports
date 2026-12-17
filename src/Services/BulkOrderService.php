<?php
declare(strict_types=1);

namespace Nutronyx\Services;

use Nutronyx\Database;
use Nutronyx\Context;
use PDO;

class BulkOrderService
{
    public static function ensureTables(): void
    {
        $db = Database::getConnection();
        $db->exec("
            CREATE TABLE IF NOT EXISTS bulk_orders (
                id VARCHAR(36) PRIMARY KEY,
                website_id VARCHAR(36) NOT NULL,
                quote_number VARCHAR(32) NOT NULL,
                customer_name VARCHAR(150) NOT NULL,
                organization VARCHAR(180) DEFAULT '',
                phone VARCHAR(50) DEFAULT '',
                email VARCHAR(150) DEFAULT '',
                product_item VARCHAR(200) DEFAULT '',
                quantity INTEGER DEFAULT 1,
                delivery_location VARCHAR(150) DEFAULT '',
                notes TEXT DEFAULT '',
                status VARCHAR(30) DEFAULT 'NEW',
                quoted_amount_paise INTEGER DEFAULT 0,
                admin_notes TEXT DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
    }

    public static function createBulkOrder(array $data): array
    {
        self::ensureTables();
        $db = Database::getConnection();
        $wid = Context::getWebsiteId() ?: 'web_probird_sports';

        $id = 'blk_' . bin2hex(random_bytes(6));
        $countStmt = $db->prepare("SELECT COUNT(*) FROM bulk_orders WHERE website_id = :wid");
        $countStmt->execute([':wid' => $wid]);
        $nextNum = 1001 + (int)$countStmt->fetchColumn();
        $quoteNumber = 'BLK-' . $nextNum;

        $stmt = $db->prepare("
            INSERT INTO bulk_orders (
                id, website_id, quote_number, customer_name, organization, phone, email,
                product_item, quantity, delivery_location, notes, status, created_at, updated_at
            ) VALUES (
                :id, :wid, :qnum, :name, :org, :phone, :email,
                :item, :qty, :loc, :notes, 'NEW', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
            )
        ");
        $stmt->execute([
            ':id'    => $id,
            ':wid'   => $wid,
            ':qnum'  => $quoteNumber,
            ':name'  => trim((string)($data['customer_name'] ?? '')),
            ':org'   => trim((string)($data['organization'] ?? '')),
            ':phone' => trim((string)($data['phone'] ?? '')),
            ':email' => trim((string)($data['email'] ?? '')),
            ':item'  => trim((string)($data['product_item'] ?? '')),
            ':qty'   => max(1, (int)($data['quantity'] ?? 1)),
            ':loc'   => trim((string)($data['delivery_location'] ?? '')),
            ':notes' => trim((string)($data['notes'] ?? '')),
        ]);

        try {
            AuditService::log('bulk_order.create', 'bulk_order', $id, "New bulk quote request {$quoteNumber}");
        } catch (\Throwable $e) {
            // Non-fatal on public storefront
        }

        return [
            'id'           => $id,
            'quote_number' => $quoteNumber,
        ];
    }

    public static function getBulkOrders(array $filters = []): array
    {
        self::ensureTables();
        $db = Database::getConnection();
        $wid = Context::getWebsiteId() ?: 'web_probird_sports';

        $status = strtoupper(trim((string)($filters['status'] ?? 'ALL')));
        $search = trim((string)($filters['search'] ?? ''));

        $where = ['website_id = :wid'];
        $params = [':wid' => $wid];

        if ($status !== '' && $status !== 'ALL') {
            $where[] = 'status = :status';
            $params[':status'] = $status;
        }

        if ($search !== '') {
            $where[] = '(quote_number LIKE :q OR customer_name LIKE :q OR organization LIKE :q OR phone LIKE :q OR email LIKE :q OR product_item LIKE :q)';
            $params[':q'] = "%{$search}%";
        }

        $whereSql = implode(' AND ', $where);
        $stmt = $db->prepare("SELECT * FROM bulk_orders WHERE {$whereSql} ORDER BY created_at DESC");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $statsStmt = $db->prepare("
            SELECT
                COUNT(*) as total,
                SUM(CASE WHEN status = 'NEW' THEN 1 ELSE 0 END) as new_count,
                SUM(CASE WHEN status = 'QUOTED' THEN 1 ELSE 0 END) as quoted_count,
                SUM(CASE WHEN status IN ('APPROVED', 'FULFILLED') THEN 1 ELSE 0 END) as approved_count
            FROM bulk_orders
            WHERE website_id = :wid
        ");
        $statsStmt->execute([':wid' => $wid]);
        $stats = $statsStmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'orders' => $rows,
            'stats'  => [
                'total'    => (int)($stats['total'] ?? 0),
                'new'      => (int)($stats['new_count'] ?? 0),
                'quoted'   => (int)($stats['quoted_count'] ?? 0),
                'approved' => (int)($stats['approved_count'] ?? 0),
            ],
        ];
    }

    public static function getNewCount(): int
    {
        self::ensureTables();
        $db = Database::getConnection();
        $wid = Context::getWebsiteId() ?: 'web_probird_sports';
        $stmt = $db->prepare("SELECT COUNT(*) FROM bulk_orders WHERE website_id = :wid AND status = 'NEW'");
        $stmt->execute([':wid' => $wid]);
        return (int)$stmt->fetchColumn();
    }

    public static function updateOrder(string $id, string $status, int $quotedAmountPaise, string $adminNotes): bool
    {
        self::ensureTables();
        $db = Database::getConnection();
        $wid = Context::getWebsiteId() ?: 'web_probird_sports';

        $allowed = ['NEW', 'QUOTED', 'APPROVED', 'FULFILLED', 'CANCELLED'];
        $status = strtoupper(trim($status));
        if (!in_array($status, $allowed, true)) {
            $status = 'NEW';
        }

        $stmt = $db->prepare("
            UPDATE bulk_orders
            SET status = :st, quoted_amount_paise = :amt, admin_notes = :notes, updated_at = CURRENT_TIMESTAMP
            WHERE id = :id AND website_id = :wid
        ");
        $ok = $stmt->execute([
            ':st'    => $status,
            ':amt'   => max(0, $quotedAmountPaise),
            ':notes' => trim($adminNotes),
            ':id'    => $id,
            ':wid'   => $wid,
        ]);

        if ($ok) {
            AuditService::log('bulk_order.update', 'bulk_order', $id, "Updated bulk order status to {$status}");
        }
        return $ok;
    }

    public static function deleteOrder(string $id): bool
    {
        self::ensureTables();
        $db = Database::getConnection();
        $wid = Context::getWebsiteId() ?: 'web_probird_sports';
        $stmt = $db->prepare("DELETE FROM bulk_orders WHERE id = :id AND website_id = :wid");
        $ok = $stmt->execute([':id' => $id, ':wid' => $wid]);
        if ($ok) {
            AuditService::log('bulk_order.delete', 'bulk_order', $id, "Deleted bulk order {$id}");
        }
        return $ok;
    }
}
