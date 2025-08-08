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

$error = '';
$success = '';

// Get existing categories for dropdown
$existingCategories = DB::query("SELECT DISTINCT category FROM services WHERE category IS NOT NULL ORDER BY category");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $newCategory = trim($_POST['new_category'] ?? '');

    // Use new category if provided, otherwise use selected category
    $finalCategory = $newCategory ?: $category;

    // Validation
    if (!$name || !$price) {
        $error = 'Service name and price are required.';
    } elseif (!is_numeric($price) || $price < 0) {
        $error = 'Please enter a valid price.';
    } else {
        // Check if service name already exists (excluding current service)
        $existing = DB::queryFirst("SELECT id FROM services WHERE name = ? AND id != ? AND is_active = 1", [$name, $serviceId]);
        if ($existing) {
            $error = 'A service with this name already exists.';
        } else {
            // Update service
            $serviceData = [
                'name' => $name,
                'description' => $description ?: null,
                'price' => (float)$price,
                'category' => $finalCategory ?: null
            ];

            $updated = DB::update('services', $serviceId, $serviceData);
            if ($updated) {
                $success = 'Service updated successfully!';
                // Refresh service data
                $service = DB::find('services', $serviceId);
                // Redirect after 2 seconds
                header("refresh:2;url=service-view.php?id=$serviceId");
            } else {
                $error = 'Failed to update service. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Edit Service - Dr Vishva Invoice</title>
    <link rel="stylesheet" href="assets/css/mobile-base.css">
</head>

<body>
    <!-- Mobile Header -->
    <header class="mobile-header">
        <button class="back-btn" onclick="goBack()">‹</button>
        <span class="header-title">Edit Service</span>
        <div></div>
    </header>

    <!-- Main Content -->
    <main class="page-container">
        <div class="content-wrapper">

            <?php if ($error): ?>
                <div class="message message-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="message message-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="POST" id="serviceForm" class="card">
                <div class="card-header">
                    <h3 class="card-title">Edit Service Information</h3>
                    <p class="card-subtitle">Service ID: #<?= $service['id'] ?></p>
                </div>

                <div class="form-group">
                    <label class="form-label">Service Name *</label>
                    <input type="text" name="name" class="form-input"
                        placeholder="e.g., General Consultation, Dental Checkup"
                        value="<?= htmlspecialchars($_POST['name'] ?? $service['name']) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-textarea"
                        placeholder="Brief description of the service..."><?= htmlspecialchars($_POST['description'] ?? $service['description'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Price (₹) *</label>
                    <input type="number" name="price" class="form-input"
                        placeholder="0.00" step="0.01" min="0"
                        value="<?= htmlspecialchars($_POST['price'] ?? $service['price']) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Category</label>
                    <select name="category" id="categorySelect" class="form-select" onchange="toggleNewCategory()">
                        <option value="">Select Category</option>
                        <?php foreach ($existingCategories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat['category']) ?>"
                                <?= ($_POST['category'] ?? $service['category']) === $cat['category'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['category']) ?>
                            </option>
                        <?php endforeach; ?>
                        <option value="new">+ Add New Category</option>
                    </select>
                </div>

                <div class="form-group hidden" id="newCategoryGroup">
                    <label class="form-label">New Category Name</label>
                    <input type="text" name="new_category" id="newCategoryInput" class="form-input"
                        placeholder="Enter new category name"
                        value="<?= htmlspecialchars($_POST['new_category'] ?? '') ?>">
                </div>

                <button type="submit" class="btn btn-primary" data-original-text="Update Service">
                    Update Service
                </button>
            </form>

        </div>
    </main>

    <script src="assets/js/mobile-base.js"></script>
    <script>
        function toggleNewCategory() {
            const select = document.getElementById('categorySelect');
            const newCategoryGroup = document.getElementById('newCategoryGroup');
            const newCategoryInput = document.getElementById('newCategoryInput');

            if (select.value === 'new') {
                newCategoryGroup.classList.remove('hidden');
                newCategoryInput.focus();
            } else {
                newCategoryGroup.classList.add('hidden');
                newCategoryInput.value = '';
            }
        }

        // Form validation
        document.getElementById('serviceForm').addEventListener('submit', function(e) {
            const categorySelect = document.getElementById('categorySelect');
            const newCategoryInput = document.getElementById('newCategoryInput');

            if (categorySelect.value === 'new' && !newCategoryInput.value.trim()) {
                e.preventDefault();
                showMessage('error', 'Please enter a new category name or select an existing one.');
                return;
            }

            if (!validateForm('serviceForm')) {
                e.preventDefault();
                showMessage('error', 'Please fill in all required fields.');
            }
        });

        // Initialize category toggle if new category was selected
        <?php if (($_POST['category'] ?? '') === 'new'): ?>
            document.addEventListener('DOMContentLoaded', function() {
                document.getElementById('categorySelect').value = 'new';
                toggleNewCategory();
            });
        <?php endif; ?>
    </script>
</body>

</html>