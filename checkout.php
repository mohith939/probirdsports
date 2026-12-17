<?php
require_once __DIR__ . '/src/bootstrap.php';
require_once __DIR__ . '/includes/storefront-data.php';

use Nutronyx\Context;
use Nutronyx\Database;
use Nutronyx\Services\CashfreePaymentService;
use Nutronyx\Services\OrderService;
use Nutronyx\Services\PromotionService;
use Nutronyx\Services\ShippingService;

$products = pbsGetStorefrontProducts();
$productMap = [];
foreach ($products as $p) {
    $productMap[$p['id']] = $p;
}

$cfConfig = CashfreePaymentService::getConfig();
$shipSettings = ShippingService::getSettings();

$codEnabled = !empty($cfConfig['enable_cod']);
$codChargeRupees = (int)round(((int)($shipSettings['cod_charge_amount'] ?? 0)) / 100);
$freeShipThresholdRupees = (int)round(((int)($shipSettings['free_shipping_threshold'] ?? 499900)) / 100);
if ($freeShipThresholdRupees <= 0) {
    $freeShipThresholdRupees = 4999;
}
$defaultShipRupees = (int)round(((int)($shipSettings['default_rate_amount'] ?? 14900)) / 100);
if ($defaultShipRupees <= 0) {
    $defaultShipRupees = 149;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$preloadedCoupon = strtoupper(trim((string)($_GET['coupon'] ?? $_SESSION['pbs_shared_coupon'] ?? '')));
if ($preloadedCoupon !== '') {
    $_SESSION['pbs_shared_coupon'] = $preloadedCoupon;
}

$cashfreeReady = (!empty($cfConfig['app_id']) && !empty($cfConfig['secret_key']));

/**
 * Validate a coupon code against PromotionService and subtotal (rupees).
 */
function pbsEvaluateCoupon(string $code, int $subtotalRupees): array
{
    $code = strtoupper(trim($code));
    if ($code === '') {
        return ['valid' => false, 'error' => 'Please enter a coupon code.'];
    }

    $promos = PromotionService::getPromotions();
    foreach ($promos as $p) {
        if (strtoupper(trim((string)($p['code'] ?? ''))) !== $code) {
            continue;
        }
        $eff = strtoupper((string)($p['effective_status'] ?? $p['status'] ?? 'INACTIVE'));
        if ($eff !== 'ACTIVE' || !empty($p['is_expired'])) {
            return ['valid' => false, 'error' => 'This coupon is inactive or expired.'];
        }
        $limit = (int)($p['usage_limit'] ?? 0);
        $used = (int)($p['usage_count'] ?? 0);
        if ($limit > 0 && $used >= $limit) {
            return ['valid' => false, 'error' => 'Coupon redemption limit reached.'];
        }
        $minRupees = (int)round(((int)($p['minimum_order_amount'] ?? 0)) / 100);
        if ($subtotalRupees < $minRupees) {
            return ['valid' => false, 'error' => 'Minimum order of ₹' . number_format($minRupees) . ' required.'];
        }

        $type = strtoupper((string)($p['discount_type'] ?? 'PERCENTAGE'));
        $val = (int)($p['discount_value'] ?? 0);
        $discountRupees = 0;

        if ($type === 'PERCENTAGE') {
            $discountRupees = (int)round($subtotalRupees * ($val / 100));
            $maxPaise = (int)($p['max_discount_amount'] ?? 0);
            if ($maxPaise > 0) {
                $discountRupees = min($discountRupees, (int)round($maxPaise / 100));
            }
        } elseif ($type === 'FIXED_AMOUNT' || $type === 'FIXED') {
            $discountRupees = (int)round($val / 100);
        }

        $discountRupees = max(0, min($subtotalRupees, $discountRupees));
        return [
            'valid'           => true,
            'promotion_id'    => (string)$p['id'],
            'code'            => $code,
            'discount_type'   => $type,
            'discount_rupees' => $discountRupees,
            'free_shipping'   => ($type === 'FREE_SHIPPING'),
        ];
    }

    return ['valid' => false, 'error' => 'Invalid coupon code.'];
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw ?: '', true);
    if (!is_array($payload)) {
        $payload = $_POST;
    }

    $action = (string)($payload['action'] ?? 'place_order');

    if ($action === 'validate_coupon') {
        $code = (string)($payload['code'] ?? '');
        $sub = max(0, (int)($payload['subtotal'] ?? 0));
        echo json_encode(pbsEvaluateCoupon($code, $sub));
        exit;
    }

    if ($action === 'place_order') {
        $name = trim((string)($payload['name'] ?? ''));
        $phone = trim((string)($payload['phone'] ?? ''));
        $email = trim((string)($payload['email'] ?? ''));
        $addr1 = trim((string)($payload['address_line1'] ?? ''));
        $addr2 = trim((string)($payload['address_line2'] ?? ''));
        $city = trim((string)($payload['city'] ?? ''));
        $state = trim((string)($payload['state'] ?? ''));
        $pincode = trim((string)($payload['postal_code'] ?? ''));
        $notes = trim((string)($payload['notes'] ?? ''));
        $payMethod = strtoupper(trim((string)($payload['payment_method'] ?? 'ONLINE')));
        $couponCode = strtoupper(trim((string)($payload['coupon_code'] ?? '')));
        $cartItems = $payload['items'] ?? [];

        if ($name === '' || $phone === '' || $addr1 === '' || $city === '' || $state === '' || $pincode === '') {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Please fill in all required shipping details.']);
            exit;
        }
        if (!is_array($cartItems) || empty($cartItems)) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Your cart is empty.']);
            exit;
        }

        if ($payMethod === 'COD' && !$codEnabled) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Cash on Delivery is currently disabled.']);
            exit;
        }

        // Rebuild authoritative line items from catalog
        $orderItems = [];
        $subtotalRupees = 0;
        foreach ($cartItems as $ci) {
            $pid = (string)($ci['id'] ?? '');
            $qty = max(1, (int)($ci['qty'] ?? 1));
            if (!isset($productMap[$pid])) {
                continue;
            }
            $prod = $productMap[$pid];
            $unitRupees = (int)$prod['price'];
            $subtotalRupees += ($unitRupees * $qty);
            $orderItems[] = [
                'variant_id'        => $prod['variant_id'] ?: $pid,
                'sku'               => $prod['sku'] ?: ('PBS-' . strtoupper($pid)),
                'title'             => $prod['title'],
                'unit_price_amount' => $unitRupees * 100,
                'quantity'          => $qty,
            ];
        }

        if (empty($orderItems)) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'No valid products found in cart.']);
            exit;
        }

        $discountRupees = 0;
        $appliedCoupon = null;
        $freeShippingByCoupon = false;
        if ($couponCode !== '') {
            $eval = pbsEvaluateCoupon($couponCode, $subtotalRupees);
            if ($eval['valid']) {
                $discountRupees = (int)$eval['discount_rupees'];
                $appliedCoupon = $eval;
                $freeShippingByCoupon = !empty($eval['free_shipping']);
            }
        }

        $shippingRupees = ($freeShippingByCoupon || $subtotalRupees >= $freeShipThresholdRupees) ? 0 : $defaultShipRupees;
        if ($payMethod === 'COD' && $codChargeRupees > 0) {
            $shippingRupees += $codChargeRupees;
        }

        $grandTotalRupees = max(0, $subtotalRupees + $shippingRupees - $discountRupees);

        try {
            $created = OrderService::createOrder([
                'customer_name'          => $name,
                'customer_email'         => $email,
                'customer_phone'         => $phone,
                'shipping_name'          => $name,
                'shipping_phone'         => $phone,
                'shipping_address_line1' => $addr1,
                'shipping_address_line2' => $addr2,
                'shipping_city'          => $city,
                'shipping_state'         => $state,
                'shipping_postal_code'   => $pincode,
                'customer_notes'         => $notes,
                'items'                  => $orderItems,
                'shipping_amount_paise'  => $shippingRupees * 100,
                'discount_amount_paise'  => $discountRupees * 100,
                'payment_method'         => $payMethod === 'COD' ? 'COD' : 'CASHFREE',
                'payment_status'         => 'PENDING',
                'order_status'           => 'PENDING',
                'coupon_code'            => $appliedCoupon ? $appliedCoupon['code'] : null,
            ]);

            if ($appliedCoupon) {
                try {
                    PromotionService::recordRedemption(
                        (string)$appliedCoupon['code'],
                        (string)$created['id'],
                        (int)($discountRupees * 100),
                        (int)($grandTotalRupees * 100),
                        null,
                        $name,
                        $phone
                    );
                } catch (\Throwable $e) {
                    // Non-fatal
                }
            }
            unset($_SESSION['pbs_shared_coupon']);

            $cfSessionId = null;
            if ($payMethod !== 'COD' && $cashfreeReady && $grandTotalRupees > 0) {
                $cfRes = CashfreePaymentService::createOrder([
                    'order_id'     => $created['order_number'],
                    'order_amount' => (float)$grandTotalRupees,
                    'customer_details' => [
                        'customer_id'    => preg_replace('/[^a-zA-Z0-9_-]/', '', $phone) ?: 'cust_guest',
                        'customer_name'  => $name,
                        'customer_phone' => preg_replace('/\D/', '', $phone) ?: '9876543210',
                        'customer_email' => $email ?: 'customer@probirdsports.com',
                    ],
                ]);
                if (!empty($cfRes['payment_session_id'])) {
                    $cfSessionId = $cfRes['payment_session_id'];
                }
            }

            echo json_encode([
                'ok'                 => true,
                'order_id'           => $created['id'],
                'order_number'       => $created['order_number'],
                'grand_total'        => $grandTotalRupees,
                'payment_method'     => $payMethod === 'COD' ? 'COD' : 'CASHFREE',
                'payment_session_id' => $cfSessionId,
                'cashfree_env'       => strtolower((string)($cfConfig['environment'] ?? 'SANDBOX')),
            ]);
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'Could not place order: ' . $e->getMessage()]);
        }
        exit;
    }
}

$activePromos = array_values(array_filter(
    PromotionService::getPromotions(),
    static fn(array $p): bool => ($p['effective_status'] ?? '') === 'ACTIVE' && !empty($p['show_in_cart'])
));
$activePage = 'shop';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | ProBird Sports</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/navbar.css">
    <link rel="stylesheet" href="assets/css/footer.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background-color: #08080a;
            color: #ffffff;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh;
        }
        .pbs-chk-wrap {
            max-width: 1200px;
            margin: 0 auto;
            padding: clamp(2.5rem, 5vw, 4rem) clamp(1.25rem, 3vw, 2rem) 5rem;
        }
        .pbs-chk-head {
            margin-bottom: 2rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding-bottom: 1.5rem;
        }
        .pbs-chk-eyebrow {
            display: inline-block;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: #E50919;
            margin-bottom: 0.5rem;
        }
        .pbs-chk-title {
            font-size: clamp(1.9rem, 3.6vw, 2.75rem);
            font-weight: 800;
            letter-spacing: -0.03em;
        }
        .pbs-chk-grid {
            display: grid;
            grid-template-columns: 1.25fr 0.85fr;
            gap: 2.25rem;
            align-items: start;
        }
        .pbs-chk-card {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.09);
            border-radius: 16px;
            padding: 1.75rem;
            margin-bottom: 1.5rem;
        }
        .pbs-chk-card__title {
            font-size: 1.05rem;
            font-weight: 700;
            margin-bottom: 1.25rem;
            color: #ffffff;
        }
        .pbs-chk-fields {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.15rem;
        }
        .pbs-chk-field {
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
        }
        .pbs-chk-field--full { grid-column: 1 / -1; }
        .pbs-chk-label {
            font-size: 0.72rem;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #a1a1aa;
        }
        .pbs-chk-input {
            width: 100%;
            background: #0c0c10;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 9px;
            padding: 0.78rem 0.95rem;
            color: #ffffff;
            font-family: inherit;
            font-size: 0.9rem;
            outline: none;
            transition: border-color 0.2s ease;
        }
        .pbs-chk-input:focus { border-color: #E50919; }
        .pbs-pay-opt {
            display: flex;
            align-items: flex-start;
            gap: 0.85rem;
            padding: 1rem 1.1rem;
            border-radius: 12px;
            background: #0c0c10;
            border: 1px solid rgba(255, 255, 255, 0.1);
            cursor: pointer;
            margin-bottom: 0.85rem;
            transition: border-color 0.2s ease, background-color 0.2s ease;
        }
        .pbs-pay-opt.is-selected {
            border-color: #E50919;
            background: rgba(229, 9, 25, 0.07);
        }
        .pbs-pay-opt input { margin-top: 3px; accent-color: #E50919; }
        .pbs-chk-summary-row {
            display: flex;
            justify-content: space-between;
            font-size: 0.9rem;
            color: #d4d4d8;
            margin-bottom: 0.7rem;
        }
        .pbs-chk-total-box {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.95rem 1.1rem;
            border-radius: 11px;
            background: rgba(34, 197, 94, 0.08);
            border: 1px solid rgba(34, 197, 94, 0.25);
            font-size: 1.1rem;
            font-weight: 800;
            margin: 1rem 0 1.25rem;
        }
        .pbs-applied-bar {
            display: none;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 0.65rem 0.9rem;
            border-radius: 10px;
            background: rgba(34, 197, 94, 0.1);
            border: 1px solid rgba(34, 197, 94, 0.35);
            margin-bottom: 0.9rem;
        }
        .pbs-offers-box {
            border: 1px solid rgba(255, 255, 255, 0.09);
            border-radius: 12px;
            padding: 0.9rem;
            background: #0a0a0e;
            margin-bottom: 1.1rem;
        }
        .pbs-offers-head {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #4ade80;
            margin-bottom: 0.7rem;
        }
        .pbs-offer-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 0.75rem 0.85rem;
            border-radius: 10px;
            background: #101015;
            border: 1px solid rgba(255, 255, 255, 0.08);
            margin-bottom: 0.55rem;
            transition: border-color 0.2s ease, background-color 0.2s ease;
        }
        .pbs-offer-item:last-child { margin-bottom: 0; }
        .pbs-offer-item.is-applied {
            border-color: rgba(34, 197, 94, 0.55);
            background: rgba(34, 197, 94, 0.06);
        }
        .pbs-offer-code {
            display: inline-block;
            font-family: monospace;
            font-size: 0.76rem;
            font-weight: 800;
            letter-spacing: 0.05em;
            padding: 2px 8px;
            border-radius: 6px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px dashed rgba(255, 255, 255, 0.25);
            color: #ffffff;
            margin-bottom: 4px;
        }
        .pbs-offer-apply-btn {
            padding: 0.42rem 0.95rem;
            border-radius: 8px;
            background: transparent;
            border: 1px solid rgba(255, 255, 255, 0.22);
            color: #ffffff;
            font-size: 0.74rem;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            cursor: pointer;
            flex-shrink: 0;
            transition: all 0.2s ease;
        }
        .pbs-offer-apply-btn:hover {
            border-color: #E50919;
            color: #ff5c6a;
        }
        .pbs-offer-apply-btn.is-applied {
            background: rgba(34, 197, 94, 0.16);
            border-color: rgba(34, 197, 94, 0.45);
            color: #4ade80;
            text-transform: none;
            cursor: default;
        }
        .pbs-chk-btn {
            width: 100%;
            margin-top: 1.25rem;
            padding: 0.95rem 1.4rem;
            border: none;
            border-radius: 999px;
            background: #E50919;
            color: #ffffff;
            font-family: inherit;
            font-size: 0.9rem;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.2s ease, transform 0.16s ease;
        }
        .pbs-chk-btn:hover { background: #c90817; transform: translateY(-1px); }
        .pbs-chk-btn:disabled { opacity: 0.6; cursor: not-allowed; }
        .pbs-coupon-row {
            display: flex;
            gap: 0.5rem;
            margin: 1rem 0 0.75rem;
        }
        .pbs-coupon-apply {
            padding: 0 1.1rem;
            border-radius: 9px;
            background: #18181b;
            border: 1px solid rgba(255, 255, 255, 0.14);
            color: #ffffff;
            font-weight: 600;
            font-size: 0.82rem;
            cursor: pointer;
        }
        .pbs-coupon-pill {
            display: inline-block;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 999px;
            background: rgba(229, 9, 25, 0.12);
            border: 1px dashed rgba(229, 9, 25, 0.45);
            color: #ff5c6a;
            cursor: pointer;
            margin: 0 6px 6px 0;
        }
        @media (max-width: 900px) {
            .pbs-chk-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 600px) {
            .pbs-chk-fields { grid-template-columns: 1fr; }
        }
    </style>
    <?php if ($cashfreeReady): ?>
        <script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>
    <?php endif; ?>
</head>
<body>
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <main class="pbs-chk-wrap">
        <div class="pbs-chk-head">
            <span class="pbs-chk-eyebrow">Secure Checkout</span>
            <h1 class="pbs-chk-title">Complete Your Order.</h1>
        </div>

        <div id="pbsCheckoutEmpty" style="display: none; text-align: center; padding: 4rem 1rem;">
            <h2 style="font-size: 1.4rem; margin-bottom: 0.6rem;">Your cart is empty</h2>
            <p style="color: #a1a1aa; margin-bottom: 1.5rem;">Add equipment from our shop before checking out.</p>
            <a href="/shop" class="pbs-chk-btn" style="display: inline-block; width: auto; text-decoration: none; padding: 0.85rem 1.8rem;">Explore Shop &rarr;</a>
        </div>

        <div id="pbsCheckoutSuccess" style="display: none;" class="pbs-chk-card">
            <span style="display: inline-block; background: rgba(34, 197, 94, 0.16); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.35); padding: 4px 12px; border-radius: 999px; font-size: 0.75rem; font-weight: 700; margin-bottom: 1rem;">ORDER CONFIRMED</span>
            <h2 style="font-size: 1.65rem; margin-bottom: 0.5rem;">Thank you for your order!</h2>
            <p style="color: #a1a1aa; margin-bottom: 1.25rem;">
                Order Reference: <strong id="pbsConfirmedNum" style="color: #ffffff; font-family: monospace;"></strong> &bull;
                Total: <strong id="pbsConfirmedTotal" style="color: #ffffff;"></strong>
            </p>
            <a href="/shop" class="pbs-chk-btn" style="display: inline-block; width: auto; text-decoration: none; padding: 0.85rem 1.8rem;">Continue Shopping &rarr;</a>
        </div>

        <div id="pbsCheckoutGrid" class="pbs-chk-grid">
            <div>
                <div class="pbs-chk-card">
                    <h2 class="pbs-chk-card__title">1. Contact &amp; Shipping Address</h2>
                    <div class="pbs-chk-fields">
                        <div class="pbs-chk-field">
                            <label class="pbs-chk-label" for="chkName">Full Name *</label>
                            <input class="pbs-chk-input" id="chkName" type="text" placeholder="Rahul Sharma" required>
                        </div>
                        <div class="pbs-chk-field">
                            <label class="pbs-chk-label" for="chkPhone">Phone / WhatsApp *</label>
                            <input class="pbs-chk-input" id="chkPhone" type="tel" placeholder="+91 98765 43210" required>
                        </div>
                        <div class="pbs-chk-field pbs-chk-field--full">
                            <label class="pbs-chk-label" for="chkEmail">Email Address</label>
                            <input class="pbs-chk-input" id="chkEmail" type="email" placeholder="you@example.com">
                        </div>
                        <div class="pbs-chk-field pbs-chk-field--full">
                            <label class="pbs-chk-label" for="chkAddr1">Address Line 1 *</label>
                            <input class="pbs-chk-input" id="chkAddr1" type="text" placeholder="House / Flat / Street" required>
                        </div>
                        <div class="pbs-chk-field pbs-chk-field--full">
                            <label class="pbs-chk-label" for="chkAddr2">Address Line 2 (Optional)</label>
                            <input class="pbs-chk-input" id="chkAddr2" type="text" placeholder="Landmark / Area">
                        </div>
                        <div class="pbs-chk-field">
                            <label class="pbs-chk-label" for="chkCity">City *</label>
                            <input class="pbs-chk-input" id="chkCity" type="text" placeholder="Hyderabad" required>
                        </div>
                        <div class="pbs-chk-field">
                            <label class="pbs-chk-label" for="chkState">State *</label>
                            <input class="pbs-chk-input" id="chkState" type="text" placeholder="Telangana" required>
                        </div>
                        <div class="pbs-chk-field">
                            <label class="pbs-chk-label" for="chkPin">PIN Code *</label>
                            <input class="pbs-chk-input" id="chkPin" type="text" maxlength="6" placeholder="500081" required>
                        </div>
                        <div class="pbs-chk-field">
                            <label class="pbs-chk-label" for="chkNotes">Order Notes</label>
                            <input class="pbs-chk-input" id="chkNotes" type="text" placeholder="Delivery instructions">
                        </div>
                    </div>
                </div>
            </div>

            <aside class="pbs-chk-card" style="position: sticky; top: 6rem;">
                <h2 class="pbs-chk-card__title">Order Summary</h2>
                <div id="pbsChkItems" style="margin-bottom: 1rem;"></div>

                <!-- Applied Coupon Bar -->
                <div id="pbsAppliedBar" class="pbs-applied-bar">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#4ade80" stroke-width="2"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>
                        <strong id="pbsAppliedBarCode" style="font-size: 0.84rem; color: #ffffff; font-family: monospace;"></strong>
                        <span style="font-size: 0.72rem; font-weight: 700; padding: 2px 8px; border-radius: 6px; background: rgba(34, 197, 94, 0.18); color: #4ade80;">Applied</span>
                    </div>
                    <button type="button" onclick="window.removeAppliedCoupon()" style="background: none; border: none; color: #ff5c6a; font-size: 0.78rem; font-weight: 600; text-decoration: underline; cursor: pointer;">Remove</button>
                </div>

                <?php if (!empty($activePromos)): ?>
                    <div class="pbs-offers-box">
                        <div class="pbs-offers-head">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
                            <span>Available Offers</span>
                        </div>
                        <?php foreach ($activePromos as $ap):
                            $apCode = (string)($ap['code'] ?? '');
                            $apType = strtoupper((string)($ap['discount_type'] ?? 'PERCENTAGE'));
                            $apVal = (int)($ap['discount_value'] ?? 0);
                            $apDesc = trim((string)($ap['description'] ?? ''));
                            if ($apDesc === '') {
                                if ($apType === 'PERCENTAGE') $apDesc = "{$apVal}% off your order with code {$apCode}.";
                                elseif ($apType === 'FIXED_AMOUNT' || $apType === 'FIXED') $apDesc = '₹' . number_format($apVal / 100) . " off your order with code {$apCode}.";
                                elseif ($apType === 'FREE_SHIPPING') $apDesc = "Free delivery on your order with code {$apCode}.";
                                else $apDesc = "Special discount with code {$apCode}.";
                            }
                        ?>
                            <div class="pbs-offer-item" data-offer-card="<?= htmlspecialchars($apCode, ENT_QUOTES, 'UTF-8') ?>">
                                <div>
                                    <span class="pbs-offer-code"><?= htmlspecialchars($apCode, ENT_QUOTES, 'UTF-8') ?></span>
                                    <div style="font-size: 0.76rem; color: #a1a1aa; line-height: 1.4;"><?= htmlspecialchars($apDesc, ENT_QUOTES, 'UTF-8') ?></div>
                                </div>
                                <button type="button" class="pbs-offer-apply-btn" data-offer-btn="<?= htmlspecialchars($apCode, ENT_QUOTES, 'UTF-8') ?>" onclick="window.applyCouponCode('<?= htmlspecialchars($apCode, ENT_QUOTES, 'UTF-8') ?>')">
                                    Apply
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="pbs-coupon-row">
                    <input type="text" id="chkCouponInp" class="pbs-chk-input" placeholder="Have another promo code?" style="text-transform: uppercase;">
                    <button type="button" id="chkCouponBtn" class="pbs-coupon-apply" onclick="window.applyCouponCode()">Apply</button>
                </div>
                <div id="chkCouponMsg" style="font-size: 0.78rem; margin-bottom: 0.85rem; display: none; align-items: center; justify-content: space-between; gap: 8px;"></div>

                <div style="border-top: 1px solid rgba(255, 255, 255, 0.08); padding-top: 0.95rem;">
                    <div class="pbs-chk-summary-row"><span>Subtotal</span><strong id="chkSubtotal">&#8377;0</strong></div>
                    <div class="pbs-chk-summary-row" id="chkDiscountRow" style="display: none; color: #4ade80;"><span id="chkDiscountLabel">Discount</span><strong id="chkDiscount">-&#8377;0</strong></div>
                    <div class="pbs-chk-summary-row"><span>Shipping Charges</span><strong id="chkShipping">&#8377;0</strong></div>
                    <div class="pbs-chk-summary-row" id="chkCodFeeRow" style="display: none;"><span>COD Fee</span><strong id="chkCodFee">&#8377;0</strong></div>
                    <div class="pbs-chk-summary-row"><span>Taxes</span><span style="color: #a1a1aa;">Included</span></div>
                </div>

                <div class="pbs-chk-total-box">
                    <span>Total Payable</span>
                    <span id="chkGrandTotal">&#8377;0</span>
                </div>

                <!-- Payment Method inside Summary Card -->
                <div style="margin-bottom: 0.5rem;">
                    <div style="font-size: 0.7rem; font-weight: 700; letter-spacing: 0.1em; text-transform: uppercase; color: #a1a1aa; margin-bottom: 0.65rem;">Payment Method</div>
                    <label class="pbs-pay-opt is-selected" id="optOnline">
                        <input type="radio" name="payMethod" value="ONLINE" checked>
                        <div>
                            <div style="font-weight: 700; font-size: 0.9rem;">Online Payment</div>
                            <div style="font-size: 0.76rem; color: #a1a1aa; margin-top: 2px;">UPI, GPay, Cards &amp; NetBanking</div>
                        </div>
                    </label>

                    <?php if ($codEnabled): ?>
                        <label class="pbs-pay-opt" id="optCod">
                            <input type="radio" name="payMethod" value="COD">
                            <div>
                                <div style="font-weight: 700; font-size: 0.9rem;">
                                    Cash on Delivery (COD)
                                    <?php if ($codChargeRupees > 0): ?>
                                        <span style="font-size: 0.75rem; color: #ff5c6a; margin-left: 6px;">+&#8377;<?= number_format($codChargeRupees) ?> fee</span>
                                    <?php endif; ?>
                                </div>
                                <div style="font-size: 0.76rem; color: #a1a1aa; margin-top: 2px;">Pay in cash or UPI upon delivery</div>
                            </div>
                        </label>
                    <?php endif; ?>
                </div>

                <div id="chkErrorMsg" style="display: none; color: #ff5c6a; font-size: 0.82rem; font-weight: 600; margin-top: 0.65rem;"></div>

                <button type="button" id="chkPlaceOrderBtn" class="pbs-chk-btn">PROCEED TO PAYMENT &rarr;</button>
                <div style="display: flex; align-items: center; justify-content: center; gap: 6px; margin-top: 0.85rem; font-size: 0.76rem; color: #a1a1aa;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                    <span>Safe &amp; Secure Payments</span>
                </div>
            </aside>
        </div>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script>
    (function () {
        const CATALOG = <?= json_encode($productMap) ?>;
        const FREE_THRESHOLD = <?= (int)$freeShipThresholdRupees ?>;
        const DEFAULT_SHIP = <?= (int)$defaultShipRupees ?>;
        const COD_FEE = <?= (int)$codChargeRupees ?>;
        const ITEMS_KEY = 'pbs_cart_items';
        const COUNT_KEY = 'pbs_cart_count';

        let cartItems = [];
        try {
            const raw = JSON.parse(localStorage.getItem(ITEMS_KEY) || '{}');
            Object.keys(raw).forEach(id => {
                const entry = raw[id];
                const qty = Math.max(0, parseInt((entry && typeof entry === 'object') ? entry.qty : entry, 10) || 0);
                if (qty > 0 && CATALOG[id]) {
                    cartItems.push({ id, qty, prod: CATALOG[id] });
                }
            });
        } catch (e) {}

        const gridEl = document.getElementById('pbsCheckoutGrid');
        const emptyEl = document.getElementById('pbsCheckoutEmpty');
        const successEl = document.getElementById('pbsCheckoutSuccess');

        if (!cartItems.length) {
            gridEl.style.display = 'none';
            emptyEl.style.display = 'block';
            return;
        }

        let appliedCoupon = '';
        let discountRupees = 0;
        let freeShippingCoupon = false;

        function getPayMethod() {
            const checked = document.querySelector('input[name="payMethod"]:checked');
            return checked ? checked.value : 'ONLINE';
        }

        document.querySelectorAll('input[name="payMethod"]').forEach(r => {
            r.addEventListener('change', () => {
                document.querySelectorAll('.pbs-pay-opt').forEach(o => o.classList.remove('is-selected'));
                r.closest('.pbs-pay-opt').classList.add('is-selected');
                renderTotals();
            });
        });

        const itemsBox = document.getElementById('pbsChkItems');
        let subtotal = 0;
        itemsBox.innerHTML = cartItems.map(it => {
            const line = it.prod.price * it.qty;
            subtotal += line;
            return '<div style="display:flex;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px solid rgba(255,255,255,0.06);font-size:0.86rem;">' +
                '<div><div style="font-weight:600;color:#fff;">' + it.prod.title + '</div>' +
                '<div style="font-size:0.75rem;color:#a1a1aa;">Qty: ' + it.qty + '</div></div>' +
                '<strong>\u20B9' + line.toLocaleString('en-IN') + '</strong></div>';
        }).join('');

        function renderTotals() {
            const ship = (freeShippingCoupon || subtotal >= FREE_THRESHOLD) ? 0 : DEFAULT_SHIP;
            const codFee = (getPayMethod() === 'COD' && COD_FEE > 0) ? COD_FEE : 0;
            const total = Math.max(0, subtotal + ship + codFee - discountRupees);

            document.getElementById('chkSubtotal').textContent = '\u20B9' + subtotal.toLocaleString('en-IN');
            document.getElementById('chkShipping').textContent = ship === 0 ? 'FREE' : ('\u20B9' + ship.toLocaleString('en-IN'));

            const codRow = document.getElementById('chkCodFeeRow');
            if (codFee > 0) {
                codRow.style.display = 'flex';
                document.getElementById('chkCodFee').textContent = '\u20B9' + codFee.toLocaleString('en-IN');
            } else {
                codRow.style.display = 'none';
            }

            const discRow = document.getElementById('chkDiscountRow');
            const discLabel = document.getElementById('chkDiscountLabel');
            if (discountRupees > 0) {
                discRow.style.display = 'flex';
                if (discLabel) discLabel.textContent = 'Discount (' + appliedCoupon + ')';
                document.getElementById('chkDiscount').textContent = '-\u20B9' + discountRupees.toLocaleString('en-IN');
            } else {
                discRow.style.display = 'none';
            }

            document.getElementById('chkGrandTotal').textContent = '\u20B9' + total.toLocaleString('en-IN');
        }
        renderTotals();

        function syncCouponUiState() {
            const btn = document.getElementById('chkCouponBtn');
            const inp = document.getElementById('chkCouponInp');
            const appliedBar = document.getElementById('pbsAppliedBar');
            const appliedBarCode = document.getElementById('pbsAppliedBarCode');

            if (appliedBar) {
                if (appliedCoupon) {
                    appliedBar.style.display = 'flex';
                    if (appliedBarCode) appliedBarCode.textContent = appliedCoupon;
                } else {
                    appliedBar.style.display = 'none';
                }
            }

            document.querySelectorAll('[data-offer-card]').forEach(card => {
                const c = (card.getAttribute('data-offer-card') || '').toUpperCase();
                card.classList.toggle('is-applied', !!appliedCoupon && c === appliedCoupon);
            });

            document.querySelectorAll('[data-offer-btn]').forEach(oBtn => {
                const c = (oBtn.getAttribute('data-offer-btn') || '').toUpperCase();
                const isAct = !!appliedCoupon && c === appliedCoupon;
                oBtn.classList.toggle('is-applied', isAct);
                oBtn.textContent = isAct ? 'Applied' : 'Apply';
                oBtn.disabled = isAct;
            });

            if (btn) {
                if (appliedCoupon) {
                    btn.textContent = 'Applied \u2713';
                    btn.style.background = 'rgba(34, 197, 94, 0.16)';
                    btn.style.borderColor = 'rgba(34, 197, 94, 0.45)';
                    btn.style.color = '#4ade80';
                    btn.disabled = true;
                } else {
                    btn.textContent = 'Apply';
                    btn.style.background = '#18181b';
                    btn.style.borderColor = 'rgba(255, 255, 255, 0.14)';
                    btn.style.color = '#ffffff';
                    btn.disabled = false;
                }
            }
            if (inp) {
                inp.readOnly = !!appliedCoupon;
            }
        }

        window.removeAppliedCoupon = function () {
            appliedCoupon = '';
            discountRupees = 0;
            freeShippingCoupon = false;
            try { localStorage.removeItem('pbs_shared_coupon'); } catch (e) {}
            const inp = document.getElementById('chkCouponInp');
            const msgEl = document.getElementById('chkCouponMsg');
            if (inp) inp.value = '';
            if (msgEl) msgEl.style.display = 'none';
            syncCouponUiState();
            renderTotals();
        };

        // Auto-apply shareable coupon from ?coupon= link or saved browser storage
        (function () {
            try {
                const qp = new URLSearchParams(window.location.search).get('coupon');
                const phpPre = <?= json_encode($preloadedCoupon ?? '') ?>;
                const saved = qp || phpPre || localStorage.getItem('pbs_shared_coupon') || '';
                const clean = String(saved).trim().toUpperCase();
                if (clean) {
                    localStorage.setItem('pbs_shared_coupon', clean);
                    setTimeout(() => { window.applyCouponCode(clean); }, 50);
                }
            } catch (e) {}
        })();

        window.applyCouponCode = function (forcedCode) {
            const inp = document.getElementById('chkCouponInp');
            const msgEl = document.getElementById('chkCouponMsg');
            const code = (forcedCode || inp.value || '').trim().toUpperCase();
            if (forcedCode) inp.value = code;
            if (!code) return;

            fetch('/checkout', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'validate_coupon', code, subtotal })
            })
            .then(r => r.json())
            .then(d => {
                msgEl.style.display = 'flex';
                if (d && d.valid) {
                    appliedCoupon = d.code;
                    discountRupees = d.discount_rupees || 0;
                    freeShippingCoupon = !!d.free_shipping;
                    msgEl.style.color = '#4ade80';
                    msgEl.innerHTML = '<span>Applied <strong>' + d.code + '</strong>' +
                        (discountRupees > 0 ? (' (-\u20B9' + discountRupees + ')') : ' (Free Shipping)') +
                        '</span><button type="button" onclick="window.removeAppliedCoupon()" style="background:none;border:none;color:#a1a1aa;font-size:0.75rem;text-decoration:underline;cursor:pointer;">Remove</button>';
                } else {
                    appliedCoupon = '';
                    discountRupees = 0;
                    freeShippingCoupon = false;
                    msgEl.style.color = '#ff5c6a';
                    msgEl.textContent = (d && d.error) ? d.error : 'Invalid coupon code.';
                }
                syncCouponUiState();
                renderTotals();
            });
        };

        document.getElementById('chkPlaceOrderBtn').addEventListener('click', function () {
            const btn = this;
            const errEl = document.getElementById('chkErrorMsg');
            errEl.style.display = 'none';

            const payload = {
                action: 'place_order',
                name: document.getElementById('chkName').value.trim(),
                phone: document.getElementById('chkPhone').value.trim(),
                email: document.getElementById('chkEmail').value.trim(),
                address_line1: document.getElementById('chkAddr1').value.trim(),
                address_line2: document.getElementById('chkAddr2').value.trim(),
                city: document.getElementById('chkCity').value.trim(),
                state: document.getElementById('chkState').value.trim(),
                postal_code: document.getElementById('chkPin').value.trim(),
                notes: document.getElementById('chkNotes').value.trim(),
                payment_method: getPayMethod(),
                coupon_code: appliedCoupon,
                items: cartItems.map(it => ({ id: it.id, qty: it.qty }))
            };

            btn.disabled = true;
            btn.textContent = 'Placing Order...';

            fetch('/checkout', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(r => r.json())
            .then(data => {
                if (!data || !data.ok) {
                    errEl.textContent = (data && data.error) ? data.error : 'Could not place order.';
                    errEl.style.display = 'block';
                    return;
                }

                localStorage.removeItem(ITEMS_KEY);
                localStorage.setItem(COUNT_KEY, '0');
                localStorage.removeItem('pbs_shared_coupon');
                const navBadge = document.getElementById('pbsNavCartCount');
                if (navBadge) navBadge.textContent = '0';

                if (data.payment_session_id && typeof Cashfree === 'function') {
                    const cf = Cashfree({ mode: data.cashfree_env === 'production' ? 'production' : 'sandbox' });
                    cf.checkout({ paymentSessionId: data.payment_session_id, redirectTarget: '_self' });
                    return;
                }

                gridEl.style.display = 'none';
                document.getElementById('pbsConfirmedNum').textContent = data.order_number;
                document.getElementById('pbsConfirmedTotal').textContent = '\u20B9' + Number(data.grand_total).toLocaleString('en-IN');
                successEl.style.display = 'block';
            })
            .catch(() => {
                errEl.textContent = 'Network error while placing order.';
                errEl.style.display = 'block';
            })
            .finally(() => {
                btn.disabled = false;
                btn.textContent = 'PROCEED TO PAYMENT \u2192';
            });
        });
    })();
    </script>
</body>
</html>
