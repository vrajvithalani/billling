<?php
require_once '../core/auth.php';
require_once '../core/database.php';
requireAuth();

$error = '';
$success = '';
$invoiceCreated = false;

// Pre-select patient if passed via URL
$preselectedPatientId = (int)($_GET['patient_id'] ?? 0);
$preselectedServiceId = (int)($_GET['service_id'] ?? 0);

// Get all patients and services for dropdowns
$patients = DB::getAll('patients', 'name ASC');
$services = DB::getWhere('services', ['is_active' => 1], 'category ASC, name ASC');

// Get tax rate from settings
$defaultTaxRate = (float)(DB::queryValue("SELECT setting_value FROM settings WHERE setting_key = 'tax_rate'") ?: 18.00);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['resend_email'])) {
    $patientId = (int)($_POST['patient_id'] ?? 0);
    $invoiceDate = trim($_POST['invoice_date'] ?? '');
    $selectedServices = json_decode($_POST['selected_services'] ?? '[]', true);
    $discount = (float)($_POST['discount'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');
    $applyTax = isset($_POST['apply_tax']) ? 1 : 0;
    $taxRate = $applyTax ? (float)($_POST['tax_rate'] ?? $defaultTaxRate) : 0;
    $paymentStatus = trim($_POST['payment_status'] ?? 'Pending');
    $emailDelay = (int)($_POST['email_delay'] ?? 120); // minutes
    $autoEmail = isset($_POST['auto_email']) ? 1 : 0;

    // Validation
    if (!$patientId || !$invoiceDate || empty($selectedServices)) {
        $error = 'Patient, date, and at least one service are required.';
    } else {
        // Calculate totals
        $subtotal = 0;
        $validServices = [];

        foreach ($selectedServices as $serviceData) {
            $serviceId = (int)$serviceData['id'];
            $quantity = (int)($serviceData['quantity'] ?? 1);
            $customPrice = isset($serviceData['custom_price']) ? (float)$serviceData['custom_price'] : null;

            if ($serviceId && $quantity > 0) {
                $service = DB::find('services', $serviceId);
                if ($service) {
                    $unitPrice = $customPrice ?: $service['price'];
                    $totalPrice = $unitPrice * $quantity;
                    $subtotal += $totalPrice;

                    $validServices[] = [
                        'service_id' => $serviceId,
                        'service_name' => $service['name'],
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'total_price' => $totalPrice
                    ];
                }
            }
        }

        if (empty($validServices)) {
            $error = 'Please select valid services.';
        } else {
            // Apply discount
            $discountAmount = ($subtotal * $discount) / 100;
            $discountedSubtotal = $subtotal - $discountAmount;

            // Calculate tax
            $taxAmount = ($discountedSubtotal * $taxRate) / 100;
            $totalAmount = $discountedSubtotal + $taxAmount;

            // Generate invoice number
            $invoiceNumber = InvoiceDB::getNextInvoiceNumber();

            // Create invoice
            $invoiceData = [
                'invoice_number' => $invoiceNumber,
                'patient_id' => $patientId,
                'user_id' => $_SESSION['uid'],
                'invoice_date' => $invoiceDate,
                'subtotal' => $subtotal,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'discount' => $discountAmount,
                'total_amount' => $totalAmount,
                'payment_status' => $paymentStatus,
                'notes' => $notes ?: null
            ];

            $invoiceId = DB::insert('invoices', $invoiceData);

            if ($invoiceId) {
                // Insert invoice items
                foreach ($validServices as $item) {
                    $item['invoice_id'] = $invoiceId;
                    DB::insert('invoice_items', $item);
                }

                // Setup email automation if enabled
                if ($autoEmail) {
                    $sendTime = date('Y-m-d H:i:s', time() + ($emailDelay * 60));
                    DB::insert('email_queue', [
                        'invoice_id' => $invoiceId,
                        'patient_id' => $patientId,
                        'send_at' => $sendTime,
                        'delay_minutes' => $emailDelay,
                        'status' => 'pending',
                        'created_by' => $_SESSION['uid']
                    ]);
                }

                $success = 'Invoice created successfully!';
                $invoiceCreated = true;

                // Prevent form resubmission on refresh
                $_POST = [];
            } else {
                $error = 'Failed to create invoice. Please try again.';
            }
        }
    }
}

// Handle email actions
if (isset($_POST['email_action']) && isset($_POST['invoice_id'])) {
    $invoiceId = (int)$_POST['invoice_id'];
    $action = $_POST['email_action'];

    switch ($action) {
        case 'send_now':
            // Send email immediately
            $result = sendInvoiceEmail($invoiceId);
            if ($result['success']) {
                DB::updateWhere('email_queue', ['status' => 'sent', 'sent_at' => date('Y-m-d H:i:s')], ['invoice_id' => $invoiceId]);
                $success = 'Invoice email sent successfully!';
            } else {
                $error = 'Failed to send email: ' . $result['error'];
            }
            break;

        case 'cancel':
            DB::updateWhere('email_queue', ['status' => 'cancelled'], ['invoice_id' => $invoiceId]);
            $success = 'Email sending cancelled.';
            break;

        case 'update_delay':
            $newDelay = (int)$_POST['new_delay'];
            $newSendTime = date('Y-m-d H:i:s', time() + ($newDelay * 60));
            DB::updateWhere('email_queue', [
                'send_at' => $newSendTime,
                'delay_minutes' => $newDelay
            ], ['invoice_id' => $invoiceId]);
            $success = 'Email timing updated successfully.';
            break;
    }
}

// Get current invoice details if just created
$currentInvoice = null;
$emailSchedule = null;
if ($invoiceCreated && isset($invoiceId)) {
    $currentInvoice = InvoiceDB::getInvoiceDetails($invoiceId);
    $emailSchedule = DB::getFirst('email_queue', ['invoice_id' => $invoiceId, 'status' => 'pending']);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Create Invoice - Dr Vishva Invoice</title>
    <link rel="stylesheet" href="assets/css/mobile-base.css">
    <style>
        .service-selector {
            margin-bottom: 12px;
        }

        .service-item {
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 8px;
            position: relative;
        }

        .service-item.selected {
            border-color: #3b82f6;
            background: #eff6ff;
        }

        .service-controls {
            display: none;
            margin-top: 8px;
            gap: 8px;
        }

        .service-controls.show {
            display: flex;
        }

        .invoice-summary {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            padding: 16px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 4px;
        }

        .summary-total {
            font-weight: 700;
            font-size: 1.1rem;
            border-top: 1px solid #94a3b8;
            padding-top: 8px;
            margin-top: 8px;
        }

        .remove-service {
            position: absolute;
            top: 8px;
            right: 8px;
            background: #dc2626;
            color: white;
            border: none;
            border-radius: 4px;
            width: 24px;
            height: 24px;
            font-size: 12px;
            cursor: pointer;
        }

        .tax-toggle {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px;
            background: #f8fafc;
            border-radius: 8px;
            margin-bottom: 12px;
        }

        .countdown-timer {
            background: #fef3c7;
            padding: 12px;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 12px;
        }

        .email-controls {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-top: 12px;
        }

        .created-success {
            background: #d1fae5;
            border: 1px solid #a7f3d0;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            margin-bottom: 20px;
        }
    </style>
</head>

<body>
    <!-- Mobile Header -->
    <header class="mobile-header">
        <button class="back-btn" onclick="goBackSafe()">‹</button>
        <span class="header-title">Create Invoice</span>
        <div></div>
    </header>

    <!-- Main Content -->
    <main class="page-container">
        <div class="content-wrapper">

            <?php if ($error): ?>
                <div class="message message-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="message message-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <?php if ($invoiceCreated && $currentInvoice): ?>
                <!-- Invoice Created Successfully -->
                <div class="created-success">
                    <h3 style="color: #065f46; margin-bottom: 8px;">✅ Invoice Created Successfully!</h3>
                    <p style="color: #059669; margin-bottom: 16px;">
                        Invoice #<?= htmlspecialchars($currentInvoice['invoice_number']) ?> for
                        <?= htmlspecialchars($currentInvoice['patient']['name']) ?>
                    </p>
                    <div class="action-grid">
                        <a href="invoice-view.php?id=<?= $currentInvoice['id'] ?>" class="action-btn">
                            <span class="action-icon">👁️</span>
                            <span class="action-text">View Invoice</span>
                        </a>
                        <a href="invoice-create.php" class="action-btn">
                            <span class="action-icon">➕</span>
                            <span class="action-text">Create New</span>
                        </a>
                    </div>
                </div>

                <!-- Email Schedule Management -->
                <?php if ($emailSchedule): ?>
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">📧 Email Schedule</h3>
                        </div>
                        <div class="countdown-timer">
                            <div id="countdown-display">Calculating...</div>
                            <div class="text-small text-muted">
                                Scheduled for: <?= date('M j, Y \a\t g:i A', strtotime($emailSchedule['send_at'])) ?>
                            </div>
                        </div>

                        <form method="POST" style="margin-bottom: 12px;">
                            <input type="hidden" name="invoice_id" value="<?= $currentInvoice['id'] ?>">
                            <div class="form-group">
                                <label class="form-label">Adjust Email Delay (minutes)</label>
                                <input type="number" name="new_delay" class="form-input"
                                    value="<?= $emailSchedule['delay_minutes'] ?>" min="5" max="1440">
                            </div>
                            <button type="submit" name="email_action" value="update_delay" class="btn btn-secondary btn-small">
                                Update Timing
                            </button>
                        </form>

                        <div class="email-controls">
                            <form method="POST" style="margin: 0;">
                                <input type="hidden" name="invoice_id" value="<?= $currentInvoice['id'] ?>">
                                <button type="submit" name="email_action" value="send_now" class="btn btn-primary btn-small">
                                    Send Now
                                </button>
                            </form>
                            <form method="POST" style="margin: 0;">
                                <input type="hidden" name="invoice_id" value="<?= $currentInvoice['id'] ?>">
                                <button type="submit" name="email_action" value="cancel" class="btn btn-danger btn-small">
                                    Cancel Email
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Invoice Creation Form -->
                <form method="POST" id="invoiceForm">
                    <!-- Patient Selection -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">📋 Invoice Details</h3>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Select Patient *</label>
                            <select name="patient_id" id="patientSelect" class="form-select" required>
                                <option value="">Choose a patient...</option>
                                <?php foreach ($patients as $patient): ?>
                                    <option value="<?= $patient['id'] ?>"
                                        <?= $preselectedPatientId == $patient['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($patient['name']) ?> - <?= htmlspecialchars($patient['phone']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Invoice Date *</label>
                            <input type="date" name="invoice_date" class="form-input"
                                value="<?= $_POST['invoice_date'] ?? date('Y-m-d') ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Payment Status *</label>
                            <select name="payment_status" class="form-select" required>
                                <option value="Pending">Pending</option>
                                <option value="Paid">Paid</option>
                                <option value="Partially Paid">Partially Paid</option>
                                <option value="Overdue">Overdue</option>
                            </select>
                        </div>
                    </div>

                    <!-- Tax Configuration -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">🧾 Tax Configuration</h3>
                        </div>

                        <div class="tax-toggle">
                            <input type="checkbox" id="applyTax" name="apply_tax" onchange="toggleTaxSettings()">
                            <label for="applyTax" class="form-label" style="margin: 0;">Apply GST/Tax to this invoice</label>
                        </div>

                        <div id="taxSettings" style="display: none;">
                            <div class="form-group">
                                <label class="form-label">Tax Rate (%)</label>
                                <input type="number" name="tax_rate" id="taxRateInput" class="form-input"
                                    value="<?= $defaultTaxRate ?>" step="0.01" min="0" max="50" onchange="updateSummary()">
                            </div>
                        </div>
                    </div>

                    <!-- Services Selection -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">🏥 Add Services</h3>
                            <p class="card-subtitle">Tap services to add to invoice</p>
                        </div>

                        <div class="service-selector">
                            <?php
                            $currentCategory = '';
                            foreach ($services as $service):
                                if ($service['category'] !== $currentCategory):
                                    if ($currentCategory !== '') echo '</div>';
                                    $currentCategory = $service['category'];
                            ?>
                                    <div class="text-small font-bold text-muted mt-2 mb-1">
                                        <?= $currentCategory ?: 'Other Services' ?>
                                    </div>
                                <?php endif; ?>

                                <div class="service-item" data-service-id="<?= $service['id'] ?>"
                                    data-service-name="<?= htmlspecialchars($service['name']) ?>"
                                    data-service-price="<?= $service['price'] ?>">
                                    <div class="list-item-title"><?= htmlspecialchars($service['name']) ?></div>
                                    <div class="list-item-subtitle">₹<?= number_format($service['price'], 2) ?></div>

                                    <button type="button" class="remove-service" onclick="removeService(this)" style="display: none;">×</button>

                                    <div class="service-controls">
                                        <input type="number" placeholder="Qty" min="1" value="1" class="quantity-input form-input" style="width: 80px;">
                                        <input type="number" placeholder="Price" step="0.01" class="price-input form-input" style="flex: 1;" value="<?= $service['price'] ?>">
                                    </div>
                                </div>
                            <?php
                            endforeach;
                            if ($currentCategory !== '') echo '</div>';
                            ?>
                        </div>
                    </div>

                    <!-- Selected Services Summary -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">💰 Invoice Summary</h3>
                        </div>
                        <div id="invoice-summary">
                            <p class="text-muted text-center">No services selected</p>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Discount (%)</label>
                            <input type="number" name="discount" id="discountInput" class="form-input"
                                min="0" max="100" step="0.01" value="0" onchange="updateSummary()">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-textarea"
                                placeholder="Additional notes for this invoice..."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <!-- Email Automation -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">📧 Email Automation</h3>
                        </div>

                        <div class="tax-toggle">
                            <input type="checkbox" id="autoEmail" name="auto_email" checked>
                            <label for="autoEmail" class="form-label" style="margin: 0;">Automatically email invoice to patient</label>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Send After (minutes)</label>
                            <select name="email_delay" class="form-select">
                                <option value="5">5 minutes</option>
                                <option value="30">30 minutes</option>
                                <option value="60">1 hour</option>
                                <option value="120" selected>2 hours</option>
                                <option value="240">4 hours</option>
                                <option value="480">8 hours</option>
                                <option value="1440">24 hours</option>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" id="createInvoiceBtn" disabled>
                        Create Invoice
                    </button>

                    <!-- Hidden field for selected services -->
                    <input type="hidden" name="selected_services" id="selectedServicesInput">
                </form>
            <?php endif; ?>

        </div>
    </main>

    <script src="assets/js/mobile-base.js"></script>
    <script>
        let selectedServices = [];
        let taxEnabled = false;

        // Prevent form resubmission on refresh
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }

        // Safe back navigation
        function goBackSafe() {
            if (confirm('Are you sure you want to go back? Any unsaved changes will be lost.')) {
                window.location.href = 'dashboard.php';
            }
        }

        // Tax toggle
        function toggleTaxSettings() {
            const checkbox = document.getElementById('applyTax');
            const settings = document.getElementById('taxSettings');
            taxEnabled = checkbox.checked;

            if (taxEnabled) {
                settings.style.display = 'block';
            } else {
                settings.style.display = 'none';
            }

            updateSummary();
        }

        // Service selection logic (same as before)
        document.addEventListener('DOMContentLoaded', function() {
            const serviceItems = document.querySelectorAll('.service-item');

            serviceItems.forEach(item => {
                item.addEventListener('click', function(e) {
                    if (e.target.classList.contains('remove-service') ||
                        e.target.classList.contains('quantity-input') ||
                        e.target.classList.contains('price-input')) {
                        return;
                    }

                    if (!this.classList.contains('selected')) {
                        selectService(this);
                    }
                });
            });

            // Pre-select service if passed via URL
            <?php if ($preselectedServiceId): ?>
                const preselectedService = document.querySelector(`[data-service-id="<?= $preselectedServiceId ?>"]`);
                if (preselectedService) {
                    selectService(preselectedService);
                }
            <?php endif; ?>

            // Setup countdown timer if email is scheduled
            <?php if ($emailSchedule): ?>
                updateCountdown();
                setInterval(updateCountdown, 1000);
            <?php endif; ?>
        });

        function selectService(serviceItem) {
            const serviceId = parseInt(serviceItem.dataset.serviceId);
            const serviceName = serviceItem.dataset.serviceName;
            const servicePrice = parseFloat(serviceItem.dataset.servicePrice);

            serviceItem.classList.add('selected');
            serviceItem.querySelector('.service-controls').classList.add('show');
            serviceItem.querySelector('.remove-service').style.display = 'block';

            selectedServices.push({
                id: serviceId,
                name: serviceName,
                quantity: 1,
                unit_price: servicePrice,
                custom_price: servicePrice
            });

            const quantityInput = serviceItem.querySelector('.quantity-input');
            const priceInput = serviceItem.querySelector('.price-input');

            quantityInput.addEventListener('change', updateServiceQuantity);
            priceInput.addEventListener('change', updateServicePrice);

            updateSummary();
        }

        function removeService(button) {
            const serviceItem = button.closest('.service-item');
            const serviceId = parseInt(serviceItem.dataset.serviceId);

            selectedServices = selectedServices.filter(s => s.id !== serviceId);

            serviceItem.classList.remove('selected');
            serviceItem.querySelector('.service-controls').classList.remove('show');
            serviceItem.querySelector('.remove-service').style.display = 'none';

            updateSummary();
        }

        function updateServiceQuantity(e) {
            const serviceItem = e.target.closest('.service-item');
            const serviceId = parseInt(serviceItem.dataset.serviceId);
            const quantity = parseInt(e.target.value) || 1;

            const service = selectedServices.find(s => s.id === serviceId);
            if (service) {
                service.quantity = quantity;
                updateSummary();
            }
        }

        function updateServicePrice(e) {
            const serviceItem = e.target.closest('.service-item');
            const serviceId = parseInt(serviceItem.dataset.serviceId);
            const price = parseFloat(e.target.value) || 0;

            const service = selectedServices.find(s => s.id === serviceId);
            if (service) {
                service.custom_price = price;
                updateSummary();
            }
        }

        function updateSummary() {
            const summaryDiv = document.getElementById('invoice-summary');
            const createBtn = document.getElementById('createInvoiceBtn');
            const selectedServicesInput = document.getElementById('selectedServicesInput');

            if (selectedServices.length === 0) {
                summaryDiv.innerHTML = '<p class="text-muted text-center">No services selected</p>';
                createBtn.disabled = true;
                selectedServicesInput.value = '';
                return;
            }

            let subtotal = 0;
            let summaryHTML = '<div style="font-size: 0.9rem;">';

            selectedServices.forEach(service => {
                const total = service.quantity * service.custom_price;
                subtotal += total;
                summaryHTML += `
                    <div class="summary-row">
                        <span>${service.name} (${service.quantity})</span>
                        <span>₹${total.toFixed(2)}</span>
                    </div>`;
            });

            const discount = parseFloat(document.getElementById('discountInput').value) || 0;
            const discountAmount = (subtotal * discount) / 100;
            const discountedSubtotal = subtotal - discountAmount;

            let taxAmount = 0;
            if (taxEnabled) {
                const taxRate = parseFloat(document.getElementById('taxRateInput').value) || 0;
                taxAmount = (discountedSubtotal * taxRate) / 100;
            }

            const total = discountedSubtotal + taxAmount;

            if (discount > 0) {
                summaryHTML += `<div class="summary-row text-muted"><span>Subtotal</span><span>₹${subtotal.toFixed(2)}</span></div>`;
                summaryHTML += `<div class="summary-row text-muted"><span>Discount (${discount}%)</span><span>-₹${discountAmount.toFixed(2)}</span></div>`;
                summaryHTML += `<div class="summary-row"><span>After Discount</span><span>₹${discountedSubtotal.toFixed(2)}</span></div>`;
            } else {
                summaryHTML += `<div class="summary-row"><span>Subtotal</span><span>₹${subtotal.toFixed(2)}</span></div>`;
            }

            if (taxEnabled) {
                const taxRate = parseFloat(document.getElementById('taxRateInput').value) || 0;
                summaryHTML += `<div class="summary-row"><span>Tax (${taxRate}%)</span><span>₹${taxAmount.toFixed(2)}</span></div>`;
            }

            summaryHTML += `<div class="summary-row summary-total"><span>Total Amount</span><span>₹${total.toFixed(2)}</span></div>`;
            summaryHTML += '</div>';

            summaryDiv.innerHTML = summaryHTML;
            createBtn.disabled = false;
            selectedServicesInput.value = JSON.stringify(selectedServices);
        }

        // Countdown timer
        function updateCountdown() {
            const targetTime = new Date('<?= $emailSchedule['send_at'] ?? '' ?>').getTime();
            const now = new Date().getTime();
            const difference = targetTime - now;

            const countdownDisplay = document.getElementById('countdown-display');
            if (!countdownDisplay) return;

            if (difference > 0) {
                const hours = Math.floor(difference / (1000 * 60 * 60));
                const minutes = Math.floor((difference % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((difference % (1000 * 60)) / 1000);

                countdownDisplay.innerHTML = `
                    <div style="font-size: 1.2rem; font-weight: 600; color: #92400e;">
                        Email sends in: ${hours}h ${minutes}m ${seconds}s
                    </div>
                `;
            } else {
                countdownDisplay.innerHTML = `
                    <div style="font-size: 1.1rem; font-weight: 600; color: #059669;">
                        ✅ Email sent or sending now
                    </div>
                `;
            }
        }

        // Form submission
        document.getElementById('invoiceForm')?.addEventListener('submit', function(e) {
            if (selectedServices.length === 0) {
                e.preventDefault();
                showMessage('error', 'Please select at least one service.');
                return;
            }

            if (!validateForm('invoiceForm')) {
                e.preventDefault();
                showMessage('error', 'Please fill in all required fields.');
            }
        });
    </script>
</body>

</html>

<?php
// Email sending function
function sendInvoiceEmail($invoiceId)
{
    $invoice = InvoiceDB::getInvoiceDetails($invoiceId);
    if (!$invoice || !$invoice['patient']['email']) {
        return ['success' => false, 'error' => 'Patient email not found'];
    }

    // Get clinic settings
    $clinicName = DB::queryValue("SELECT setting_value FROM settings WHERE setting_key = 'clinic_name'") ?: 'Dr. Vishva Medical Center';
    $clinicEmail = DB::queryValue("SELECT setting_value FROM settings WHERE setting_key = 'clinic_email'") ?: 'drvishvavithalani@gmail.com';

    $to = $invoice['patient']['email'];
    $subject = "Invoice #{$invoice['invoice_number']} from {$clinicName}";

    $message = "
    <html>
    <body style='font-family: Arial, sans-serif;'>
        <h2>Invoice from {$clinicName}</h2>
        <p>Dear {$invoice['patient']['name']},</p>
        <p>Thank you for visiting our clinic. Please find your invoice details below:</p>
        
        <table style='border-collapse: collapse; width: 100%; margin: 20px 0;'>
            <tr style='background: #f8f9fa;'>
                <td style='border: 1px solid #ddd; padding: 12px;'><strong>Invoice Number:</strong></td>
                <td style='border: 1px solid #ddd; padding: 12px;'>{$invoice['invoice_number']}</td>
            </tr>
            <tr>
                <td style='border: 1px solid #ddd; padding: 12px;'><strong>Date:</strong></td>
                <td style='border: 1px solid #ddd; padding: 12px;'>" . date('F j, Y', strtotime($invoice['invoice_date'])) . "</td>
            </tr>
            <tr style='background: #f8f9fa;'>
                <td style='border: 1px solid #ddd; padding: 12px;'><strong>Total Amount:</strong></td>
                <td style='border: 1px solid #ddd; padding: 12px;'><strong>₹" . number_format($invoice['total_amount'], 2) . "</strong></td>
            </tr>
            <tr>
                <td style='border: 1px solid #ddd; padding: 12px;'><strong>Status:</strong></td>
                <td style='border: 1px solid #ddd; padding: 12px;'>{$invoice['payment_status']}</td>
            </tr>
        </table>
        
        <p>You can view and download your complete invoice by visiting our clinic or contacting us.</p>
        
        <p>Best regards,<br>{$clinicName}</p>
    </body>
    </html>
    ";

    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: {$clinicName} <{$clinicEmail}>" . "\r\n";

    if (mail($to, $subject, $message, $headers)) {
        return ['success' => true];
    } else {
        return ['success' => false, 'error' => 'Failed to send email'];
    }
}
?>