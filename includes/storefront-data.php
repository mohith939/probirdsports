<?php
/**
 * ProBird Sports - Storefront Backend Bridge
 *
 * Connects the ProBird Sports PHP frontend (Home, Shop, Contact)
 * to the ProBird Sports SQLite PDO Services (ProductService, CategoryService, InquiryService).
 */

require_once __DIR__ . '/../src/bootstrap.php';

use Nutronyx\Context;
use Nutronyx\Database;
use Nutronyx\Services\CategoryService;
use Nutronyx\Services\ProductService;

if (!function_exists('pbsEnsureSeededStorefront')) {
    /**
     * Seed ProBird Sports categories and products once if the tenant has none yet.
     */
    function pbsEnsureSeededStorefront(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        $db = Database::getConnection();
        $websiteId = Context::getWebsiteId() ?: 'web_probird_sports';

        $catCount = (int) $db->query(
            "SELECT COUNT(*) FROM categories WHERE website_id = " . $db->quote($websiteId)
        )->fetchColumn();

        if ($catCount === 0) {
            $categories = [
                ['id' => 'cat_pbs_cricket',    'name' => 'Cricket',    'slug' => 'cricket',    'image' => 'Cricket.jpeg'],
                ['id' => 'cat_pbs_football',   'name' => 'Football',   'slug' => 'football',   'image' => 'Football.jpeg'],
                ['id' => 'cat_pbs_basketball', 'name' => 'Basketball', 'slug' => 'basketball', 'image' => 'Basketball.jpeg'],
                ['id' => 'cat_pbs_badminton',  'name' => 'Badminton',  'slug' => 'badminton',  'image' => 'Badmintion.jpeg'],
                ['id' => 'cat_pbs_tennis',     'name' => 'Tennis',     'slug' => 'tennis',     'image' => 'Tennis.jpeg'],
                ['id' => 'cat_pbs_fitness',    'name' => 'Fitness',    'slug' => 'fitness',    'image' => 'Fitness.jpeg'],
            ];

            $catStmt = $db->prepare("
                INSERT OR IGNORE INTO categories (id, website_id, name, slug, description, image_url)
                VALUES (:id, :wid, :name, :slug, :desc, :img)
            ");
            foreach ($categories as $cat) {
                $catStmt->execute([
                    ':id'   => $cat['id'],
                    ':wid'  => $websiteId,
                    ':name' => $cat['name'],
                    ':slug' => $cat['slug'],
                    ':desc' => $cat['name'] . ' equipment for teams, schools and bulk buyers.',
                    ':img'  => $cat['image'],
                ]);
            }
        }

        $prodCount = (int) $db->query(
            "SELECT COUNT(*) FROM products WHERE website_id = " . $db->quote($websiteId)
        )->fetchColumn();

        if ($prodCount === 0) {
            $seedProducts = [
                ['id' => 'prod_pbs_1', 'cat' => 'cat_pbs_cricket',    'title' => 'English Willow Cricket Bat',                 'slug' => 'english-willow-cricket-bat',          'img' => 'Cricket.jpeg',    'sku' => 'PBS-CRI-01', 'price' => 349900, 'compare' => 399900, 'qty' => 80],
                ['id' => 'prod_pbs_2', 'cat' => 'cat_pbs_football',   'title' => 'Match Football (FIFA Size 5)',               'slug' => 'match-football-fifa-size-5',          'img' => 'Football.jpeg',   'sku' => 'PBS-FTB-01', 'price' => 89900,  'compare' => 119900, 'qty' => 250],
                ['id' => 'prod_pbs_3', 'cat' => 'cat_pbs_basketball', 'title' => 'Indoor / Outdoor Composite Basketball',      'slug' => 'indoor-outdoor-composite-basketball', 'img' => 'Basketball.jpeg', 'sku' => 'PBS-BSK-01', 'price' => 129900, 'compare' => 159900, 'qty' => 160],
                ['id' => 'prod_pbs_4', 'cat' => 'cat_pbs_badminton',  'title' => 'Graphite Badminton Racket',                  'slug' => 'graphite-badminton-racket',           'img' => 'Badmintion.jpeg', 'sku' => 'PBS-BAD-01', 'price' => 189900, 'compare' => 229900, 'qty' => 120],
                ['id' => 'prod_pbs_5', 'cat' => 'cat_pbs_tennis',     'title' => 'Pro Tour Graphite Tennis Racket',            'slug' => 'pro-tour-graphite-tennis-racket',     'img' => 'Tennis.jpeg',     'sku' => 'PBS-TEN-01', 'price' => 249900, 'compare' => 289900, 'qty' => 90],
                ['id' => 'prod_pbs_6', 'cat' => 'cat_pbs_fitness',    'title' => 'Cast Iron Kettlebell & Dumbbell Pack',       'slug' => 'cast-iron-kettlebell-dumbbell-pack',  'img' => 'Fitness.jpeg',    'sku' => 'PBS-FIT-01', 'price' => 219900, 'compare' => 259900, 'qty' => 65],
                ['id' => 'prod_pbs_7', 'cat' => 'cat_pbs_cricket',    'title' => 'Club Leather Match Cricket Ball (Box of 6)', 'slug' => 'club-leather-match-cricket-ball-6',   'img' => 'Cricket.jpeg',    'sku' => 'PBS-CRI-02', 'price' => 199900, 'compare' => 239900, 'qty' => 140],
                ['id' => 'prod_pbs_8', 'cat' => 'cat_pbs_football',   'title' => 'Academy Training Football Pack (10 Units)',  'slug' => 'academy-training-football-pack-10',   'img' => 'Football.jpeg',   'sku' => 'PBS-FTB-02', 'price' => 749900, 'compare' => 849900, 'qty' => 45],
            ];

            $pStmt = $db->prepare("
                INSERT OR IGNORE INTO products (id, website_id, category_id, title, slug, description, status, image_url)
                VALUES (:id, :wid, :cat, :title, :slug, :desc, 'ACTIVE', :img)
            ");
            $vStmt = $db->prepare("
                INSERT OR IGNORE INTO product_variants (id, website_id, product_id, sku, title, price_amount, compare_at_amount, weight_grams)
                VALUES (:vid, :wid, :pid, :sku, 'Standard Edition', :price, :cmp, 500)
            ");
            $sStmt = $db->prepare("
                INSERT OR IGNORE INTO inventory_stocks (id, website_id, variant_id, quantity_on_hand, quantity_reserved, low_stock_threshold)
                VALUES (:sid, :wid, :vid, :qty, 0, 15)
            ");

            foreach ($seedProducts as $idx => $p) {
                $pStmt->execute([
                    ':id'    => $p['id'],
                    ':wid'   => $websiteId,
                    ':cat'   => $p['cat'],
                    ':title' => $p['title'],
                    ':slug'  => $p['slug'],
                    ':desc'  => 'Pro-grade ' . $p['title'] . ' for teams, schools, academies and bulk institutional orders.',
                    ':img'   => $p['img'],
                ]);
                $vid = 'var_pbs_' . ($idx + 1);
                $vStmt->execute([
                    ':vid'   => $vid,
                    ':wid'   => $websiteId,
                    ':pid'   => $p['id'],
                    ':sku'   => $p['sku'],
                    ':price' => $p['price'],
                    ':cmp'   => $p['compare'],
                ]);
                $sStmt->execute([
                    ':sid' => 'stk_pbs_' . ($idx + 1),
                    ':wid' => $websiteId,
                    ':vid' => $vid,
                    ':qty' => $p['qty'],
                ]);
            }
        }
    }
}

if (!function_exists('pbsGetStorefrontProducts')) {
    /**
     * Fetch active storefront products from the backend database.
     */
    function pbsGetStorefrontProducts(): array
    {
        pbsEnsureSeededStorefront();
        $rows = ProductService::getProducts(null, 'ACTIVE', null, false);

        $mapped = [];
        foreach ($rows as $idx => $row) {
            $priceRupees = (int) round(((int) ($row['min_price'] ?? 0)) / 100);
            if ($priceRupees <= 0) {
                $priceRupees = 999;
            }
            $bulkRupees = (int) round($priceRupees * 0.8);
            $catName = (string) ($row['category_name'] ?? 'Equipment');
            $catSlug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', trim($catName)));

            $mapped[] = [
                'id'        => (string) $row['id'],
                'slug'      => (string) ($row['slug'] ?? ''),
                'variant_id'=> (string) ($row['primary_variant_id'] ?? ''),
                'sku'       => (string) ($row['primary_sku'] ?? ''),
                'category'  => $catSlug,
                'catLabel'  => $catName,
                'title'     => (string) $row['title'],
                'rating'    => 5,
                'reviews'   => 80 + (($idx * 37) % 180),
                'price'     => $priceRupees,
                'bulkPrice' => $bulkRupees,
                'image'     => (string) ($row['image_url'] ?: 'Cricket.jpeg'),
                'inStock'   => ((int) ($row['total_stock'] ?? 1)) > 0,
                'featured'  => $idx < 4,
            ];
        }

        return $mapped;
    }
}

if (!function_exists('pbsFindProductBySlugOrId')) {
    /**
     * Resolve a product by slug or ID for clean /product/<slug> URLs.
     */
    function pbsFindProductBySlugOrId(string $slugOrId): ?array
    {
        $slugOrId = trim($slugOrId);
        if ($slugOrId === '') {
            return null;
        }

        $db = Database::getConnection();
        $wid = Context::getWebsiteId() ?: 'web_probird_sports';
        $stmt = $db->prepare("
            SELECT id FROM products
            WHERE website_id = :wid AND (slug = :val OR id = :val)
            LIMIT 1
        ");
        $stmt->execute([':wid' => $wid, ':val' => $slugOrId]);
        $foundId = $stmt->fetchColumn();

        if (!$foundId) {
            return null;
        }

        return ProductService::getProduct((string) $foundId, false);
    }
}
