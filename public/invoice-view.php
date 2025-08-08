<?php
require_once '../core/auth.php';
require_once '../core/database.php';
requireAuth();

$invoiceId = (int)($_GET['id'] ?? 0);
if (!$invoiceId) {
    header('Location: invoices.php');
    exit;
}

$invoice = InvoiceDB::getInvoiceDetails($invoiceId);
if (!$invoice) {
    header('Location: invoices.php');
    exit;
}

// Get clinic settings
$clinicName = DB::queryValue("SELECT setting_value FROM settings WHERE setting_key = 'clinic_name'") ?: 'Dr. Vishva Medical Center';
$clinicAddress = DB::queryValue("SELECT setting_value FROM settings WHERE setting_key = 'clinic_address'") ?: 'Medical Complex, City';
$clinicPhone = DB::queryValue("SELECT setting_value FROM settings WHERE setting_key = 'clinic_phone'") ?: '8160874721';
$clinicEmail = DB::queryValue("SELECT setting_value FROM settings WHERE setting_key = 'clinic_email'") ?: 'drvishvavithalani@gmail.com';

function getStatusColor($status)
{
    switch ($status) {
        case 'Paid':
            return 'success';
        case 'Pending':
            return 'warning';
        case 'Overdue':
            return 'danger';
        case 'Partially Paid':
            return 'info';
        default:
            return 'info';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Invoice <?= htmlspecialchars($invoice['invoice_number']) ?> - Dr Vishva Invoice</title>
    <link rel="stylesheet" href="assets/css/mobile-base.css">
    <style>
        .invoice-header {
            text-align: center;
            border-bottom: 2px solid #253858;
            padding-bottom: 16px;
            margin-bottom: 20px;
        }

        .invoice-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 20px;
        }

        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .invoice-table th,
        .invoice-table td {
            border: 1px solid #d1d5db;
            padding: 8px;
            text-align: left;
        }

        .invoice-table th {
            background: #f8fafc;
            font-weight: 600;
        }

        .invoice-summary {
            margin-left: auto;
            width: 250px;
            border: 1px solid #d1d5db;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 12px;
            border-bottom: 1px solid #e5e7eb;
        }

        .summary-total {
            background: #f0f9ff;
            font-weight: 700;
            font-size: 1.1rem;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-success {
            background: #d1fae5;
            color: #065f46;
        }

        .badge-warning {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-danger {
            background: #fee2e2;
            color: #991b1b;
        }

        .badge-info {
            background: #dbeafe;
            color: #1e40af;
        }

        .print-hide {
            display: block;
        }

        @media print {
            .print-hide {
                display: none !important;
            }

            .page-container {
                padding: 0;
            }

            .card {
                border: none;
                box-shadow: none;
            }

            body {
                background: white;
            }
        }
    </style>
</head>

<body>
    <!-- Mobile Header (Hidden in Print) -->
    <header class="mobile-header print-hide">
        <button class="back-btn" onclick="goBack()">‹</button>
        <span class="header-title">Invoice Details</span>
        <button class="menu-btn" onclick="window.print()">🖨️</button>
    </header>

    <!-- Main Content -->
    <main class="page-container">
        <div class="content-wrapper">

            <!-- Professional Invoice -->
            <div class="card" style="max-width: none;">

                <!-- Invoice Header -->
                <div class="invoice-header">
                    <h1 style="color: #253858; margin-bottom: 8px; font-size: 1.8rem;">
                        <?= htmlspecialchars($clinicName) ?>
                    </h1>
                    <p style="color: #6b7280; margin-bottom: 4px;">
                        <?= htmlspecialchars($clinicAddress) ?>
                    </p>
                    <p style="color: #6b7280; font-size: 0.9rem;">
                        📞 <?= htmlspecialchars($clinicPhone) ?> • 📧 <?= htmlspecialchars($clinicEmail) ?>
                    </p>
                </div>

                <!-- Invoice & Patient Details -->
                <div class="invoice-details">
                    <div>
                        <h3 style="margin-bottom: 8px; color: #253858;">Invoice Details</h3>
                        <p><strong>Invoice No:</strong> <?= htmlspecialchars($invoice['invoice_number']) ?></p>
                        <p><strong>Date:</strong> <?= date('F j, Y', strtotime($invoice['invoice_date'])) ?></p>
                        <p><strong>Status:</strong>
                            <span class="status-badge badge-<?= getStatusColor($invoice['payment_status']) ?>">
                                <?= htmlspecialchars($invoice['payment_status']) ?>
                            </span>
                        </p>
                        <p><strong>Doctor:</strong> <?= htmlspecialchars($_SESSION['uname']) ?></p>
                    </div>
                    <div>
                        <h3 style="margin-bottom: 8px; color: #253858;">Patient Details</h3>
                        <p><strong><?= htmlspecialchars($invoice['patient']['name']) ?></strong></p>
                        <p>📞 <?= htmlspecialchars($invoice['patient']['phone']) ?></p>
                        <?php if ($invoice['patient']['email']): ?>
                            <p>📧 <?= htmlspecialchars($invoice['patient']['email']) ?></p>
                        <?php endif; ?>
                        <?php if ($invoice['patient']['address']): ?>
                            <p style="font-size: 0.9rem; color: #6b7280;">
                                🏠 <?= htmlspecialchars($invoice['patient']['address']) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Services Table -->
                <table class="invoice-table">
                    <thead>
                        <tr>
                            <th>Service</th>
                            <th style="text-align: center;">Qty</th>
                            <th style="text-align: right;">Rate</th>
                            <th style="text-align: right;">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($invoice['items'] as $item): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($item['service_name']) ?></strong>
                                    <?php if ($item['description']): ?>
                                        <br><small style="color: #6b7280;"><?= htmlspecialchars($item['description']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;"><?= $item['quantity'] ?></td>
                                <td style="text-align: right;">₹<?= number_format($item['unit_price'], 2) ?></td>
                                <td style="text-align: right;">₹<?= number_format($item['total_price'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <!-- Invoice Summary -->
                <div class="invoice-summary">
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span>₹<?= number_format($invoice['subtotal'], 2) ?></span>
                    </div>
                    <?php if ($invoice['discount'] > 0): ?>
                        <div class="summary-row">
                            <span>Discount:</span>
                            <span>-₹<?= number_format($invoice['discount'], 2) ?></span>
                        </div>
                        <div class="summary-row">
                            <span>After Discount:</span>
                            <span>₹<?= number_format($invoice['subtotal'] - $invoice['discount'], 2) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($invoice['tax_amount'] > 0): ?>
                        <div class="summary-row">
                            <span>Tax (<?= $invoice['tax_rate'] ?>%):</span>
                            <span>₹<?= number_format($invoice['tax_amount'], 2) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="summary-row summary-total">
                        <span>Total Amount:</span>
                        <span>₹<?= number_format($invoice['total_amount'], 2) ?></span>
                    </div>
                </div>

                <!-- Notes -->
                <?php if ($invoice['notes']): ?>
                    <div style="margin-top: 20px; padding: 16px; background: #f8fafc; border-radius: 8px;">
                        <h4 style="margin-bottom: 8px; color: #253858;">Notes:</h4>
                        <p style="color: #6b7280;"><?= nl2br(htmlspecialchars($invoice['notes'])) ?></p>
                    </div>
                <?php endif; ?>

                <!-- Payment Information -->
                <?php if (!empty($invoice['payments'])): ?>
                    <div style="margin-top: 20px;">
                        <h4 style="margin-bottom: 12px; color: #253858;">Payment History</h4>
                        <table class="invoice-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Method</th>
                                    <th style="text-align: right;">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($invoice['payments'] as $payment): ?>
                                    <tr>
                                        <td><?= date('M j, Y', strtotime($payment['payment_date'])) ?></td>
                                        <td><?= htmlspecialchars($payment['payment_method']) ?></td>
                                        <td style="text-align: right;">₹<?= number_format($payment['amount'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <!-- Footer -->
                <div style="margin-top: 30px; padding-top: 16px; border-top: 1px solid #e5e7eb; text-align: center; color: #6b7280; font-size: 0.85rem;">
                    <p>Thank you for choosing <?= htmlspecialchars($clinicName) ?>!</p>
                    <p>Generated on <?= date('F j, Y \a\t g:i A') ?></p>
                </div>

            </div>

            <!-- Action Buttons (Hidden in Print) -->
            <div class="card print-hide">
                <div class="action-grid">
                    <button class="action-btn" onclick="window.print()">
                        <span class="action-icon">🖨️</span>
                        <span class="action-text">Print Invoice</span>
                    </button>
                    <a href="export-pdf.php?type=invoice&invoice_id=<?= $invoice['id'] ?>" class="action-btn" target="_blank">
                        <span class="action-icon">📄</span>
                        <span class="action-text">Download PDF</span>
                    </a>
                </div>
                <div class="action-grid mt-1">
                    <a href="payment-add.php?invoice_id=<?= $invoice['id'] ?>" class="action-btn">
                        <span class="action-icon">💰</span>
                        <span class="action-text">Record Payment</span>
                    </a>
                    <button class="action-btn" onclick="emailInvoice(<?= $invoice['id'] ?>)">
                        <span class="action-icon">📧</span>
                        <span class="action-text">Email Invoice</span>
                    </button>
                </div>
                <?php if ($invoice['payment_status'] === 'Pending'): ?>
                    <div class="form-row mt-2">
                        <button class="btn btn-secondary btn-small" onclick="updateStatus('Paid')">
                            Mark as Paid
                        </button>
                        <button class="btn btn-danger btn-small" onclick="updateStatus('Overdue')">
                            Mark Overdue
                        </button>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </main>

    <!-- Mobile Menu -->
    <nav class="mobile-menu print-hide" id="mobileMenu">
        <a href="dashboard.php" class="menu-item"><span>🏠</span> Dashboard</a>
        <a href="patients.php" class="menu-item"><span>👥</span> Patients</a>
        <a href="services.php" class="menu-item"><span>🏥</span> Services</a>
        <a href="invoices.php" class="menu-item"><span>📄</span> Invoices</a>
        <a href="reports.php" class="menu-item"><span>📊</span> Reports</a>
        <a href="settings.php" class="menu-item"><span>⚙️</span> Settings</a>
        <button class="menu-item" style="color: #dc2626;" onclick="secureLogout()">
            <span>🚪</span> Logout
        </button>
    </nav>

    <div class="menu-overlay print-hide" id="menuOverlay" onclick="toggleMenu()"></div>

    <script src="assets/js/mobile-base.js"></script>
    <script>
        function updateStatus(status) {
            if (confirm(`Are you sure you want to mark this invoice as ${status}?`)) {
                fetch('invoice-status-update.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            invoice_id: <?= $invoice['id'] ?>,
                            status: status
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showMessage('success', 'Invoice status updated successfully');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            showMessage('error', data.error || 'Failed to update status');
                        }
                    })
                    .catch(() => showMessage('error', 'Network error'));
            }
        }

        function emailInvoice(invoiceId) {
            if (confirm('Send invoice email to patient?')) {
                fetch('invoice-email-send.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            invoice_id: invoiceId
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showMessage('success', 'Email sent successfully');
                        } else {
                            showMessage('error', data.error || 'Failed to send email');
                        }
                    })
                    .catch(() => showMessage('error', 'Network error'));
            }
        }

        function secureLogout() {
            if (confirm('Are you sure you want to logout?')) {
                fetch('logout.php', {
                        method: 'POST',
                        cache: 'no-store'
                    })
                    .then(() => {
                        history.replaceState(null, null, '../web/login.php');
                        window.location.replace('../web/login.php');
                    });
            }
        }

        function goBack() {
            if (window.history.length > 1) {
                window.history.back();
            } else {
                window.location.href = 'invoices.php';
            }
        }
    </script>
</body>

</html>