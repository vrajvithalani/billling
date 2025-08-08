<?php
// Get current page title and back URL
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$pageConfig = [
    'dashboard' => ['title' => 'Dashboard', 'back' => null],
    'patients' => ['title' => 'Patients', 'back' => 'dashboard.php'],
    'patient-add' => ['title' => 'Add Patient', 'back' => 'patients.php'],
    'patient-view' => ['title' => 'Patient Details', 'back' => 'patients.php'],
    'patient-edit' => ['title' => 'Edit Patient', 'back' => 'patient-view.php?id=' . ($_GET['id'] ?? '')],
    'services' => ['title' => 'Services', 'back' => 'dashboard.php'],
    'service-add' => ['title' => 'Add Service', 'back' => 'services.php'],
    'service-view' => ['title' => 'Service Details', 'back' => 'services.php'],
    'service-edit' => ['title' => 'Edit Service', 'back' => 'service-view.php?id=' . ($_GET['id'] ?? '')],
    'invoices' => ['title' => 'Invoices', 'back' => 'dashboard.php'],
    'invoice-create' => ['title' => 'Create Invoice', 'back' => 'invoices.php'],
    'invoice-view' => ['title' => 'Invoice Details', 'back' => 'invoices.php'],
    'payment-add' => ['title' => 'Record Payment', 'back' => 'invoice-view.php?id=' . ($_GET['invoice_id'] ?? '')],
    'reports' => ['title' => 'Reports', 'back' => 'dashboard.php'],
    'report-financial' => ['title' => 'Financial Report', 'back' => 'reports.php'],
    'settings' => ['title' => 'Settings', 'back' => 'dashboard.php'],
    'export-pdf' => ['title' => 'PDF Export', 'back' => 'dashboard.php']
];

$config = $pageConfig[$currentPage] ?? ['title' => 'Dr. Vishva Invoice', 'back' => 'dashboard.php'];
$pageTitle = $config['title'];
$backUrl = $config['back'];
?>

<!-- Mobile Header -->
<header class="mobile-header">
    <?php if ($backUrl): ?>
        <button class="back-btn" onclick="navigateTo('<?= $backUrl ?>')">‹</button>
    <?php else: ?>
        <div></div>
    <?php endif; ?>

    <span class="header-title"><?= htmlspecialchars($pageTitle) ?></span>

    <button class="menu-btn" onclick="toggleMenu()">☰</button>
</header>

<!-- Mobile Menu -->
<nav class="mobile-menu" id="mobileMenu">
    <a href="dashboard.php" class="menu-item <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
        <span>🏠</span> Dashboard
    </a>
    <a href="patients.php" class="menu-item <?= strpos($currentPage, 'patient') === 0 ? 'active' : '' ?>">
        <span>👥</span> Patients
    </a>
    <a href="services.php" class="menu-item <?= strpos($currentPage, 'service') === 0 ? 'active' : '' ?>">
        <span>🏥</span> Services
    </a>
    <a href="invoices.php" class="menu-item <?= strpos($currentPage, 'invoice') === 0 ? 'active' : '' ?>">
        <span>📄</span> Invoices
    </a>
    <a href="reports.php" class="menu-item <?= strpos($currentPage, 'report') === 0 ? 'active' : '' ?>">
        <span>📊</span> Reports
    </a>
    <a href="settings.php" class="menu-item <?= $currentPage === 'settings' ? 'active' : '' ?>">
        <span>⚙️</span> Settings
    </a>
    <button class="menu-item logout-btn" onclick="secureLogout()">
        <span>🚪</span> Logout
    </button>
</nav>

<!-- Menu Overlay -->
<div class="menu-overlay" id="menuOverlay" onclick="toggleMenu()"></div>