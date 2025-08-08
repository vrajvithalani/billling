<?php
require_once '../core/auth.php';
require_once '../core/database.php';
requireAuth();

$success = '';
$error = '';

// Get current settings
$settings = [];
$settingsData = DB::getAll('settings');
foreach ($settingsData as $setting) {
    $settings[$setting['setting_key']] = $setting['setting_value'];
}

// Default values if not set
$defaults = [
    'clinic_name' => 'Dr. Vishva Medical Center',
    'clinic_address' => 'Medical Complex, City',
    'clinic_phone' => '8160874721',
    'clinic_email' => 'drvishvavithalani@gmail.com',
    'tax_rate' => '18.00',
    'currency' => 'INR',
    'invoice_prefix' => 'INV',
    'next_invoice_number' => '1001'
];

foreach ($defaults as $key => $value) {
    if (!isset($settings[$key])) {
        $settings[$key] = $value;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $updatedSettings = [
        'clinic_name' => trim($_POST['clinic_name'] ?? ''),
        'clinic_address' => trim($_POST['clinic_address'] ?? ''),
        'clinic_phone' => trim($_POST['clinic_phone'] ?? ''),
        'clinic_email' => trim($_POST['clinic_email'] ?? ''),
        'tax_rate' => trim($_POST['tax_rate'] ?? '18.00'),
        'currency' => trim($_POST['currency'] ?? 'INR'),
        'invoice_prefix' => trim($_POST['invoice_prefix'] ?? 'INV'),
        'next_invoice_number' => trim($_POST['next_invoice_number'] ?? '1001')
    ];

    // Validation
    if (empty($updatedSettings['clinic_name']) || empty($updatedSettings['clinic_phone'])) {
        $error = 'Clinic name and phone are required.';
    } elseif (!is_numeric($updatedSettings['tax_rate']) || $updatedSettings['tax_rate'] < 0) {
        $error = 'Please enter a valid tax rate.';
    } elseif (!is_numeric($updatedSettings['next_invoice_number']) || $updatedSettings['next_invoice_number'] < 1) {
        $error = 'Please enter a valid next invoice number.';
    } else {
        try {
            // Update or insert settings
            $updateCount = 0;
            foreach ($updatedSettings as $key => $value) {
                $existing = DB::getFirst('settings', ['setting_key' => $key]);
                if ($existing) {
                    $result = DB::updateWhere('settings', ['setting_value' => $value], ['setting_key' => $key]);
                } else {
                    $result = DB::insert('settings', ['setting_key' => $key, 'setting_value' => $value]);
                }
                if ($result) {
                    $updateCount++;
                }
            }

            if ($updateCount > 0) {
                $success = 'Settings updated successfully!';
                $settings = $updatedSettings;
            } else {
                $error = 'No settings were updated. Please check your data.';
            }
        } catch (Exception $e) {
            $error = 'Failed to update settings: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Settings - Dr Vishva Invoice</title>
    <link rel="stylesheet" href="assets/css/mobile-base.css">
</head>

<body>
    <header class="mobile-header">
        <button class="back-btn" onclick="navigateTo('dashboard.php')">‹</button>
        <span class="header-title">Settings</span>
        <button class="menu-btn" onclick="toggleMenu()">☰</button>
    </header>

    <main class="page-container">
        <div class="content-wrapper">

            <?php if ($error): ?>
                <div class="message message-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="message message-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="POST" id="settingsForm">
                <!-- Clinic Information -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">🏥 Clinic Information</h3>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Clinic Name *</label>
                        <input type="text" name="clinic_name" class="form-input"
                            value="<?= htmlspecialchars($settings['clinic_name']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Address</label>
                        <textarea name="clinic_address" class="form-textarea"
                            placeholder="Complete clinic address"><?= htmlspecialchars($settings['clinic_address']) ?></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Phone *</label>
                            <input type="tel" name="clinic_phone" class="form-input"
                                value="<?= htmlspecialchars($settings['clinic_phone']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" name="clinic_email" class="form-input"
                                value="<?= htmlspecialchars($settings['clinic_email']) ?>">
                        </div>
                    </div>
                </div>

                <!-- Invoice Settings -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">📄 Invoice Settings</h3>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Invoice Prefix</label>
                            <input type="text" name="invoice_prefix" class="form-input"
                                value="<?= htmlspecialchars($settings['invoice_prefix']) ?>" placeholder="INV">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Next Invoice Number</label>
                            <input type="number" name="next_invoice_number" class="form-input"
                                value="<?= htmlspecialchars($settings['next_invoice_number']) ?>" min="1" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Default Tax Rate (%)</label>
                            <input type="number" name="tax_rate" class="form-input"
                                value="<?= htmlspecialchars($settings['tax_rate']) ?>" step="0.01" min="0" max="50">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Currency</label>
                            <select name="currency" class="form-select">
                                <option value="INR" <?= $settings['currency'] === 'INR' ? 'selected' : '' ?>>INR (₹)</option>
                                <option value="USD" <?= $settings['currency'] === 'USD' ? 'selected' : '' ?>>USD ($)</option>
                                <option value="EUR" <?= $settings['currency'] === 'EUR' ? 'selected' : '' ?>>EUR (€)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- System Actions -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">🔧 System Actions</h3>
                    </div>

                    <div class="action-grid">
                        <a href="backup.php" class="action-btn">
                            <span class="action-icon">💾</span>
                            <span class="action-text">Backup Data</span>
                        </a>
                        <a href="test-emails.php" class="action-btn">
                            <span class="action-icon">📧</span>
                            <span class="action-text">Test Emails</span>
                        </a>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" id="saveBtn" data-original-text="💾 Save Settings">
                    💾 Save Settings
                </button>
            </form>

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
        // Form validation and submission
        document.getElementById('settingsForm').addEventListener('submit', function(e) {
            const saveBtn = document.getElementById('saveBtn');
            const originalText = saveBtn.getAttribute('data-original-text');

            if (!validateForm('settingsForm')) {
                e.preventDefault();
                showMessage('error', 'Please fill in all required fields correctly.');
                return;
            }

            // Show loading state
            saveBtn.innerHTML = '<div class="spinner"></div>Saving...';
            saveBtn.disabled = true;

            // Re-enable after form submission (fallback)
            setTimeout(() => {
                saveBtn.innerHTML = originalText;
                saveBtn.disabled = false;
            }, 5000);
        });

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