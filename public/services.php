<?php
require_once '../core/auth.php';
require_once '../core/database.php';
requireAuth();

// Handle search and category filter
$searchTerm = trim($_GET['search'] ?? '');
$categoryFilter = trim($_GET['category'] ?? '');

if ($searchTerm || $categoryFilter) {
    $sql = "SELECT * FROM services WHERE is_active = 1";
    $params = [];

    if ($searchTerm) {
        $sql .= " AND (name LIKE ? OR description LIKE ?)";
        $params[] = "%{$searchTerm}%";
        $params[] = "%{$searchTerm}%";
    }

    if ($categoryFilter) {
        $sql .= " AND category = ?";
        $params[] = $categoryFilter;
    }

    $sql .= " ORDER BY name ASC";
    $services = DB::query($sql, $params);
} else {
    $services = DB::getWhere('services', ['is_active' => 1], 'name ASC');
}

$totalServices = DB::countWhere('services', ['is_active' => 1]);
$categories = DB::query("SELECT DISTINCT category FROM services WHERE category IS NOT NULL AND is_active = 1 ORDER BY category");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Services - Dr Vishva Invoice</title>
    <link rel="stylesheet" href="assets/css/mobile-base.css">
</head>

<body>
    <!-- Mobile Header -->
    <header class="mobile-header">
        <button class="back-btn" onclick="navigateTo('dashboard.php')">‹</button>
        <span class="header-title">Services (<?= $totalServices ?>)</span>
        <button class="menu-btn" onclick="toggleMenu()">☰</button>
    </header>

    <!-- Main Content -->
    <main class="page-container">
        <div class="content-wrapper">

            <!-- Search Bar -->
            <div class="search-container">
                <span class="search-icon">🔍</span>
                <input type="text" class="search-input" id="searchInput"
                    placeholder="Search services..."
                    value="<?= htmlspecialchars($searchTerm) ?>">
            </div>

            <!-- Category Filter -->
            <?php if (!empty($categories)): ?>
                <div class="card card-compact">
                    <select id="categoryFilter" class="form-select" onchange="filterByCategory()">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat['category']) ?>"
                                <?= $categoryFilter === $cat['category'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['category']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <!-- Add Service Button -->
            <div class="mb-2">
                <a href="service-add.php" class="btn btn-primary">
                    <span class="btn-icon">🏥 Add New Service</span>
                </a>
            </div>

            <!-- Services List -->
            <?php if (!empty($services)): ?>
                <div class="list-container">
                    <?php foreach ($services as $service): ?>
                        <div class="list-item service-item" onclick="navigateTo('service-view.php?id=<?= $service['id'] ?>')">
                            <div class="list-item-content">
                                <div class="list-item-title"><?= htmlspecialchars($service['name']) ?></div>
                                <div class="list-item-subtitle">
                                    <?php if ($service['description']): ?>
                                        <?= htmlspecialchars(substr($service['description'], 0, 80)) ?><?= strlen($service['description']) > 80 ? '...' : '' ?>
                                        <br>
                                    <?php endif; ?>
                                    <strong>₹<?= number_format($service['price'], 2) ?></strong>
                                    <?php if ($service['category']): ?>
                                        • <?= htmlspecialchars($service['category']) ?>
                                    <?php endif; ?>
                                </div>
                                <div class="list-item-meta">
                                    Added <?= date('M j, Y', strtotime($service['created_at'])) ?>
                                </div>
                            </div>
                            <div class="list-item-action">›</div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div style="font-size: 3rem; margin-bottom: 16px;">🏥</div>
                    <h3>No services found</h3>
                    <p class="text-muted">
                        <?= $searchTerm || $categoryFilter ? 'No services match your criteria.' : 'Add your first service to get started.' ?>
                    </p>
                    <?php if (!$searchTerm && !$categoryFilter): ?>
                        <a href="service-add.php" class="btn btn-primary mt-2">Add First Service</a>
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

        // Category filter
        function filterByCategory() {
            updateURL();
        }

        function updateURL() {
            const url = new URL(window.location);
            const searchTerm = document.getElementById('searchInput').value.trim();
            const category = document.getElementById('categoryFilter')?.value || '';

            if (searchTerm) {
                url.searchParams.set('search', searchTerm);
            } else {
                url.searchParams.delete('search');
            }

            if (category) {
                url.searchParams.set('category', category);
            } else {
                url.searchParams.delete('category');
            }

            window.location.href = url.toString();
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