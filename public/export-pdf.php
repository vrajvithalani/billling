<?php
require_once '../core/auth.php';
require_once '../core/database.php';
requireAuth();

$type = $_GET['type'] ?? 'invoice';
$invoiceId = (int)($_GET['invoice_id'] ?? 0);
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-t');

// Get clinic settings
$clinicName = DB::queryValue("SELECT setting_value FROM settings WHERE setting_key = 'clinic_name'") ?: 'Dr. Vishva Medical Center';
$clinicAddress = DB::queryValue("SELECT setting_value FROM settings WHERE setting_key = 'clinic_address'") ?: 'Medical Complex, City';
$clinicPhone = DB::queryValue("SELECT setting_value FROM settings WHERE setting_key = 'clinic_phone'") ?: '8160874721';
$clinicEmail = DB::queryValue("SELECT setting_value FROM settings WHERE setting_key = 'clinic_email'") ?: 'drvishvavithalani@gmail.com';

// Set content type to HTML for browser PDF conversion
header('Content-Type: text/html; charset=UTF-8');

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= ucfirst($type) ?> - <?= htmlspecialchars($clinicName) ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            color: #333;
            background: white;
            padding: 20px;
            font-size: 14px;
            line-height: 1.4;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
        }

        .header {
            text-align: center;
            border-bottom: 3px solid #253858;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .clinic-name {
            font-size: 28px;
            font-weight: bold;
            color: #253858;
            margin-bottom: 8px;
        }

        .clinic-details {
            color: #666;
            font-size: 14px;
        }

        .invoice-details {
            display: table;
            width: 100%;
            margin-bottom: 30px;
        }

        .details-left,
        .details-right {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            padding: 0 15px;
        }

        .details-left {
            border-right: 1px solid #eee;
        }

        .section-title {
            font-size: 16px;
            font-weight: bold;
            color: #253858;
            margin-bottom: 10px;
            border-bottom: 1px solid #eee;
            padding-bottom: 5px;
        }

        .detail-row {
            margin-bottom: 8px;
        }

        .detail-label {
            font-weight: bold;
            display: inline-block;
            width: 100px;
        }

        .services-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            border: 1px solid #ddd;
        }

        .services-table th,
        .services-table td {
            border: 1px solid #ddd;
            padding: 12px 8px;
            text-align: left;
        }

        .services-table th {
            background-color: #f8f9fa;
            font-weight: bold;
            color: #253858;
        }

        .amount {
            text-align: right;
        }

        .summary-table {
            width: 300px;
            margin-left: auto;
            margin-top: 20px;
            border-collapse: collapse;
        }

        .summary-table td {
            padding: 8px 12px;
            border: 1px solid #ddd;
        }

        .total-row {
            background-color: #f0f9ff;
            font-weight: bold;
            font-size: 16px;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }

        .status-paid {
            background: #d1fae5;
            color: #065f46;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-overdue {
            background: #fee2e2;
            color: #991b1b;
        }

        .notes-section {
            margin-top: 30px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
            border: 1px solid #e9ecef;
        }

        .footer {
            margin-top: 50px;
            text-align: center;
            font-size: 12px;
            color: #666;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }

        .no-print {
            margin: 20px 0;
            text-align: center;
        }

        .print-btn {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 6px;
            font-size: 14px;
            cursor: pointer;
            margin: 0 10px;
        }

        .print-btn:hover {
            background: #2563eb;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                padding: 0;
            }

            .container {
                max-width: none;
            }
        }

        @page {
            margin: 1cm;
        }
    </style>
</head>

<body>
    <div class="container">

        <div class="no-print">
            <button class="print-btn" onclick="window.print()">🖨️ Print to PDF</button>
            <button class="print-btn" onclick="window.close()">✕ Close</button>
        </div>

        <?php if ($type === 'invoice' && $invoiceId): ?>
            <?php
            $invoice = InvoiceDB::getInvoiceDetails($invoiceId);
            if (!$invoice):
            ?>
                <div class="header">
                    <div class="clinic-name">Invoice Not Found</div>
                </div>
            <?php else: ?>

                <!-- Invoice Header -->
                <div class="header">
                    <div class="clinic-name"><?= htmlspecialchars($clinicName) ?></div>
                    <div class="clinic-details">
                        <?= htmlspecialchars($clinicAddress) ?><br>
                        📞 <?= htmlspecialchars($clinicPhone) ?> • 📧 <?= htmlspecialchars($clinicEmail) ?>
                    </div>
                </div>

                <!-- Invoice & Patient Details -->
                <div class="invoice-details">
                    <div class="details-left">
                        <div class="section-title">Invoice Details</div>
                        <div class="detail-row">
                            <span class="detail-label">Invoice No:</span>
                            <?= htmlspecialchars($invoice['invoice_number']) ?>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Date:</span>
                            <?= date('F j, Y', strtotime($invoice['invoice_date'])) ?>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Status:</span>
                            <span class="status-badge status-<?= strtolower($invoice['payment_status']) ?>">
                                <?= htmlspecialchars($invoice['payment_status']) ?>
                            </span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Doctor:</span>
                            <?= htmlspecialchars($_SESSION['uname']) ?>
                        </div>
                    </div>

                    <div class="details-right">
                        <div class="section-title">Patient Details</div>
                        <div class="detail-row">
                            <strong><?= htmlspecialchars($invoice['patient']['name']) ?></strong>
                        </div>
                        <div class="detail-row">
                            📞 <?= htmlspecialchars($invoice['patient']['phone']) ?>
                        </div>
                        <?php if ($invoice['patient']['email']): ?>
                            <div class="detail-row">
                                📧 <?= htmlspecialchars($invoice['patient']['email']) ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($invoice['patient']['address']): ?>
                            <div class="detail-row">
                                🏠 <?= htmlspecialchars($invoice['patient']['address']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Services Table -->
                <table class="services-table">
                    <thead>
                        <tr>
                            <th width="50%">Service</th>
                            <th width="15%" style="text-align: center;">Qty</th>
                            <th width="17%" class="amount">Rate (₹)</th>
                            <th width="18%" class="amount">Amount (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($invoice['items'] as $item): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($item['service_name']) ?></strong>
                                    <?php if ($item['description']): ?>
                                        <br><small style="color: #666;"><?= htmlspecialchars($item['description']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;"><?= $item['quantity'] ?></td>
                                <td class="amount"><?= number_format($item['unit_price'], 2) ?></td>
                                <td class="amount"><?= number_format($item['total_price'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <!-- Summary -->
                <table class="summary-table">
                    <tr>
                        <td>Subtotal:</td>
                        <td class="amount">₹<?= number_format($invoice['subtotal'], 2) ?></td>
                    </tr>
                    <?php if ($invoice['discount'] > 0): ?>
                        <tr>
                            <td>Discount:</td>
                            <td class="amount">-₹<?= number_format($invoice['discount'], 2) ?></td>
                        </tr>
                        <tr>
                            <td>After Discount:</td>
                            <td class="amount">₹<?= number_format($invoice['subtotal'] - $invoice['discount'], 2) ?></td>
                        </tr>
                    <?php endif; ?>
                    <?php if ($invoice['tax_amount'] > 0): ?>
                        <tr>
                            <td>Tax (<?= $invoice['tax_rate'] ?>%):</td>
                            <td class="amount">₹<?= number_format($invoice['tax_amount'], 2) ?></td>
                        </tr>
                    <?php endif; ?>
                    <tr class="total-row">
                        <td><strong>Total Amount:</strong></td>
                        <td class="amount"><strong>₹<?= number_format($invoice['total_amount'], 2) ?></strong></td>
                    </tr>
                </table>

                <!-- Notes -->
                <?php if ($invoice['notes']): ?>
                    <div class="notes-section">
                        <div class="section-title">Notes:</div>
                        <p><?= nl2br(htmlspecialchars($invoice['notes'])) ?></p>
                    </div>
                <?php endif; ?>

                <!-- Footer -->
                <div class="footer">
                    <p>Thank you for choosing <?= htmlspecialchars($clinicName) ?>!</p>
                    <p>Generated on <?= date('F j, Y \a\t g:i A') ?></p>
                </div>

            <?php endif; ?>

        <?php elseif ($type === 'financial'): ?>

            <!-- Financial Report -->
            <?php
            $stats = DB::queryFirst("
                SELECT 
                    COUNT(*) as total_invoices,
                    COUNT(CASE WHEN payment_status = 'Paid' THEN 1 END) as paid_invoices,
                    COUNT(CASE WHEN payment_status = 'Pending' THEN 1 END) as pending_invoices,
                    COUNT(CASE WHEN payment_status = 'Overdue' THEN 1 END) as overdue_invoices,
                    SUM(total_amount) as gross_revenue,
                    SUM(CASE WHEN payment_status = 'Paid' THEN total_amount ELSE 0 END) as net_revenue,
                    SUM(tax_amount) as total_tax,
                    SUM(discount) as total_discounts,
                    AVG(total_amount) as avg_invoice_value
                FROM invoices 
                WHERE invoice_date BETWEEN ? AND ?
            ", [$startDate, $endDate]);
            ?>

            <div class="header">
                <div class="clinic-name"><?= htmlspecialchars($clinicName) ?></div>
                <div style="font-size: 20px; margin: 10px 0; color: #253858;"><strong>Financial Report</strong></div>
                <div class="clinic-details">
                    Period: <?= date('M j, Y', strtotime($startDate)) ?> - <?= date('M j, Y', strtotime($endDate)) ?>
                </div>
            </div>

            <table class="services-table">
                <thead>
                    <tr>
                        <th>Financial Metric</th>
                        <th class="amount">Value</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Total Invoices Generated</td>
                        <td class="amount"><?= $stats['total_invoices'] ?></td>
                    </tr>
                    <tr>
                        <td>Gross Revenue</td>
                        <td class="amount">₹<?= number_format($stats['gross_revenue'], 2) ?></td>
                    </tr>
                    <tr>
                        <td>Total Discounts</td>
                        <td class="amount">₹<?= number_format($stats['total_discounts'], 2) ?></td>
                    </tr>
                    <tr style="background: #f0f9ff;">
                        <td><strong>Net Revenue (Collected)</strong></td>
                        <td class="amount"><strong>₹<?= number_format($stats['net_revenue'], 2) ?></strong></td>
                    </tr>
                    <tr>
                        <td>Tax Collected</td>
                        <td class="amount">₹<?= number_format($stats['total_tax'], 2) ?></td>
                    </tr>
                    <tr>
                        <td>Average Invoice Value</td>
                        <td class="amount">₹<?= number_format($stats['avg_invoice_value'], 2) ?></td>
                    </tr>
                </tbody>
            </table>

            <div class="footer">
                <p>Financial Report - <?= htmlspecialchars($clinicName) ?></p>
                <p>Generated on <?= date('F j, Y \a\t g:i A') ?></p>
            </div>

        <?php else: ?>

            <!-- Summary Report -->
            <?php
            $summary = DB::queryFirst("
                SELECT 
                    COUNT(DISTINCT p.id) as total_patients,
                    COUNT(i.id) as total_invoices,
                    SUM(CASE WHEN i.payment_status = 'Paid' THEN i.total_amount ELSE 0 END) as revenue,
                    SUM(CASE WHEN i.payment_status = 'Pending' THEN i.total_amount ELSE 0 END) as pending_revenue
                FROM patients p
                LEFT JOIN invoices i ON p.id = i.patient_id AND i.invoice_date BETWEEN ? AND ?
            ", [$startDate, $endDate]);
            ?>

            <div class="header">
                <div class="clinic-name"><?= htmlspecialchars($clinicName) ?></div>
                <div style="font-size: 20px; margin: 10px 0; color: #253858;"><strong>Business Summary Report</strong></div>
                <div class="clinic-details">
                    Period: <?= date('M j, Y', strtotime($startDate)) ?> - <?= date('M j, Y', strtotime($endDate)) ?>
                </div>
            </div>

            <table class="services-table">
                <thead>
                    <tr>
                        <th>Business Metric</th>
                        <th class="amount">Value</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Total Patients</td>
                        <td class="amount"><?= $summary['total_patients'] ?></td>
                    </tr>
                    <tr>
                        <td>Total Invoices</td>
                        <td class="amount"><?= $summary['total_invoices'] ?></td>
                    </tr>
                    <tr>
                        <td>Revenue Collected</td>
                        <td class="amount">₹<?= number_format($summary['revenue'], 2) ?></td>
                    </tr>
                    <tr>
                        <td>Pending Revenue</td>
                        <td class="amount">₹<?= number_format($summary['pending_revenue'], 2) ?></td>
                    </tr>
                </tbody>
            </table>

            <div class="footer">
                <p>Business Summary - <?= htmlspecialchars($clinicName) ?></p>
                <p>Generated on <?= date('F j, Y \a\t g:i A') ?></p>
            </div>

        <?php endif; ?>

    </div>

    <script>
        // Auto-print dialog when page loads (optional)
        // window.addEventListener('load', function() {
        //     setTimeout(() => window.print(), 1000);
        // });
    </script>
</body>

</html>