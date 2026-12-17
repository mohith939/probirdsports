<?php
require_once __DIR__ . '/src/bootstrap.php';

use Nutronyx\Services\InquiryService;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw ?: '', true);
    if (!is_array($payload)) {
        $payload = $_POST;
    }

    $name = trim((string) ($payload['name'] ?? ''));
    if ($name === '') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Representative name is required.']);
        exit;
    }

    try {
        $record = InquiryService::createInquiry([
            'type'     => 'CONTACT',
            'name'     => $name,
            'email'    => (string) ($payload['email'] ?? ''),
            'phone'    => (string) ($payload['phone'] ?? ''),
            'company'  => (string) ($payload['organization'] ?? ''),
            'category' => (string) ($payload['category'] ?? ''),
            'message'  => (string) ($payload['message'] ?? ''),
        ]);
        echo json_encode(['ok' => true, 'id' => $record['id']]);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Could not save enquiry.']);
    }
    exit;
}

$activePage = 'contact';
$whatsappNumber = '919296810932'; // ProBird Sports WhatsApp Desk (digits only)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact ProBird Sports | Procurement &amp; Wholesale Desk</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/navbar.css">
    <link rel="stylesheet" href="assets/css/contact.css">
    <link rel="stylesheet" href="assets/css/footer.css">
    <link rel="stylesheet" href="assets/css/section-reveal.css">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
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
        <section class="pbs-contact-minimal" aria-label="Contact ProBird Sports">
            <div class="pbs-contact-container">
                <div class="pbs-contact-layout">
                    <!-- Left: Minimalist Editorial Column -->
                    <aside class="pbs-contact-aside">
                        <div class="pbs-contact-status">
                            <span class="pbs-contact-status__dot" aria-hidden="true"></span>
                            <span>Direct Wholesale Desk</span>
                        </div>

                        <h1 class="pbs-contact-headline">
                            Let's talk <span>gear.</span>
                        </h1>

                        <p class="pbs-contact-lead">
                            Direct institutional quotes, academy kits, and bulk orders — straight from our supply desk.
                        </p>

                        <div class="pbs-contact-directory">
                            <div class="pbs-dir-row">
                                <span class="pbs-dir-label">WhatsApp</span>
                                <a
                                    href="https://wa.me/<?= htmlspecialchars($whatsappNumber, ENT_QUOTES, 'UTF-8') ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="pbs-dir-value pbs-dir-value--accent"
                                >
                                    Message Desk <span>&rarr;</span>
                                </a>
                            </div>

                            <div class="pbs-dir-row">
                                <span class="pbs-dir-label">Email</span>
                                <a href="mailto:procurement@probirdsports.com" class="pbs-dir-value">
                                    procurement@probirdsports.com
                                </a>
                            </div>

                            <div class="pbs-dir-row">
                                <span class="pbs-dir-label">Dispatch</span>
                                <span class="pbs-dir-value">Pan-India Institutional Network</span>
                            </div>

                            <div class="pbs-dir-row">
                                <span class="pbs-dir-label">Response</span>
                                <span class="pbs-dir-value">Under 4 business hours</span>
                            </div>
                        </div>
                    </aside>

                    <!-- Right: Clean Underline Form -->
                    <div class="pbs-contact-form-panel">
                        <div class="pbs-form-header">
                            <h2 class="pbs-form-header__title">Send an Enquiry</h2>
                            <span class="pbs-form-header__note">Direct to Admin Desk</span>
                        </div>

                        <form id="pbsEnquiryForm" class="pbs-enquiry-form" novalidate>
                            <div class="pbs-form-group">
                                <label for="repName" class="pbs-form-label">Your Name *</label>
                                <input
                                    type="text"
                                    id="repName"
                                    name="repName"
                                    class="pbs-form-input"
                                    placeholder="Coach Robert"
                                    required
                                >
                            </div>

                            <div class="pbs-form-group">
                                <label for="orgType" class="pbs-form-label">Organization *</label>
                                <select id="orgType" name="orgType" class="pbs-form-select" required>
                                    <option value="Sports Academy / Coaching Centre">Sports Academy / Coaching Centre</option>
                                    <option value="School / College / University">School / College / University</option>
                                    <option value="Sports Retailer / Reseller">Sports Retailer / Reseller</option>
                                    <option value="Club / Team Management">Club / Team Management</option>
                                    <option value="Corporate / Complex Buyer">Corporate / Complex Buyer</option>
                                    <option value="Tournament Organizer">Tournament Organizer</option>
                                </select>
                            </div>

                            <div class="pbs-form-group">
                                <label for="officialEmail" class="pbs-form-label">Email</label>
                                <input
                                    type="email"
                                    id="officialEmail"
                                    name="officialEmail"
                                    class="pbs-form-input"
                                    placeholder="procurement@school.edu"
                                >
                            </div>

                            <div class="pbs-form-group">
                                <label for="phoneNumber" class="pbs-form-label">Phone / WhatsApp</label>
                                <input
                                    type="tel"
                                    id="phoneNumber"
                                    name="phoneNumber"
                                    class="pbs-form-input"
                                    placeholder="+91 98765 43210"
                                >
                            </div>

                            <div class="pbs-form-group">
                                <label for="sportCategory" class="pbs-form-label">Sport Category</label>
                                <select id="sportCategory" name="sportCategory" class="pbs-form-select">
                                    <option value="Multiple Categories (Consolidated)">Multiple Categories (Consolidated)</option>
                                    <option value="Cricket">Cricket</option>
                                    <option value="Football">Football</option>
                                    <option value="Basketball">Basketball</option>
                                    <option value="Badminton">Badminton</option>
                                    <option value="Volleyball">Volleyball</option>
                                    <option value="Fitness &amp; Conditioning">Fitness &amp; Conditioning</option>
                                    <option value="Athletics &amp; Training">Athletics &amp; Training</option>
                                </select>
                            </div>

                            <div class="pbs-form-group">
                                <label for="estimatedUnits" class="pbs-form-label">Estimated Volume</label>
                                <input
                                    type="text"
                                    id="estimatedUnits"
                                    name="estimatedUnits"
                                    class="pbs-form-input"
                                    placeholder="e.g. 50 match balls, 10 bats"
                                >
                            </div>

                            <div class="pbs-form-group pbs-form-group--full">
                                <label for="tenderNotes" class="pbs-form-label">Requirements / Notes</label>
                                <textarea
                                    id="tenderNotes"
                                    name="tenderNotes"
                                    class="pbs-form-textarea"
                                    placeholder="Sizes, grade specs, delivery timeline, or custom branding..."
                                ></textarea>
                            </div>

                            <div class="pbs-enquiry-actions">
                                <button type="submit" id="pbsContactSubmitBtn" class="pbs-btn-submit">
                                    <span>Submit Enquiry</span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <line x1="5" y1="12" x2="19" y2="12"/>
                                        <polyline points="12 5 19 12 12 19"/>
                                    </svg>
                                </button>
                                <span class="pbs-form-footnote">Saved directly to our admin desk.</span>
                            </div>

                            <p id="pbsEnquiryStatus" class="pbs-enquiry-status" role="status" aria-live="polite"></p>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script>
    (function () {
        const form = document.getElementById('pbsEnquiryForm');
        const statusEl = document.getElementById('pbsEnquiryStatus');
        const waNumber = <?= json_encode($whatsappNumber) ?>;

        if (!form) return;

        function buildMessage() {
            const name  = document.getElementById('repName').value.trim();
            const org   = document.getElementById('orgType').value;
            const email = document.getElementById('officialEmail').value.trim();
            const phone = document.getElementById('phoneNumber').value.trim();
            const cat   = document.getElementById('sportCategory').value;
            const units = document.getElementById('estimatedUnits').value.trim();
            const notes = document.getElementById('tenderNotes').value.trim();

            return [
                '*PROBIRD SPORTS — EQUIPMENT ENQUIRY*',
                '----------------------------------------',
                'Representative: ' + (name || 'N/A'),
                'Organization Type: ' + org,
                email ? 'Official Email: ' + email : null,
                phone ? 'Phone / WhatsApp: ' + phone : null,
                'Primary Sport Category: ' + cat,
                units ? 'Estimated Units / Tiers: ' + units : null,
                notes ? 'Requirements / Notes: ' + notes : null,
            ].filter(Boolean).join('\n');
        }

        function showStatus(text, isError) {
            if (!statusEl) return;
            statusEl.textContent = text;
            statusEl.style.color = isError ? '#E50919' : '#22c55e';
            statusEl.classList.add('is-visible');
        }

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const repInput = document.getElementById('repName');
            const submitBtn = document.getElementById('pbsContactSubmitBtn');
            if (!repInput.value.trim()) {
                repInput.focus();
                showStatus('Please enter your name or representative name.', true);
                return;
            }

            const notesText = [
                document.getElementById('estimatedUnits').value.trim()
                    ? 'Estimated Volume: ' + document.getElementById('estimatedUnits').value.trim()
                    : null,
                document.getElementById('tenderNotes').value.trim() || null
            ].filter(Boolean).join('\n');

            const payload = {
                name: repInput.value.trim(),
                organization: document.getElementById('orgType').value,
                email: document.getElementById('officialEmail').value.trim(),
                phone: document.getElementById('phoneNumber').value.trim(),
                category: document.getElementById('sportCategory').value,
                message: notesText || 'General equipment enquiry'
            };

            if (submitBtn) submitBtn.disabled = true;

            fetch('/contact', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.ok) {
                    showStatus('Enquiry submitted! Our team will review and respond shortly.', false);
                    form.reset();
                } else {
                    showStatus((data && data.error) ? data.error : 'Could not submit enquiry. Please try again.', true);
                }
            })
            .catch(function () {
                showStatus('Network error while submitting enquiry. Please try again.', true);
            })
            .finally(function () {
                if (submitBtn) submitBtn.disabled = false;
            });
        });
    })();
    </script>

    <script src="assets/js/section-reveal.js" defer></script>
</body>
</html>
