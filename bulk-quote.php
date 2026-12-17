<?php
require_once __DIR__ . '/src/bootstrap.php';

use Nutronyx\Services\BulkOrderService;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw ?: '', true);
    if (!is_array($payload)) {
        $payload = $_POST;
    }

    $name = trim((string)($payload['customer_name'] ?? ''));
    $phone = trim((string)($payload['phone'] ?? ''));
    $item = trim((string)($payload['product_item'] ?? ''));
    $qty = (int)($payload['quantity'] ?? 0);

    if ($name === '' || $phone === '') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Name and Phone / WhatsApp number are required.']);
        exit;
    }
    if ($qty < 1) {
        $qty = 10;
    }

    try {
        $res = BulkOrderService::createBulkOrder([
            'customer_name'     => $name,
            'organization'      => (string)($payload['organization'] ?? ''),
            'phone'             => $phone,
            'email'             => (string)($payload['email'] ?? ''),
            'product_item'      => $item !== '' ? $item : 'Multiple Equipment Items',
            'quantity'          => $qty,
            'delivery_location' => (string)($payload['delivery_location'] ?? ''),
            'notes'             => (string)($payload['notes'] ?? ''),
        ]);
        echo json_encode(['ok' => true, 'id' => $res['id'], 'quote_number' => $res['quote_number']]);
    } catch (\Throwable $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Could not submit bulk order request.']);
    }
    exit;
}

$activePage = 'shop';
$prefillItem = trim((string)($_GET['item'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Quote &amp; Institutional Orders | ProBird Sports</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/navbar.css">
    <link rel="stylesheet" href="assets/css/contact.css">
    <link rel="stylesheet" href="assets/css/footer.css">
    <link rel="stylesheet" href="assets/css/section-reveal.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background-color: #08080a;
            color: #ffffff;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh;
        }
    </style>
</head>
<body>

    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <main>
        <section class="pbs-contact-minimal" aria-label="Bulk Quote Request">
            <div class="pbs-contact-container">
                <div class="pbs-contact-layout">
                    <aside class="pbs-contact-aside">
                        <div class="pbs-contact-status">
                            <span class="pbs-contact-status__dot" aria-hidden="true"></span>
                            <span>Institutional &amp; Bulk Orders</span>
                        </div>

                        <h1 class="pbs-contact-headline">
                            Request a <span>Bulk Quote.</span>
                        </h1>

                        <p class="pbs-contact-lead">
                            Submit your quantity and equipment requirements directly to our admin procurement desk for fast wholesale pricing.
                        </p>

                        <div class="pbs-contact-directory">
                            <div class="pbs-dir-row">
                                <span class="pbs-dir-label">Minimum</span>
                                <span class="pbs-dir-value">10+ Units / Team Kits</span>
                            </div>
                            <div class="pbs-dir-row">
                                <span class="pbs-dir-label">Pricing</span>
                                <span class="pbs-dir-value">Volume Tiered Wholesale</span>
                            </div>
                            <div class="pbs-dir-row">
                                <span class="pbs-dir-label">Turnaround</span>
                                <span class="pbs-dir-value">Quote within 4 business hours</span>
                            </div>
                            <div class="pbs-dir-row">
                                <span class="pbs-dir-label">Support</span>
                                <a href="/contact" class="pbs-dir-value pbs-dir-value--accent">General Contact <span>&rarr;</span></a>
                            </div>
                        </div>
                    </aside>

                    <div class="pbs-contact-form-panel">
                        <div class="pbs-form-header">
                            <h2 class="pbs-form-header__title">Bulk Order Details</h2>
                            <span class="pbs-form-header__note">Direct to Admin Portal</span>
                        </div>

                        <form id="pbsBulkQuoteForm" class="pbs-enquiry-form" novalidate>
                            <div class="pbs-form-group">
                                <label for="blkName" class="pbs-form-label">Your Name *</label>
                                <input type="text" id="blkName" class="pbs-form-input" placeholder="Coach Robert" required>
                            </div>

                            <div class="pbs-form-group">
                                <label for="blkOrg" class="pbs-form-label">School / Academy / Club</label>
                                <input type="text" id="blkOrg" class="pbs-form-input" placeholder="e.g. St. Xavier Sports Academy">
                            </div>

                            <div class="pbs-form-group">
                                <label for="blkPhone" class="pbs-form-label">Phone / WhatsApp *</label>
                                <input type="tel" id="blkPhone" class="pbs-form-input" placeholder="+91 98765 43210" required>
                            </div>

                            <div class="pbs-form-group">
                                <label for="blkEmail" class="pbs-form-label">Official Email</label>
                                <input type="email" id="blkEmail" class="pbs-form-input" placeholder="procurement@academy.in">
                            </div>

                            <div class="pbs-form-group">
                                <label for="blkItem" class="pbs-form-label">Equipment / Product *</label>
                                <input type="text" id="blkItem" class="pbs-form-input" value="<?= htmlspecialchars($prefillItem, ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. English Willow Cricket Bat" required>
                            </div>

                            <div class="pbs-form-group">
                                <label for="blkQty" class="pbs-form-label">Quantity (Units) *</label>
                                <input type="number" id="blkQty" min="1" step="1" value="25" class="pbs-form-input" required>
                            </div>

                            <div class="pbs-form-group pbs-form-group--full">
                                <label for="blkLocation" class="pbs-form-label">Delivery City / PIN Code</label>
                                <input type="text" id="blkLocation" class="pbs-form-input" placeholder="e.g. Hyderabad - 500081">
                            </div>

                            <div class="pbs-form-group pbs-form-group--full">
                                <label for="blkNotes" class="pbs-form-label">Specifications / Notes</label>
                                <textarea id="blkNotes" class="pbs-form-textarea" placeholder="Sizes, grades, custom branding, or target delivery date..."></textarea>
                            </div>

                            <div class="pbs-enquiry-actions">
                                <button type="submit" id="blkSubmitBtn" class="pbs-btn-submit">
                                    <span>Submit Bulk Quote Request</span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <line x1="5" y1="12" x2="19" y2="12"/>
                                        <polyline points="12 5 19 12 12 19"/>
                                    </svg>
                                </button>
                                <span class="pbs-form-footnote">Saved directly to our bulk order desk.</span>
                            </div>

                            <p id="blkStatus" class="pbs-enquiry-status" role="status" aria-live="polite"></p>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script src="assets/js/section-reveal.js" defer></script>
    <script>
    (function () {
        const form = document.getElementById('pbsBulkQuoteForm');
        const statusEl = document.getElementById('blkStatus');
        const submitBtn = document.getElementById('blkSubmitBtn');
        if (!form) return;

        function showStatus(text, isError) {
            statusEl.textContent = text;
            statusEl.style.color = isError ? '#E50919' : '#22c55e';
            statusEl.classList.add('is-visible');
        }

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const name = document.getElementById('blkName').value.trim();
            const phone = document.getElementById('blkPhone').value.trim();
            const item = document.getElementById('blkItem').value.trim();
            const qty = parseInt(document.getElementById('blkQty').value, 10) || 0;

            if (!name || !phone) {
                showStatus('Please enter your name and phone / WhatsApp number.', true);
                return;
            }
            if (!item || qty < 1) {
                showStatus('Please specify the equipment item and quantity.', true);
                return;
            }

            submitBtn.disabled = true;
            fetch('/bulk-quote', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    customer_name: name,
                    organization: document.getElementById('blkOrg').value.trim(),
                    phone: phone,
                    email: document.getElementById('blkEmail').value.trim(),
                    product_item: item,
                    quantity: qty,
                    delivery_location: document.getElementById('blkLocation').value.trim(),
                    notes: document.getElementById('blkNotes').value.trim()
                })
            })
            .then(r => r.json())
            .then(data => {
                if (data && data.ok) {
                    showStatus('Bulk quote ' + data.quote_number + ' submitted! Our team will review it shortly.', false);
                    form.reset();
                } else {
                    showStatus((data && data.error) ? data.error : 'Could not submit bulk quote.', true);
                }
            })
            .catch(() => {
                showStatus('Network error while submitting request.', true);
            })
            .finally(() => {
                submitBtn.disabled = false;
            });
        });
    })();
    </script>
</body>
</html>
