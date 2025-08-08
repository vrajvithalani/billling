<?php
require_once '../core/auth.php';
require_once '../core/database.php';
requireAuth();

$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-t');

// Detailed financial data
$invoiceStats = DB::queryFirst("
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

// Payment method breakdown
$paymentMethods = DB::query("
    SELECT payment_method, COUNT(*) as count, SUM(amount) as total_amount
    FROM payments p
    LEFT JOIN invoices i ON p.invoice_id = i.id
    WHERE i.invoice_date BETWEEN ? AND ?
    GROUP BY payment_method
    ORDER BY total_amount DESC
", [$startDate, $endDate]);

// Monthly revenue trend (last 6 months) - FIXED SYNTAX
$monthlyTrend = DB::query("
    SELECT 
        DATE_FORMAT(invoice_date, '%Y-%m') as month,
        DATE_FORMAT(invoice_date, '%M %Y') as month_name,
        SUM(CASE WHEN payment_status = 'Paid' THEN total_amount ELSE 0 END) as revenue,
        COUNT(*) as invoice_count
    FROM invoices 
    WHERE invoice_date >= DATE_SUB(?, INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(invoice_date, '%Y-%m')
    ORDER BY month ASC
", [$endDate]);

// Top earning days
$topDays = DB::query("
    SELECT 
        invoice_date,
        SUM(total_amount) as day_revenue,
        COUNT(*) as invoice_count
    FROM invoices 
    WHERE invoice_date BETWEEN ? AND ? AND payment_status = 'Paid'
    GROUP BY invoice_date
    ORDER BY day_revenue DESC
    LIMIT 5
", [$startDate, $endDate]);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Financial Report - Dr Vishva Invoice</title>
    <link rel="stylesheet" href="assets/css/mobile-base.css">
    <style>
        .financial-table {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0;
        }

        .financial-table th,
        .financial-table td {
            padding: 8px 12px;
            border: 1px solid #e5e7eb;
            text-align: left;
        }

        .financial-table th {
            background: #f8fafc;
            font-weight: 600;
        }

        .financial-table .amount {
            text-align: right;
            font-weight: 600;
        }

        .summary-box {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            padding: 16px;
            margin: 12px 0;
        }
    </style>
</head>

<body>
    <header class="mobile-header">
        <button class="back-btn" onclick="goBack()">‹</button>
        <span class="header-title">Financial Report</span>
        <button onclick="window.print()" style="background: none; border: none; font-size: 1.2rem;">🖨️</button>
    </header>

    <main class="page-container">
        <div class="content-wrapper">

            <!-- Report Header -->
            <div class="card">
                <div class="card-header text-center">
                    <h2>Financial Report</h2>
                    <p class="card-subtitle">
                        Period: <?= date('M j, Y', strtotime($startDate)) ?> - <?= date('M j, Y', strtotime($endDate)) ?>
                    </p>
                </div>
            </div>

            <!-- Revenue Summary -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">💰 Revenue Summary</h3>
                </div>

                <table class="financial-table">
                    <tr>
                        <td>Gross Revenue</td>
                        <td class="amount">₹<?= number_format($invoiceStats['gross_revenue'], 2) ?></td>
                    </tr>
                    <tr>
                        <td>Total Discounts</td>
                        <td class="amount">-₹<?= number_format($invoiceStats['total_discounts'], 2) ?></td>
                    </tr>
                    <tr style="background: #f8fafc;">
                        <td><strong>Net Revenue</strong></td>
                        <td class="amount"><strong>₹<?= number_format($invoiceStats['net_revenue'], 2) ?></strong></td>
                    </tr>
                    <tr>
                        <td>Tax Collected</td>
                        <td class="amount">₹<?= number_format($invoiceStats['total_tax'], 2) ?></td>
                    </tr>
                    <tr>
                        <td>Average Invoice Value</td>
                        <td class="amount">₹<?= number_format($invoiceStats['avg_invoice_value'], 2) ?></td>
                    </tr>
                </table>
            </div>

            <!-- Invoice Breakdown -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">📄 Invoice Breakdown</h3>
                </div>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?= $invoiceStats['total_invoices'] ?></div>
                        <div class="stat-label">Total Invoices</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number" style="color: #059669;"><?= $invoiceStats['paid_invoices'] ?></div>
                        <div class="stat-label">Paid</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number" style="color: #d97706;"><?= $invoiceStats['pending_invoices'] ?></div>
                        <div class="stat-label">Pending</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number" style="color: #dc2626;"><?= $invoiceStats['overdue_invoices'] ?></div>
                        <div class="stat-label">Overdue</div>
                    </div>
                </div>
            </div>

            <!-- Payment Methods -->
            <?php if (!empty($paymentMethods)): ?>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">💳 Payment Methods</h3>
                    </div>

                    <table class="financial-table">
                        <thead>
                            <tr>
                                <th>Method</th>
                                <th style="text-align: center;">Count</th>
                                <th style="text-align: right;">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($paymentMethods as $method): ?>
                                <tr>
                                    <td><?= htmlspecialchars($method['payment_method']) ?></td>
                                    <td style="text-align: center;"><?= $method['count'] ?></td>
                                    <td class="amount">₹<?= number_format($method['total_amount'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <!-- Monthly Trend -->
            <?php if (!empty($monthlyTrend)): ?>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">📈 Monthly Trend</h3>
                    </div>

                    <table class="financial-table">
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th style="text-align: center;">Invoices</th>
                                <th style="text-align: right;">Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($monthlyTrend as $month): ?>
                                <tr>
                                    <td><?= htmlspecialchars($month['month_name']) ?></td>
                                    <td style="text-align: center;"><?= $month['invoice_count'] ?></td>
                                    <td class="amount">₹<?= number_format($month['revenue'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <!-- Top Earning Days -->
            <?php if (!empty($topDays)): ?>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">🏆 Top Earning Days</h3>
                    </div>

                    <table class="financial-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th style="text-align: center;">Invoices</th>
                                <th style="text-align: right;">Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topDays as $day): ?>
                                <tr>
                                    <td><?= date('M j, Y', strtotime($day['invoice_date'])) ?></td>
                                    <td style="text-align: center;"><?= $day['invoice_count'] ?></td>
                                    <td class="amount">₹<?= number_format($day['day_revenue'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <!-- Export Options -->
            <div class="card">
                <div class="export-buttons">
                    <button class="btn btn-primary btn-small" onclick="window.print()">
                        🖨️ Print Report
                    </button>
                    <button class="btn btn-secondary btn-small" onclick="exportFinancialPDF()">
                        📄 Download PDF
                    </button>
                </div>
                <div class="export-buttons mt-1">
                    <button class="btn btn-secondary btn-small" onclick="exportFinancialCSV()">
                        📊 Export CSV
                    </button>
                    <a href="reports.php" class="btn btn-secondary btn-small">
                        ← Back to Reports
                    </a>
                </div>
            </div>

        </div>
    </main>

    <script src="assets/js/mobile-base.js"></script>
    <script>
        function exportFinancialCSV() {
            const startDate = '<?= htmlspecialchars($startDate) ?>';
            const endDate = '<?= htmlspecialchars($endDate) ?>';
            window.open(`export-csv.php?type=financial&start_date=${startDate}&end_date=${endDate}`, '_blank');
        }

        function exportFinancialPDF() {
            const startDate = '<?= htmlspecialchars($startDate) ?>';
            const endDate = '<?= htmlspecialchars($endDate) ?>';
            window.open(`export-pdf.php?type=financial&start_date=${startDate}&end_date=${endDate}`, '_blank');
        }

        function goBack() {
            window.location.href = 'reports.php';
        }
    </script>
</body>

</html>