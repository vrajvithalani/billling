<?php
require_once '../core/auth.php';
require_once '../core/database.php';
requireAuth();

$patientId = (int)($_GET['id'] ?? 0);
if (!$patientId) {
    header('Location: patients.php');
    exit;
}

$patient = InvoiceDB::getPatientWithHistory($patientId);
if (!$patient) {
    header('Location: patients.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= htmlspecialchars($patient['name']) ?> - Dr Vishva Invoice</title>
    <link rel="stylesheet" href="assets/css/mobile-base.css">
</head>

<body>
    <!-- Mobile Header -->
    <header class="mobile-header">
        <button class="back-btn" onclick="goBack()">‹</button>
        <span class="header-title">Patient Details</span>
        <button class="menu-btn" onclick="toggleMenu()">☰</button>
    </header>

    <!-- Main Content -->
    <main class="page-container">
        <div class="content-wrapper">

            <!-- Patient Info Card -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><?= htmlspecialchars($patient['name']) ?></h3>
                    <p class="card-subtitle">Patient ID: #<?= $patient['id'] ?></p>
                </div>

                <div class="card-body">
                    <div style="display: grid; gap: 12px;">
                        <div>
                            <strong>📞 Phone:</strong> <?= htmlspecialchars($patient['phone']) ?>
                        </div>
                        <?php if ($patient['email']): ?>
                            <div>
                                <strong>📧 Email:</strong> <?= htmlspecialchars($patient['email']) ?>
                            </div>
                        <?php endif; ?>
                        <div>
                            <strong>👤 Demographics:</strong>
                            <?= $patient['age'] ? $patient['age'] . ' years old' : 'Age not specified' ?><?= $patient['gender'] ? ', ' . $patient['gender'] : '' ?>
                        </div>
                        <?php if ($patient['address']): ?>
                            <div>
                                <strong>🏠 Address:</strong><br>
                                <?= nl2br(htmlspecialchars($patient['address'])) ?>
                            </div>
                        <?php endif; ?>
                        <div>
                            <strong>📅 First Visit:</strong> <?= date('F j, Y', strtotime($patient['created_at'])) ?>
                        </div>
                        <div>
                            <strong>💰 Total Spent:</strong> ₹<?= number_format($patient['total_spent'], 2) ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Medical Information -->
            <?php if ($patient['medical_history'] || $patient['allergies'] || $patient['notes']): ?>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Medical Information</h3>
                    </div>
                    <div class="card-body">
                        <?php if ($patient['medical_history']): ?>
                            <div class="mb-2">
                                <strong>🏥 Medical History:</strong><br>
                                <?= nl2br(htmlspecialchars($patient['medical_history'])) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($patient['allergies']): ?>
                            <div class="mb-2">
                                <strong>⚠️ Allergies:</strong><br>
                                <?= nl2br(htmlspecialchars($patient['allergies'])) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($patient['notes']): ?>
                            <div>
                                <strong>📝 Notes:</strong><br>
                                <?= nl2br(htmlspecialchars($patient['notes'])) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Invoice History -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Invoice History (<?= count($patient['invoices']) ?>)</h3>
                </div>
                <?php if (!empty($patient['invoices'])): ?>
                    <div class="list-container">
                        <?php foreach ($patient['invoices'] as $invoice): ?>
                            <div class="list-item" onclick="navigateTo('invoice-view.php?id=<?= $invoice['id'] ?>')">
                                <div class="list-item-content">
                                    <div class="list-item-title"><?= htmlspecialchars($invoice['invoice_number']) ?></div>
                                    <div class="list-item-subtitle">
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
                <?php else: ?>
                    <div class="card-body text-center">
                        <p class="text-muted">No invoices yet</p>
                        <a href="invoice-create.php?patient_id=<?= $patient['id'] ?>" class="btn btn-primary btn-small mt-1">
                            Create First Invoice
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Action Buttons -->
            <div class="card">
                <div class="action-grid">
                    <a href="patient-edit.php?id=<?= $patient['id'] ?>" class="action-btn">
                        <span class="action-icon">✏️</span>
                        <span class="action-text">Edit Patient</span>
                    </a>
                    <a href="invoice-create.php?patient_id=<?= $patient['id'] ?>" class="action-btn">
                        <span class="action-icon">📄</span>
                        <span class="action-text">New Invoice</span>
                    </a>
                </div>
                <button class="btn btn-danger mt-1" onclick="deletePatient()">
                    Delete Patient
                </button>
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
    <script>
        function deletePatient() {
            if (confirm('Are you sure you want to delete this patient?\n\nWarning: This action cannot be undone. All patient data will be permanently removed.')) {
                // Show loading state
                const deleteBtn = document.querySelector('button[onclick="deletePatient()"]');
                const originalText = deleteBtn.innerHTML;
                deleteBtn.innerHTML = '<div class="spinner"></div>Deleting...';
                deleteBtn.disabled = true;

                fetch('patient-delete.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            id: <?= $patient['id'] ?>
                        })
                    })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok');
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            showMessage('success', data.message || 'Patient deleted successfully');
                            setTimeout(() => {
                                window.location.href = 'patients.php';
                            }, 1500);
                        } else {
                            showMessage('error', data.error || 'Failed to delete patient');
                            // Restore button
                            deleteBtn.innerHTML = originalText;
                            deleteBtn.disabled = false;
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showMessage('error', 'Network error. Please try again.');
                        // Restore button
                        deleteBtn.innerHTML = originalText;
                        deleteBtn.disabled = false;
                    });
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

        // Session validation
        function validateSession() {
            fetch('validate-session.php', {
                    method: 'POST',
                    cache: 'no-store'
                })
                .then(response => response.json())
                .then(data => {
                    if (!data.valid) window.location.replace('../web/login.php');
                })
                .catch(() => window.location.replace('../web/login.php'));
        }

        document.addEventListener('DOMContentLoaded', validateSession);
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