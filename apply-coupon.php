<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';
require_once __DIR__ . '/includes/storefront-data.php';

use Nutronyx\Services\PromotionService;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$activePage = 'shop';
$basePath = '/';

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

$offerTitle = '';
$benefitLabel = '';
$benefitSub = '';
$minOrderText = 'No Minimum Order';
$expiryText = 'Limited Time Offer';
$perCustomerText = 'Single-Use / Verified';

if ($promo) {
    $type = strtoupper((string)($promo['discount_type'] ?? 'PERCENTAGE'));
    $val = (int)($promo['discount_value'] ?? 0);
    $minRupees = (int)round(((int)($promo['minimum_order_amount'] ?? 0)) / 100);
    $maxRupees = (int)round(((int)($promo['max_discount_amount'] ?? 0)) / 100);
    $offerTitle = trim((string)($promo['name'] ?? '')) ?: 'ProBird Athlete Exclusive';

    if ($type === 'PERCENTAGE') {
        $benefitLabel = $val . '% OFF';
        $benefitSub = $maxRupees > 0 ? "Save up to ₹" . number_format($maxRupees) . " instantly" : "Instant percentage savings across your kit";
    } elseif ($type === 'FIXED_AMOUNT' || $type === 'FIXED') {
        $benefitLabel = '₹' . number_format((int)round($val / 100)) . ' OFF';
        $benefitSub = "Flat instant discount applied at checkout";
    } elseif ($type === 'FREE_SHIPPING') {
        $benefitLabel = 'FREE DELIVERY';
        $benefitSub = "Complimentary doorstep dispatch on your order";
    } else {
        $benefitLabel = 'SPECIAL OFFER';
        $benefitSub = "Exclusive ProBird Sports member savings";
    }

    if ($minRupees > 0) {
        $minOrderText = 'Min. Cart ₹' . number_format($minRupees);
    }
    if (!empty($promo['expires_at'])) {
        $expiryText = 'Valid Till ' . date('d M Y', strtotime((string)$promo['expires_at']));
    } else {
        $expiryText = 'Ongoing Offer';
    }
    $perCustomerText = ((int)($promo['per_customer_limit'] ?? 1) > 0) ? '1 Use Per Customer' : 'Multi-Use Eligible';
}

$featuredProducts = array_slice(pbsGetStorefrontProducts(), 0, 4);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isValid ? htmlspecialchars($code . ' — ' . $benefitLabel) : 'Offer Unavailable' ?> | ProBird Sports</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/navbar.css">
    <link rel="stylesheet" href="/assets/css/equipment-edit.css">
    <link rel="stylesheet" href="/assets/css/footer.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background-color: #08080a;
            color: #ffffff;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }
        main { flex: 1; }

        /* Hero Spotlight Stage */
        .pbs-vip-stage {
            position: relative;
            padding: clamp(112px, 12vw, 148px) clamp(20px, 4vw, 48px) clamp(56px, 6vw, 84px);
            background:
                radial-gradient(ellipse 75% 55% at 72% 18%, rgba(229, 9, 25, 0.22), transparent 65%),
                radial-gradient(ellipse 50% 45% at 15% 80%, rgba(229, 9, 25, 0.10), transparent 70%),
                #08080a;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            overflow: hidden;
        }
        .pbs-vip-stage::before {
            content: '';
            position: absolute;
            inset: 0;
            background: url('/section1bg.png') center/cover no-repeat;
            opacity: 0.09;
            pointer-events: none;
        }
        .pbs-vip-container {
            position: relative;
            z-index: 2;
            max-width: 1180px;
            margin: 0 auto;
        }
        .pbs-vip-grid {
            display: grid;
            grid-template-columns: 1.08fr 0.92fr;
            gap: clamp(28px, 4vw, 56px);
            align-items: center;
        }
        @media (max-width: 960px) {
            .pbs-vip-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Left Narrative Column */
        .pbs-vip-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            background: rgba(229, 9, 25, 0.14);
            border: 1px solid rgba(229, 9, 25, 0.36);
            color: #ff5c6a;
            font-size: 11.5px;
            font-weight: 800;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            margin-bottom: 18px;
        }
        .pbs-vip-eyebrow-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #4ade80;
            box-shadow: 0 0 0 4px rgba(74, 222, 128, 0.2);
            animation: pbsPulseDot 2s infinite;
        }
        @keyframes pbsPulseDot {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.25); opacity: 0.7; }
        }

        .pbs-vip-title {
            font-size: clamp(34px, 4.4vw, 56px);
            font-weight: 900;
            line-height: 1.06;
            letter-spacing: -0.03em;
            color: #ffffff;
            margin-bottom: 16px;
        }
        .pbs-vip-title span {
            background: linear-gradient(120deg, #ff5c6a 0%, #e50919 60%, #ff858f 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .pbs-vip-lead {
            font-size: 15.5px;
            line-height: 1.65;
            color: #b4b4be;
            max-width: 520px;
            margin-bottom: 24px;
        }

        .pbs-vip-specs {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 28px;
        }
        .pbs-spec-chip {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 13px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.10);
            border-radius: 10px;
            font-size: 12.5px;
            font-weight: 600;
            color: #e4e4e7;
        }
        .pbs-spec-chip svg { color: #ff5c6a; flex-shrink: 0; }

        .pbs-vip-cta-row {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 26px;
        }
        .pbs-cta-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 14px 26px;
            border-radius: 12px;
            background: linear-gradient(135deg, #e50919 0%, #b80612 100%);
            color: #ffffff;
            font-size: 14px;
            font-weight: 800;
            letter-spacing: 0.01em;
            text-decoration: none;
            box-shadow: 0 12px 28px rgba(229, 9, 25, 0.34);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .pbs-cta-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 16px 36px rgba(229, 9, 25, 0.45);
        }
        .pbs-cta-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 14px 22px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.14);
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .pbs-cta-secondary:hover {
            background: rgba(255, 255, 255, 0.10);
            border-color: rgba(255, 255, 255, 0.28);
        }

        .pbs-trust-line {
            display: flex;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
            font-size: 12.5px;
            color: #a1a1aa;
            padding-top: 18px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }
        .pbs-trust-line span {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        /* Right VIP Perforated Ticket Card */
        .pbs-ticket-wrap {
            position: relative;
            animation: pbsFloatIn 0.55s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        @keyframes pbsFloatIn {
            from { opacity: 0; transform: translateY(16px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .pbs-ticket-card {
            position: relative;
            background: linear-gradient(155deg, #16161c 0%, #0d0d11 55%, #12090c 100%);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 22px;
            box-shadow: 0 32px 72px rgba(0, 0, 0, 0.72), 0 0 0 1px rgba(229, 9, 25, 0.14);
            overflow: hidden;
        }
        .pbs-ticket-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 4px;
            background: linear-gradient(90deg, #e50919 0%, #ff5c6a 50%, #e50919 100%);
        }
        .pbs-ticket-top {
            padding: 28px 28px 24px;
            position: relative;
        }
        .pbs-ticket-watermark {
            position: absolute;
            right: -12px;
            top: 14px;
            font-size: 64px;
            font-weight: 900;
            letter-spacing: -0.04em;
            color: rgba(255, 255, 255, 0.03);
            pointer-events: none;
            user-select: none;
        }
        .pbs-ticket-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 22px;
        }
        .pbs-ticket-logo {
            height: 28px;
            width: auto;
            object-fit: contain;
        }
        .pbs-ticket-pass-tag {
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            padding: 4px 10px;
            border-radius: 6px;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #d4d4d8;
        }
        .pbs-ticket-value {
            font-size: clamp(40px, 4.5vw, 52px);
            font-weight: 900;
            letter-spacing: -0.03em;
            color: #ffffff;
            line-height: 1.05;
            margin-bottom: 8px;
        }
        .pbs-ticket-desc {
            font-size: 13.5px;
            color: #a1a1aa;
            line-height: 1.5;
        }

        /* Realistic Ticket Perforation Notch Divider */
        .pbs-ticket-divider {
            position: relative;
            height: 26px;
            display: flex;
            align-items: center;
            padding: 0 22px;
        }
        .pbs-ticket-divider::before,
        .pbs-ticket-divider::after {
            content: '';
            position: absolute;
            top: 50%;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #08080a;
            transform: translateY(-50%);
            border: 1px solid rgba(255, 255, 255, 0.12);
        }
        .pbs-ticket-divider::before { left: -13px; }
        .pbs-ticket-divider::after { right: -13px; }
        .pbs-ticket-perf-line {
            width: 100%;
            border-top: 1.5px dashed rgba(255, 255, 255, 0.16);
        }

        .pbs-ticket-bottom {
            padding: 20px 28px 28px;
            background: rgba(0, 0, 0, 0.25);
        }
        .pbs-code-stub {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: #08080a;
            border: 1.5px dashed rgba(229, 9, 25, 0.55);
            border-radius: 14px;
            padding: 13px 16px;
            margin-bottom: 14px;
        }
        .pbs-code-label {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #71717a;
            display: block;
            margin-bottom: 2px;
        }
        .pbs-code-text {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 21px;
            font-weight: 800;
            letter-spacing: 0.12em;
            color: #ffffff;
        }
        .pbs-copy-btn {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.16);
            color: #ffffff;
            border-radius: 10px;
            padding: 9px 15px;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .pbs-copy-btn:hover {
            background: #e50919;
            border-color: #e50919;
        }
        .pbs-copy-btn.is-copied {
            background: rgba(34, 197, 94, 0.18);
            border-color: rgba(34, 197, 94, 0.45);
            color: #4ade80;
        }

        .pbs-unlocked-bar {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 9px 14px;
            border-radius: 10px;
            background: rgba(34, 197, 94, 0.12);
            border: 1px solid rgba(34, 197, 94, 0.28);
            color: #4ade80;
            font-size: 12.5px;
            font-weight: 600;
            margin-bottom: 14px;
        }
        .pbs-share-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding-top: 12px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            font-size: 12px;
            color: #a1a1aa;
        }
        .pbs-share-links {
            display: flex;
            gap: 8px;
        }
        .pbs-mini-share-btn {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #e4e4e7;
            border-radius: 8px;
            padding: 5px 10px;
            font-size: 11.5px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.15s;
        }
        .pbs-mini-share-btn:hover {
            border-color: #ff5c6a;
            color: #ffffff;
        }

        /* Featured Gear Showcase Section */
        .pbs-offer-gear {
            padding: 56px clamp(20px, 4vw, 48px) 84px;
            background: #08080a;
        }
        .pbs-offer-gear-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 28px;
        }
        .pbs-offer-gear-title {
            font-size: clamp(22px, 2.6vw, 30px);
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #ffffff;
        }
        .pbs-offer-gear-sub {
            font-size: 13.5px;
            color: #a1a1aa;
            margin-top: 4px;
        }

        /* Invalid Card Fallback */
        .pbs-invalid-wrap {
            max-width: 560px;
            margin: 0 auto;
            text-align: center;
            background: linear-gradient(155deg, #16161c 0%, #0d0d11 100%);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 22px;
            padding: 44px 32px;
            box-shadow: 0 28px 64px rgba(0, 0, 0, 0.6);
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <main>
        <section class="pbs-vip-stage">
            <div class="pbs-vip-container">
                <?php if ($isValid): ?>
                    <div class="pbs-vip-grid">
                        <!-- Left Editorial Hero -->
                        <div>
                            <div class="pbs-vip-eyebrow">
                                <span class="pbs-vip-eyebrow-dot"></span>
                                <span><?= htmlspecialchars($offerTitle) ?> &bull; VIP Reward</span>
                            </div>

                            <h1 class="pbs-vip-title">
                                Unlock <span><?= htmlspecialchars($benefitLabel) ?></span><br>
                                On ProBird Sports Gear.
                            </h1>

                            <p class="pbs-vip-lead">
                                <?= !empty($promo['description']) ? htmlspecialchars((string)$promo['description']) : htmlspecialchars($benefitSub) ?>.
                                Your exclusive code is unlocked and ready &mdash; browse pro-grade sports equipment and watch your savings apply automatically at checkout.
                            </p>

                            <div class="pbs-vip-specs">
                                <span class="pbs-spec-chip">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                                    <span><?= htmlspecialchars($expiryText) ?></span>
                                </span>
                                <span class="pbs-spec-chip">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line></svg>
                                    <span><?= htmlspecialchars($minOrderText) ?></span>
                                </span>
                                <span class="pbs-spec-chip">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                                    <span><?= htmlspecialchars($perCustomerText) ?></span>
                                </span>
                            </div>

                            <div class="pbs-vip-cta-row">
                                <a href="/checkout?coupon=<?= urlencode($code) ?>" id="goCheckoutBtn" class="pbs-cta-primary" style="display: none;">
                                    <span>Proceed to Checkout with <?= htmlspecialchars($code) ?></span>
                                    <span>&rarr;</span>
                                </a>
                                <a href="/shop?coupon=<?= urlencode($code) ?>" id="goShopBtn" class="pbs-cta-primary">
                                    <span>Shop Pro Sports Gear</span>
                                    <span>&rarr;</span>
                                </a>
                                <a href="/cart?coupon=<?= urlencode($code) ?>" class="pbs-cta-secondary">
                                    <span>View Cart</span>
                                </a>
                            </div>

                            <div class="pbs-trust-line">
                                <span>&#10003; Instant Checkout Discount</span>
                                <span>&#10003; Match-Grade Equipment</span>
                                <span>&#10003; Pan-India Fast Dispatch</span>
                            </div>
                        </div>

                        <!-- Right Tactile Perforated VIP Voucher Pass -->
                        <div class="pbs-ticket-wrap">
                            <div class="pbs-ticket-card">
                                <div class="pbs-ticket-top">
                                    <div class="pbs-ticket-watermark">PROBIRD</div>
                                    <div class="pbs-ticket-header">
                                        <img src="/Probirdsports%20logo.png" alt="ProBird Sports" class="pbs-ticket-logo">
                                        <span class="pbs-ticket-pass-tag">VIP Pass</span>
                                    </div>
                                    <div class="pbs-ticket-value"><?= htmlspecialchars($benefitLabel) ?></div>
                                    <p class="pbs-ticket-desc"><?= htmlspecialchars($benefitSub) ?></p>
                                </div>

                                <div class="pbs-ticket-divider">
                                    <div class="pbs-ticket-perf-line"></div>
                                </div>

                                <div class="pbs-ticket-bottom">
                                    <div class="pbs-code-stub">
                                        <div>
                                            <span class="pbs-code-label">Exclusive Promo Code</span>
                                            <span class="pbs-code-text"><?= htmlspecialchars($code) ?></span>
                                        </div>
                                        <button type="button" class="pbs-copy-btn" id="copySharedBtn">Copy Code</button>
                                    </div>

                                    <div class="pbs-unlocked-bar">
                                        <span>&#10003;</span>
                                        <span>Offer unlocked &mdash; automatically applies at Checkout</span>
                                    </div>

                                    <div class="pbs-share-bar">
                                        <span>Share with teammates:</span>
                                        <div class="pbs-share-links">
                                            <button type="button" class="pbs-mini-share-btn" id="copyLinkMiniBtn">Copy Link</button>
                                            <a href="#" target="_blank" id="waShareMiniBtn" class="pbs-mini-share-btn" style="color: #4ade80; border-color: rgba(74, 222, 128, 0.3);">WhatsApp</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="pbs-invalid-wrap">
                        <div class="pbs-vip-eyebrow" style="color: #fbbf24; border-color: rgba(245, 158, 11, 0.35); background: rgba(245, 158, 11, 0.12);">Offer Unavailable</div>
                        <h1 class="pbs-vip-title" style="font-size: 34px;">Coupon Not Valid</h1>
                        <p class="pbs-vip-lead" style="margin: 0 auto 26px;"><?= htmlspecialchars((string)($eval['error'] ?? 'This promotional offer link is expired or inactive.')) ?></p>
                        <a href="/shop" class="pbs-cta-primary">Browse ProBird Sports Catalogue &rarr;</a>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($isValid && !empty($featuredProducts)): ?>
        <section class="pbs-offer-gear" aria-label="Eligible ProBird Equipment">
            <div class="pbs-vip-container">
                <div class="pbs-offer-gear-head">
                    <div>
                        <h2 class="pbs-offer-gear-title">Popular Gear for Your <span style="color: #e50919;"><?= htmlspecialchars($code) ?></span> Offer</h2>
                        <p class="pbs-offer-gear-sub">Add equipment directly to your bag &mdash; your unlocked discount carries straight to checkout.</p>
                    </div>
                    <a href="/shop?coupon=<?= urlencode($code) ?>" class="pbs-cta-secondary" style="padding: 10px 18px; font-size: 13px;">Explore Full Shop &rarr;</a>
                </div>

                <div class="pbs-edit__grid">
                    <?php foreach ($featuredProducts as $product): ?>
                        <article
                            class="pbs-product-card"
                            data-product-id="<?= htmlspecialchars((string)$product['id'], ENT_QUOTES, 'UTF-8') ?>"
                            data-category="<?= htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8') ?>"
                            data-title="<?= htmlspecialchars(strtolower($product['title']), ENT_QUOTES, 'UTF-8') ?>"
                            data-price="<?= (int)$product['price'] ?>"
                        >
                            <div class="pbs-product-card__media">
                                <a href="/product/<?= rawurlencode((string)($product['slug'] ?: $product['id'])) ?>" style="display:block;width:100%;height:100%;">
                                    <img
                                        src="/<?= htmlspecialchars(ltrim((string)$product['image'], '/'), ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars($product['title'], ENT_QUOTES, 'UTF-8') ?>"
                                        class="pbs-product-card__image"
                                    >
                                </a>
                            </div>

                            <div class="pbs-product-card__body">
                                <div class="pbs-product-card__cat">
                                    <span class="pbs-product-card__cat-line" aria-hidden="true"></span>
                                    <span><?= htmlspecialchars($product['catLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>

                                <h3 class="pbs-product-card__title">
                                    <a href="/product/<?= rawurlencode((string)($product['slug'] ?: $product['id'])) ?>" style="color:inherit;text-decoration:none;">
                                        <?= htmlspecialchars($product['title'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </h3>

                                <div class="pbs-product-card__price-row">
                                    <span class="pbs-product-card__price">&#8377;<?= number_format((int)$product['price']) ?></span>
                                    <span class="pbs-product-card__stock">
                                        <span class="pbs-product-card__stock-dot" aria-hidden="true"></span>
                                        <span>In Stock</span>
                                    </span>
                                </div>

                                <button type="button" class="pbs-product-card__cart-btn" data-cart-btn>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="9" cy="21" r="1"></circle>
                                        <circle cx="20" cy="21" r="1"></circle>
                                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                                    </svg>
                                    <span>Add to Cart</span>
                                </button>

                                <div class="pbs-qty-control" data-qty-control aria-label="Quantity selector">
                                    <button type="button" class="pbs-qty-control__btn" data-qty-dec aria-label="Decrease quantity">&minus;</button>
                                    <span class="pbs-qty-control__value" data-qty-value>1</span>
                                    <button type="button" class="pbs-qty-control__btn pbs-qty-control__btn--inc" data-qty-inc aria-label="Increase quantity">+</button>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script src="/assets/js/cart.js"></script>
    <?php if ($isValid): ?>
    <script>
    (function () {
        const code = <?= json_encode($code) ?>;
        const shareUrl = window.location.origin + '/coupon/' + encodeURIComponent(code);
        const benefit = <?= json_encode($benefitLabel) ?>;

        function syncCheckoutCta() {
            try {
                const cart = JSON.parse(window.localStorage.getItem('pbs_cart_items') || '{}');
                const totalItems = Object.values(cart).reduce((a, b) => a + (Number(b) || 0), 0);
                const chkBtn = document.getElementById('goCheckoutBtn');
                const shopBtn = document.getElementById('goShopBtn');
                if (chkBtn && shopBtn) {
                    if (totalItems > 0) {
                        chkBtn.style.display = 'inline-flex';
                        shopBtn.className = 'pbs-cta-secondary';
                    } else {
                        chkBtn.style.display = 'none';
                        shopBtn.className = 'pbs-cta-primary';
                    }
                }
            } catch (e) {}
        }

        try {
            window.localStorage.setItem('pbs_shared_coupon', code);
        } catch (e) {}
        syncCheckoutCta();
        window.addEventListener('pbs:cart-updated', syncCheckoutCta);

        const copyBtn = document.getElementById('copySharedBtn');
        if (copyBtn) {
            copyBtn.addEventListener('click', function () {
                navigator.clipboard.writeText(code).then(() => {
                    copyBtn.textContent = '✓ Copied';
                    copyBtn.classList.add('is-copied');
                    setTimeout(() => {
                        copyBtn.textContent = 'Copy Code';
                        copyBtn.classList.remove('is-copied');
                    }, 2200);
                });
            });
        }

        const copyLinkBtn = document.getElementById('copyLinkMiniBtn');
        if (copyLinkBtn) {
            copyLinkBtn.addEventListener('click', function () {
                navigator.clipboard.writeText(shareUrl).then(() => {
                    copyLinkBtn.textContent = '✓ Link Copied';
                    setTimeout(() => { copyLinkBtn.textContent = 'Copy Link'; }, 2200);
                });
            });
        }

        const waBtn = document.getElementById('waShareMiniBtn');
        if (waBtn) {
            const msg = `Unlock ${benefit} at ProBird Sports using code ${code}: ${shareUrl}`;
            waBtn.href = 'https://wa.me/?text=' + encodeURIComponent(msg);
        }
    })();
    </script>
    <?php endif; ?>
</body>
</html>
