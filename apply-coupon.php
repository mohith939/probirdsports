<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

use Nutronyx\Services\PromotionService;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$activePage = 'shop';
$rawCode = trim((string)($_GET['code'] ?? $_GET['coupon'] ?? ''));
$code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', $rawCode) ?? '');

$eval = ($code !== '')
    ? PromotionService::validateCoupon($code, 0, null)
    : ['valid' => false, 'error' => 'No coupon code specified in this link.'];

$promo = $eval['promo'] ?? null;
$isValid = !empty($eval['valid']) && $promo;

if ($isValid) {
    $_SESSION['pbs_shared_coupon'] = $code;
}

$benefitLabel = '';
$benefitSub = '';
if ($promo) {
    $type = strtoupper((string)($promo['discount_type'] ?? 'PERCENTAGE'));
    $val = (int)($promo['discount_value'] ?? 0);
    $minRupees = (int)round(((int)($promo['minimum_order_amount'] ?? 0)) / 100);
    $maxRupees = (int)round(((int)($promo['max_discount_amount'] ?? 0)) / 100);

    if ($type === 'PERCENTAGE') {
        $benefitLabel = $val . '% OFF';
        $benefitSub = $maxRupees > 0 ? "Up to ₹" . number_format($maxRupees) . " discount" : "Instant percentage discount";
    } elseif ($type === 'FIXED_AMOUNT' || $type === 'FIXED') {
        $benefitLabel = '₹' . number_format((int)round($val / 100)) . ' OFF';
        $benefitSub = "Flat instant savings on your order";
    } elseif ($type === 'FREE_SHIPPING') {
        $benefitLabel = 'FREE DELIVERY';
        $benefitSub = "Zero shipping fee at checkout";
    } else {
        $benefitLabel = 'SPECIAL OFFER';
        $benefitSub = "Exclusive ProBird Sports promotion";
    }

    if ($minRupees > 0) {
        $benefitSub .= " • Min. order ₹" . number_format($minRupees);
    }
    if (!empty($promo['expires_at'])) {
        $benefitSub .= " • Valid till " . date('d M Y', strtotime((string)$promo['expires_at']));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isValid ? htmlspecialchars($code . ' — ' . $benefitLabel) : 'Coupon Offer' ?> | ProBird Sports</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/navbar.css">
    <link rel="stylesheet" href="/assets/css/footer.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: #08080a;
            color: #ffffff;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 120px 20px 72px;
            background: radial-gradient(circle at 50% 0%, rgba(229, 9, 25, 0.16), transparent 55%);
        }
        .coupon-card {
            width: 100%;
            max-width: 560px;
            background: linear-gradient(160deg, #111116 0%, #0a0a0d 100%);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 20px;
            padding: 36px 32px;
            text-align: center;
            box-shadow: 0 28px 60px rgba(0, 0, 0, 0.6);
            position: relative;
            overflow: hidden;
        }
        .coupon-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 4px;
            background: linear-gradient(90deg, #e50919, #ff5c6a, #e50919);
        }
        .coupon-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 999px;
            background: rgba(229, 9, 25, 0.14);
            border: 1px solid rgba(229, 9, 25, 0.36);
            color: #ff5c6a;
            font-size: 11.5px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-bottom: 18px;
        }
        .coupon-headline {
            font-size: clamp(34px, 5vw, 46px);
            font-weight: 800;
            letter-spacing: -0.03em;
            margin-bottom: 8px;
            color: #ffffff;
        }
        .coupon-sub {
            font-size: 14px;
            color: #a1a1aa;
            margin-bottom: 24px;
            line-height: 1.5;
        }
        .coupon-code-box {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: #08080a;
            border: 1.5px dashed rgba(229, 9, 25, 0.5);
            border-radius: 12px;
            padding: 14px 18px;
            margin-bottom: 20px;
        }
        .coupon-code-txt {
            font-family: monospace;
            font-size: 20px;
            font-weight: 800;
            letter-spacing: 0.1em;
            color: #ffffff;
        }
        .coupon-copy-btn {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            color: #ffffff;
            border-radius: 8px;
            padding: 8px 14px;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s;
        }
        .coupon-copy-btn:hover { background: rgba(255, 255, 255, 0.16); }
        .coupon-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12.5px;
            font-weight: 600;
            color: #4ade80;
            background: rgba(34, 197, 94, 0.12);
            border: 1px solid rgba(34, 197, 94, 0.28);
            padding: 7px 14px;
            border-radius: 999px;
            margin-bottom: 24px;
        }
        .coupon-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .btn-primary-cta {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 13px 20px;
            background: #e50919;
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
            border-radius: 10px;
            text-decoration: none;
            transition: background 0.15s;
        }
        .btn-primary-cta:hover { background: #c90817; }
        .btn-secondary-cta {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 12px 20px;
            background: #141418;
            border: 1px solid rgba(255, 255, 255, 0.14);
            color: #d4d4d8;
            font-size: 13.5px;
            font-weight: 600;
            border-radius: 10px;
            text-decoration: none;
        }
        .btn-secondary-cta:hover { color: #ffffff; border-color: rgba(255, 255, 255, 0.3); }
    </style>
</head>
<body>
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <main>
        <div class="coupon-card">
            <?php if ($isValid): ?>
                <div class="coupon-badge">Exclusive ProBird Sports Offer</div>
                <h1 class="coupon-headline"><?= htmlspecialchars($benefitLabel) ?></h1>
                <p class="coupon-sub">
                    <?= !empty($promo['description']) ? htmlspecialchars((string)$promo['description']) . '<br>' : '' ?>
                    <?= htmlspecialchars($benefitSub) ?>
                </p>

                <div class="coupon-code-box">
                    <span class="coupon-code-txt"><?= htmlspecialchars($code) ?></span>
                    <button type="button" class="coupon-copy-btn" id="copySharedBtn">Copy Code</button>
                </div>

                <div class="coupon-status-pill" id="savedCouponPill">
                    <span>&#10003;</span>
                    <span>Offer unlocked &mdash; automatically applies at Checkout</span>
                </div>

                <div class="coupon-actions">
                    <a href="/checkout?coupon=<?= urlencode($code) ?>" id="goCheckoutBtn" class="btn-primary-cta" style="display: none;">Proceed to Checkout with <?= htmlspecialchars($code) ?> &rarr;</a>
                    <a href="/shop?coupon=<?= urlencode($code) ?>" id="goShopBtn" class="btn-primary-cta">Shop Sports Gear Now &rarr;</a>
                    <a href="/cart?coupon=<?= urlencode($code) ?>" class="btn-secondary-cta">View Shopping Cart</a>
                </div>

                <script>
                (function () {
                    const code = <?= json_encode($code) ?>;
                    try {
                        window.localStorage.setItem('pbs_shared_coupon', code);
                        const cart = JSON.parse(window.localStorage.getItem('pbs_cart_items') || '{}');
                        const totalItems = Object.values(cart).reduce((a, b) => a + (Number(b) || 0), 0);
                        if (totalItems > 0) {
                            const chkBtn = document.getElementById('goCheckoutBtn');
                            const shopBtn = document.getElementById('goShopBtn');
                            if (chkBtn && shopBtn) {
                                chkBtn.style.display = 'inline-flex';
                                shopBtn.className = 'btn-secondary-cta';
                            }
                        }
                    } catch (e) {}

                    const copyBtn = document.getElementById('copySharedBtn');
                    if (copyBtn) {
                        copyBtn.addEventListener('click', function () {
                            navigator.clipboard.writeText(code).then(() => {
                                copyBtn.textContent = 'Copied!';
                                setTimeout(() => { copyBtn.textContent = 'Copy Code'; }, 2000);
                            });
                        });
                    }
                })();
                </script>
            <?php else: ?>
                <div class="coupon-badge" style="color: #fbbf24; border-color: rgba(245, 158, 11, 0.35); background: rgba(245, 158, 11, 0.12);">Offer Unavailable</div>
                <h1 class="coupon-headline" style="font-size: 30px;">Coupon Not Valid</h1>
                <p class="coupon-sub"><?= htmlspecialchars((string)($eval['error'] ?? 'This promotional link is expired or inactive.')) ?></p>
                <div class="coupon-actions">
                    <a href="/shop" class="btn-primary-cta">Browse All Sports Equipment &rarr;</a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
