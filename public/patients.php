<?php
require_once '../core/auth.php';
require_once '../core/database.php';
requireAuth();

// Handle search
$searchTerm = trim($_GET['search'] ?? '');
if ($searchTerm) {
    $patients = DB::search('patients', ['name', 'phone', 'email'], $searchTerm, 'name ASC');
} else {
    $patients = DB::getAll('patients', 'name ASC');
}

$totalPatients = DB::count('patients');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Patients - Dr Vishva Invoice</title>
    <link rel="stylesheet" href="assets/css/mobile-base.css">
</head>

<body>
    <!-- Mobile Header -->
    <header class="mobile-header">
        <button class="back-btn" onclick="navigateTo('dashboard.php')">‹</button>
        <span class="header-title">Patients (<?= $totalPatients ?>)</span>
        <button class="menu-btn" onclick="toggleMenu()">☰</button>
    </header>

    <!-- Main Content -->
    <main class="page-container">
        <div class="content-wrapper">

            <!-- Search Bar -->
            <div class="search-container">
                <span class="search-icon">🔍</span>
                <input type="text" class="search-input" id="searchInput"
                    placeholder="Search patients..."
                    value="<?= htmlspecialchars($searchTerm) ?>">
            </div>

            <!-- Add Patient Button -->
            <div class="mb-2">
                <a href="patient-add.php" class="btn btn-primary">
                    <span class="btn-icon">👤 Add New Patient</span>
                </a>
            </div>

            <!-- Patients List -->
            <?php if (!empty($patients)): ?>
                <div class="list-container">
                    <?php foreach ($patients as $patient): ?>
                        <div class="list-item patient-item" onclick="navigateTo('patient-view.php?id=<?= $patient['id'] ?>')">
                            <div class="list-item-content">
                                <div class="list-item-title"><?= htmlspecialchars($patient['name']) ?></div>
                                <div class="list-item-subtitle">
                                    📞 <?= htmlspecialchars($patient['phone']) ?>
                                    <?php if ($patient['email']): ?>
                                        <br>📧 <?= htmlspecialchars($patient['email']) ?>
                                    <?php endif; ?>
                                </div>
                                <div class="list-item-meta">
                                    <?php if ($patient['age']): ?>
                                        Age: <?= $patient['age'] ?> •
                                    <?php endif; ?>
                                    <?= $patient['gender'] ?: 'Gender not specified' ?> •
                                    Added <?= date('M j, Y', strtotime($patient['created_at'])) ?>
                                </div>
                            </div>
                            <div class="list-item-action">›</div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div style="font-size: 3rem; margin-bottom: 16px;">👥</div>
                    <h3>No patients found</h3>
                    <p class="text-muted">
                        <?= $searchTerm ? 'No patients match your search.' : 'Add your first patient to get started.' ?>
                    </p>
                    <?php if (!$searchTerm): ?>
                        <a href="patient-add.php" class="btn btn-primary mt-2">Add First Patient</a>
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
                const url = new URL(window.location);
                if (searchTerm) {
                    url.searchParams.set('search', searchTerm);
                } else {
                    url.searchParams.delete('search');
                }
                window.location.href = url.toString();
            }
        });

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

        document.addEventListener('DOMContentLoaded', validateSession);
    </script>
</body>

</html>