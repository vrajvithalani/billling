<?php
require_once '../core/auth.php';
require_once '../core/database.php';
requireAuth();

// Get date range from URL or default to current month
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-t');

// Revenue Analytics
$totalRevenue = DB::queryValue("
    SELECT COALESCE(SUM(total_amount), 0) 
    FROM invoices 
    WHERE invoice_date BETWEEN ? AND ? AND payment_status = 'Paid'
", [$startDate, $endDate]);

$pendingRevenue = DB::queryValue("
    SELECT COALESCE(SUM(total_amount), 0) 
    FROM invoices 
    WHERE invoice_date BETWEEN ? AND ? AND payment_status = 'Pending'
", [$startDate, $endDate]);

$overdueRevenue = DB::queryValue("
    SELECT COALESCE(SUM(total_amount), 0) 
    FROM invoices 
    WHERE invoice_date BETWEEN ? AND ? AND payment_status = 'Overdue'
", [$startDate, $endDate]);

// Patient Analytics
$newPatients = DB::queryValue("
    SELECT COUNT(*) 
    FROM patients 
    WHERE created_at BETWEEN ? AND ?
", [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);

$totalPatients = DB::count('patients');

$returningPatients = DB::queryValue("
    SELECT COUNT(DISTINCT patient_id) 
    FROM invoices 
    WHERE invoice_date BETWEEN ? AND ? 
    AND patient_id IN (
        SELECT patient_id FROM invoices 
        WHERE invoice_date < ? 
        GROUP BY patient_id
    )
", [$startDate, $endDate, $startDate]);

// Service Analytics
$topServices = DB::query("
    SELECT s.name, s.category, COUNT(ii.id) as usage_count, 
           SUM(ii.total_price) as total_revenue
    FROM invoice_items ii
    LEFT JOIN services s ON ii.service_id = s.id
    LEFT JOIN invoices i ON ii.invoice_id = i.id
    WHERE i.invoice_date BETWEEN ? AND ?
    GROUP BY ii.service_id, s.name, s.category
    ORDER BY usage_count DESC
    LIMIT 10
", [$startDate, $endDate]);

// Daily revenue for chart
$dailyRevenue = DB::query("
    SELECT invoice_date, SUM(total_amount) as daily_total
    FROM invoices 
    WHERE invoice_date BETWEEN ? AND ? AND payment_status = 'Paid'
    GROUP BY invoice_date
    ORDER BY invoice_date ASC
", [$startDate, $endDate]);

// Monthly comparison
$currentMonth = date('Y-m');
$lastMonth = date('Y-m', strtotime('-1 month'));

$currentMonthRevenue = DB::queryValue("
    SELECT COALESCE(SUM(total_amount), 0) 
    FROM invoices 
    WHERE DATE_FORMAT(invoice_date, '%Y-%m') = ? AND payment_status = 'Paid'
", [$currentMonth]);

$lastMonthRevenue = DB::queryValue("
    SELECT COALESCE(SUM(total_amount), 0) 
    FROM invoices 
    WHERE DATE_FORMAT(invoice_date, '%Y-%m') = ? AND payment_status = 'Paid'
", [$lastMonth]);

$monthlyGrowth = $lastMonthRevenue > 0 ? (($currentMonthRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100 : 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Reports & Analytics - Dr Vishva Invoice</title>
    <link rel="stylesheet" href="assets/css/mobile-base.css">
    <style>
        .report-card {
            margin-bottom: 20px;
        }

        .metric-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-bottom: 16px;
        }

        .metric-item {
            text-align: center;
            padding: 16px;
            background: #f8fafc;
            border-radius: 8px;
        }

        .metric-value {
            font-size: 1.4rem;
            font-weight: 700;
            color: #3b82f6;
            margin-bottom: 4px;
        }

        .metric-label {
            font-size: 0.8rem;
            color: #6b7280;
        }

        .growth-positive {
            color: #059669;
        }

        .growth-negative {
            color: #dc2626;
        }

        .chart-container {
            background: #f8fafc;
            border-radius: 8px;
            padding: 16px;
            margin: 12px 0;
        }

        .service-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #f3f4f6;
        }

        .service-item:last-child {
            border-bottom: none;
        }

        .date-filter {
            display: grid;
            grid-template-columns: 1fr 1fr auto;
            gap: 8px;
            margin-bottom: 20px;
        }

        .export-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-top: 16px;
        }
    </style>
</head>

<body>
    <!-- Mobile Header -->
    <header class="mobile-header">
        <button class="back-btn" onclick="navigateTo('dashboard.php')">‹</button>
        <span class="header-title">Reports & Analytics</span>
        <button class="menu-btn" onclick="toggleMenu()">☰</button>
    </header>

    <!-- Main Content -->
    <main class="page-container">
        <div class="content-wrapper">

            <!-- Date Filter -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">📅 Report Period</h3>
                </div>
                <form method="GET" class="date-filter">
                    <input type="date" name="start_date" class="form-input" value="<?= htmlspecialchars($startDate) ?>">
                    <input type="date" name="end_date" class="form-input" value="<?= htmlspecialchars($endDate) ?>">
                    <button type="submit" class="btn btn-primary btn-small">Update</button>
                </form>
                <p class="text-small text-muted text-center">
                    Showing data from <?= date('M j, Y', strtotime($startDate)) ?> to <?= date('M j, Y', strtotime($endDate)) ?>
                </p>
            </div>

            <!-- Revenue Overview -->
            <div class="card report-card">
                <div class="card-header">
                    <h3 class="card-title">💰 Revenue Overview</h3>
                </div>
                <div class="metric-grid">
                    <div class="metric-item">
                        <div class="metric-value">₹<?= number_format($totalRevenue, 0) ?></div>
                        <div class="metric-label">Total Collected</div>
                    </div>
                    <div class="metric-item">
                        <div class="metric-value">₹<?= number_format($pendingRevenue, 0) ?></div>
                        <div class="metric-label">Pending Payments</div>
                    </div>
                    <div class="metric-item">
                        <div class="metric-value">₹<?= number_format($overdueRevenue, 0) ?></div>
                        <div class="metric-label">Overdue Amount</div>
                    </div>
                    <div class="metric-item">
                        <div class="metric-value <?= $monthlyGrowth >= 0 ? 'growth-positive' : 'growth-negative' ?>">
                            <?= $monthlyGrowth >= 0 ? '+' : '' ?><?= number_format($monthlyGrowth, 1) ?>%
                        </div>
                        <div class="metric-label">Monthly Growth</div>
                    </div>
                </div>
            </div>

            <!-- Patient Analytics -->
            <div class="card report-card">
                <div class="card-header">
                    <h3 class="card-title">👥 Patient Analytics</h3>
                </div>
                <div class="metric-grid">
                    <div class="metric-item">
                        <div class="metric-value"><?= $newPatients ?></div>
                        <div class="metric-label">New Patients</div>
                    </div>
                    <div class="metric-item">
                        <div class="metric-value"><?= $returningPatients ?></div>
                        <div class="metric-label">Returning Patients</div>
                    </div>
                    <div class="metric-item">
                        <div class="metric-value"><?= $totalPatients ?></div>
                        <div class="metric-label">Total Patients</div>
                    </div>
                    <div class="metric-item">
                        <div class="metric-value">
                            <?= $totalPatients > 0 ? number_format(($returningPatients / $totalPatients) * 100, 1) : 0 ?>%
                        </div>
                        <div class="metric-label">Retention Rate</div>
                    </div>
                </div>
            </div>

            <!-- Daily Revenue Chart -->
            <?php if (!empty($dailyRevenue)): ?>
                <div class="card report-card">
                    <div class="card-header">
                        <h3 class="card-title">📈 Daily Revenue Trend</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="revenueChart" width="100%" height="60"></canvas>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Top Services -->
            <?php if (!empty($topServices)): ?>
                <div class="card report-card">
                    <div class="card-header">
                        <h3 class="card-title">🏥 Top Services</h3>
                        <p class="card-subtitle">Most used services in selected period</p>
                    </div>
                    <div>
                        <?php foreach ($topServices as $index => $service): ?>
                            <div class="service-item">
                                <div>
                                    <div class="list-item-title">
                                        #<?= $index + 1 ?> <?= htmlspecialchars($service['name']) ?>
                                    </div>
                                    <div class="list-item-subtitle">
                                        <?= $service['category'] ? htmlspecialchars($service['category']) . ' • ' : '' ?>
                                        <?= $service['usage_count'] ?> times used
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="font-bold">₹<?= number_format($service['total_revenue'], 0) ?></div>
                                    <div class="text-small text-muted">Revenue</div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Quick Reports -->
            <div class="card report-card">
                <div class="card-header">
                    <h3 class="card-title">📊 Quick Reports</h3>
                </div>
                <div class="action-grid">
                    <a href="report-financial.php" class="action-btn">
                        <span class="action-icon">💰</span>
                        <span class="action-text">Financial Report</span>
                    </a>
                    <a href="report-patients.php" class="action-btn">
                        <span class="action-icon">👥</span>
                        <span class="action-text">Patient Report</span>
                    </a>
                    <a href="report-services.php" class="action-btn">
                        <span class="action-icon">🏥</span>
                        <span class="action-text">Service Report</span>
                    </a>
                    <a href="report-tax.php" class="action-btn">
                        <span class="action-icon">🧾</span>
                        <span class="action-text">Tax Report</span>
                    </a>
                </div>

                <!-- Export Options -->
                <div class="export-buttons">
                    <button class="btn btn-secondary btn-small" onclick="exportToCSV()">
                        📄 Export CSV
                    </button>
                    <button class="btn btn-secondary btn-small" onclick="generatePDF()">
                        📋 Generate PDF
                    </button>
                </div>
            </div>

        </div>
    </main>

    <!-- Mobile Menu -->
    <nav class="mobile-menu" id="mobileMenu">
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

    <div class="menu-overlay" id="menuOverlay" onclick="toggleMenu()"></div>

    <script src="assets/js/mobile-base.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Export functions
        function exportToCSV() {
            const startDate = '<?= htmlspecialchars($startDate) ?>';
            const endDate = '<?= htmlspecialchars($endDate) ?>';
            window.open(`export-csv.php?type=summary&start_date=${startDate}&end_date=${endDate}`, '_blank');
        }

        function generatePDF() {
            const startDate = '<?= htmlspecialchars($startDate) ?>';
            const endDate = '<?= htmlspecialchars($endDate) ?>';
            window.open(`export-pdf.php?type=summary&start_date=${startDate}&end_date=${endDate}`, '_blank');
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
    </script>
</body>

</html>