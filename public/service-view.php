<?php
require_once '../core/auth.php';
require_once '../core/database.php';
requireAuth();

$serviceId = (int)($_GET['id'] ?? 0);
if (!$serviceId) {
    header('Location: services.php');
    exit;
}

$service = DB::find('services', $serviceId);
if (!$service || !$service['is_active']) {
    header('Location: services.php');
    exit;
}

// Get usage statistics
$usageCount = DB::queryValue("SELECT COUNT(*) FROM invoice_items WHERE service_id = ?", [$serviceId]);
$totalRevenue = DB::queryValue("SELECT COALESCE(SUM(total_price), 0) FROM invoice_items WHERE service_id = ?", [$serviceId]);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= htmlspecialchars($service['name']) ?> - Dr Vishva Invoice</title>
    <link rel="stylesheet" href="assets/css/mobile-base.css">
</head>

<body>
    <!-- Mobile Header -->
    <header class="mobile-header">
        <button class="back-btn" onclick="goBack()">‹</button>
        <span class="header-title">Service Details</span>
        <button class="menu-btn" onclick="toggleMenu()">☰</button>
    </header>

    <!-- Main Content -->
    <main class="page-container">
        <div class="content-wrapper">

            <!-- Service Info Card -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><?= htmlspecialchars($service['name']) ?></h3>
                    <p class="card-subtitle">Service ID: #<?= $service['id'] ?></p>
                </div>

                <div class="card-body">
                    <div style="display: grid; gap: 12px;">
                        <div>
                            <strong>💰 Price:</strong> ₹<?= number_format($service['price'], 2) ?>
                        </div>
                        <?php if ($service['category']): ?>
                            <div>
                                <strong>📂 Category:</strong> <?= htmlspecialchars($service['category']) ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($service['description']): ?>
                            <div>
                                <strong>📝 Description:</strong><br>
                                <?= nl2br(htmlspecialchars($service['description'])) ?>
                            </div>
                        <?php endif; ?>
                        <div>
                            <strong>📅 Added:</strong> <?= date('F j, Y', strtotime($service['created_at'])) ?>
                        </div>
                        <?php if ($service['updated_at'] !== $service['created_at']): ?>
                            <div>
                                <strong>✏️ Last Updated:</strong> <?= date('F j, Y', strtotime($service['updated_at'])) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Usage Statistics -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Usage Statistics</h3>
                </div>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?= $usageCount ?></div>
                        <div class="stat-label">Times Used</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">₹<?= number_format($totalRevenue, 0) ?></div>
                        <div class="stat-label">Total Revenue</div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="card">
                <div class="action-grid">
                    <a href="service-edit.php?id=<?= $service['id'] ?>" class="action-btn">
                        <span class="action-icon">✏️</span>
                        <span class="action-text">Edit Service</span>
                    </a>
                    <a href="invoice-create.php?service_id=<?= $service['id'] ?>" class="action-btn">
                        <span class="action-icon">📄</span>
                        <span class="action-text">Create Invoice</span>
                    </a>
                </div>
                <?php if ($usageCount == 0): ?>
                    <button class="btn btn-danger mt-1" onclick="deleteService()">
                        Delete Service
                    </button>
                <?php else: ?>
                    <div class="message message-info mt-1">
                        This service has been used in <?= $usageCount ?> invoice(s) and cannot be deleted.
                    </div>
                <?php endif; ?>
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
        function deleteService() {
            if (confirm('Are you sure you want to delete this service? This action cannot be undone.')) {
                fetch('service-delete.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            id: <?= $service['id'] ?>
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showMessage('success', 'Service deleted successfully');
                            setTimeout(() => navigateTo('services.php'), 1500);
                        } else {
                            showMessage('error', data.error || 'Failed to delete service');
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
    </script>
</body>

</html>