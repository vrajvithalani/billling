<?php
require_once '../core/auth.php';
require_once '../core/database.php';
require_once 'includes/page-template.php';
requireAuth();

// Get dashboard data (keep your existing PHP logic)
$stats = InvoiceDB::getDashboardStats();
$recentPatients = DB::getAll('patients', 'created_at DESC LIMIT 3');
$recentInvoices = DB::query("
    SELECT i.*, p.name as patient_name 
    FROM invoices i 
    LEFT JOIN patients p ON i.patient_id = p.id 
    ORDER BY i.created_at DESC 
    LIMIT 5
");

// Start output buffering for content
ob_start();
?>

<!-- Welcome Section -->
<div class="card">
    <div class="card-body text-center">
        <h2 style="font-size: 1.4rem; margin-bottom: 4px;">Welcome back!</h2>
        <p style="color: #6b7280; margin-bottom: 8px;"><?= htmlspecialchars($_SESSION['uname']) ?></p>
        <span class="text-small text-muted"><?= date('l, F j, Y') ?></span>
    </div>
</div>

<!-- Quick Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-number">₹<?= number_format($stats['today_revenue'], 0) ?></div>
        <div class="stat-label">Today's Revenue</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?= $stats['total_patients'] ?></div>
        <div class="stat-label">Total Patients</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?= $stats['pending_invoices'] ?></div>
        <div class="stat-label">Pending Invoices</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?= $stats['today_appointments'] ?></div>
        <div class="stat-label">Today's Visits</div>
    </div>
</div>

<!-- Quick Actions -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Quick Actions</h3>
    </div>
    <div class="action-grid">
        <a href="patients.php" class="action-btn">
            <span class="action-icon">👥</span>
            <span class="action-text">Manage Patients</span>
        </a>
        <a href="invoice-create.php" class="action-btn">
            <span class="action-icon">📄</span>
            <span class="action-text">New Invoice</span>
        </a>
        <a href="services.php" class="action-btn">
            <span class="action-icon">🏥</span>
            <span class="action-text">Services</span>
        </a>
        <a href="reports.php" class="action-btn">
            <span class="action-icon">📊</span>
            <span class="action-text">Reports</span>
        </a>
    </div>
</div>

<!-- Recent Patients -->
<?php if (!empty($recentPatients)): ?>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Recent Patients</h3>
        </div>
        <div class="list-container">
            <?php foreach ($recentPatients as $patient): ?>
                <div class="list-item" onclick="navigateTo('patient-view.php?id=<?= $patient['id'] ?>')">
                    <div class="list-item-content">
                        <div class="list-item-title"><?= htmlspecialchars($patient['name']) ?></div>
                        <div class="list-item-subtitle"><?= htmlspecialchars($patient['phone']) ?></div>
                        <div class="list-item-meta">Added <?= date('M j, Y', strtotime($patient['created_at'])) ?></div>
                    </div>
                    <div class="list-item-action">›</div>
                </div>
            <?php endforeach; ?>
        </div>
        <div style="padding: 12px;">
            <a href="patients.php" class="btn btn-secondary btn-small">View All Patients</a>
        </div>
    </div>
<?php endif; ?>

<!-- Recent Invoices -->
<?php if (!empty($recentInvoices)): ?>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Recent Invoices</h3>
        </div>
        <div class="list-container">
            <?php foreach ($recentInvoices as $invoice): ?>
                <div class="list-item" onclick="navigateTo('invoice-view.php?id=<?= $invoice['id'] ?>')">
                    <div class="list-item-content">
                        <div class="list-item-title"><?= htmlspecialchars($invoice['invoice_number']) ?></div>
                        <div class="list-item-subtitle"><?= htmlspecialchars($invoice['patient_name'] ?: 'Unknown Patient') ?></div>
                        <div class="list-item-meta">
                            ₹<?= number_format($invoice['total_amount'], 2) ?> •
                            <?= date('M j, Y', strtotime($invoice['invoice_date'])) ?>
                        </div>
                    </div>
                    <div class="list-item-action">
                        <span class="badge badge-<?= getStatusColor($invoice['payment_status']) ?>">
                            <?= $invoice['payment_status'] ?>
                        </span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div style="padding: 12px;">
            <a href="invoices.php" class="btn btn-secondary btn-small">View All Invoices</a>
        </div>
    </div>
<?php endif; ?>

<!-- Empty State for New Users -->
<?php if (empty($recentPatients) && empty($recentInvoices)): ?>
    <div class="card text-center">
        <div class="card-body">
            <div style="font-size: 3rem; margin-bottom: 16px;">🏥</div>
            <h3 style="margin-bottom: 8px;">Welcome to Your Invoice System!</h3>
            <p class="text-muted" style="margin-bottom: 20px;">Get started by adding your first patient or creating an invoice.</p>
            <a href="patients.php" class="btn btn-primary">Add First Patient</a>
        </div>
    </div>
<?php endif; ?>

<?php
$content = ob_get_clean();

// Additional JavaScript for dashboard
$additionalJS = '
<script>
    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString("en-IN", {
            year: "numeric",
            month: "short",
            day: "numeric"
        });
    }
</script>
';

// Render the page
renderPage('Dashboard', $content, '', $additionalJS);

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