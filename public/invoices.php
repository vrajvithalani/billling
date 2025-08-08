<?php
require_once '../core/auth.php';
require_once '../core/database.php';
requireAuth();

// Handle search and status filter
$searchTerm = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$sql = "
    SELECT i.*, p.name as patient_name, p.phone as patient_phone,
           eq.status as email_status, eq.send_at as email_send_at
    FROM invoices i 
    LEFT JOIN patients p ON i.patient_id = p.id 
    LEFT JOIN email_queue eq ON i.id = eq.invoice_id AND eq.status = 'pending'
    WHERE 1=1
";
$params = [];

if ($searchTerm) {
    $sql .= " AND (i.invoice_number LIKE ? OR p.name LIKE ? OR p.phone LIKE ?)";
    $params[] = "%{$searchTerm}%";
    $params[] = "%{$searchTerm}%";
    $params[] = "%{$searchTerm}%";
}

if ($statusFilter) {
    $sql .= " AND i.payment_status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY i.created_at DESC";
$invoices = DB::query($sql, $params);

$totalInvoices = DB::count('invoices');
$statusCounts = [
    'Pending' => DB::countWhere('invoices', ['payment_status' => 'Pending']),
    'Paid' => DB::countWhere('invoices', ['payment_status' => 'Paid']),
    'Overdue' => DB::countWhere('invoices', ['payment_status' => 'Overdue']),
    'Partially Paid' => DB::countWhere('invoices', ['payment_status' => 'Partially Paid'])
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Invoices - Dr Vishva Invoice</title>
    <link rel="stylesheet" href="assets/css/mobile-base.css">
    <style>
        .status-filter {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
            margin-bottom: 16px;
        }

        .status-btn {
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            background: white;
            border-radius: 6px;
            font-size: 0.85rem;
            cursor: pointer;
            text-align: center;
        }

        .status-btn.active {
            background: #3b82f6;
            color: white;
        }

        .email-indicator {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 0.7rem;
            margin-left: 4px;
        }

        .email-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .email-sent {
            background: #d1fae5;
            color: #065f46;
        }
    </style>
</head>

<body>
    <!-- Mobile Header -->
    <header class="mobile-header">
        <button class="back-btn" onclick="navigateTo('dashboard.php')">‹</button>
        <span class="header-title">Invoices (<?= $totalInvoices ?>)</span>
        <button class="menu-btn" onclick="toggleMenu()">☰</button>
    </header>

    <!-- Main Content -->
    <main class="page-container">
        <div class="content-wrapper">

            <!-- Search Bar -->
            <div class="search-container">
                <span class="search-icon">🔍</span>
                <input type="text" class="search-input" id="searchInput"
                    placeholder="Search invoices..."
                    value="<?= htmlspecialchars($searchTerm) ?>">
            </div>

            <!-- Status Filter -->
            <div class="status-filter">
                <button class="status-btn <?= !$statusFilter ? 'active' : '' ?>" onclick="filterByStatus('')">
                    All (<?= $totalInvoices ?>)
                </button>
                <button class="status-btn <?= $statusFilter === 'Pending' ? 'active' : '' ?>" onclick="filterByStatus('Pending')">
                    Pending (<?= $statusCounts['Pending'] ?>)
                </button>
                <button class="status-btn <?= $statusFilter === 'Paid' ? 'active' : '' ?>" onclick="filterByStatus('Paid')">
                    Paid (<?= $statusCounts['Paid'] ?>)
                </button>
                <button class="status-btn <?= $statusFilter === 'Overdue' ? 'active' : '' ?>" onclick="filterByStatus('Overdue')">
                    Overdue (<?= $statusCounts['Overdue'] ?>)
                </button>
            </div>

            <!-- Add Invoice Button -->
            <div class="mb-2">
                <a href="invoice-create.php" class="btn btn-primary">
                    <span class="btn-icon">📄 Create New Invoice</span>
                </a>
            </div>

            <!-- Invoices List -->
            <?php if (!empty($invoices)): ?>
                <div class="list-container">
                    <?php foreach ($invoices as $invoice): ?>
                        <div class="list-item invoice-item" onclick="navigateTo('invoice-view.php?id=<?= $invoice['id'] ?>')">
                            <div class="list-item-content">
                                <div class="list-item-title">
                                    <?= htmlspecialchars($invoice['invoice_number']) ?>
                                    <?php if ($invoice['email_status'] === 'pending'): ?>
                                        <span class="email-indicator email-pending">📧 Scheduled</span>
                                    <?php endif; ?>
                                </div>
                                <div class="list-item-subtitle">
                                    👤 <?= htmlspecialchars($invoice['patient_name'] ?: 'Unknown Patient') ?>
                                    <br>💰 ₹<?= number_format($invoice['total_amount'], 2) ?> •
                                    📅 <?= date('M j, Y', strtotime($invoice['invoice_date'])) ?>
                                </div>
                                <?php if ($invoice['email_send_at']): ?>
                                    <div class="list-item-meta">
                                        📧 Email scheduled: <?= date('M j, g:i A', strtotime($invoice['email_send_at'])) ?>
                                    </div>
                                <?php else: ?>
                                    <div class="list-item-meta">
                                        Created <?= date('M j, Y \a\t g:i A', strtotime($invoice['created_at'])) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="list-item-action">
                                <span class="badge badge-<?= getStatusColor($invoice['payment_status']) ?>">
                                    <?= $invoice['payment_status'] ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div style="font-size: 3rem; margin-bottom: 16px;">📄</div>
                    <h3>No invoices found</h3>
                    <p class="text-muted">
                        <?= $searchTerm || $statusFilter ? 'No invoices match your criteria.' : 'Create your first invoice to get started.' ?>
                    </p>
                    <?php if (!$searchTerm && !$statusFilter): ?>
                        <a href="invoice-create.php" class="btn btn-primary mt-2">Create First Invoice</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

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
    <script>
        // Real-time search
        document.getElementById('searchInput').addEventListener('input', function() {
            const searchTerm = this.value.trim();
            if (searchTerm.length > 2 || searchTerm.length === 0) {
                updateURL();
            }
        });

        // Status filter
        function filterByStatus(status) {
            const url = new URL(window.location);
            if (status) {
                url.searchParams.set('status', status);
            } else {
                url.searchParams.delete('status');
            }
            window.location.href = url.toString();
        }

        function updateURL() {
            const url = new URL(window.location);
            const searchTerm = document.getElementById('searchInput').value.trim();

            if (searchTerm) {
                url.searchParams.set('search', searchTerm);
            } else {
                url.searchParams.delete('search');
            }

            window.location.href = url.toString();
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

<?php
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