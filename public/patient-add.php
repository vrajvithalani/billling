<?php
require_once '../core/auth.php';
require_once '../core/database.php';
requireAuth();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $age = trim($_POST['age'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $medical_history = trim($_POST['medical_history'] ?? '');
    $allergies = trim($_POST['allergies'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    // Validation
    if (!$name || !$phone) {
        $error = 'Name and phone number are required.';
    } else {
        // Check if phone already exists
        $existing = DB::getFirst('patients', ['phone' => $phone]);
        if ($existing) {
            $error = 'A patient with this phone number already exists.';
        } else {
            // Insert new patient
            $patientData = [
                'name' => $name,
                'phone' => $phone,
                'email' => $email ?: null,
                'age' => $age ? (int)$age : null,
                'gender' => $gender ?: null,
                'address' => $address ?: null,
                'medical_history' => $medical_history ?: null,
                'allergies' => $allergies ?: null,
                'notes' => $notes ?: null
            ];

            $patientId = DB::insert('patients', $patientData);
            if ($patientId) {
                $success = 'Patient added successfully!';
                // Redirect after 2 seconds
                header("refresh:2;url=patient-view.php?id=$patientId");
            } else {
                $error = 'Failed to add patient. Please try again.';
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
    <title>Add Patient - Dr Vishva Invoice</title>
    <link rel="stylesheet" href="assets/css/mobile-base.css">
</head>

<body>
    <!-- Mobile Header -->
    <header class="mobile-header">
        <button class="back-btn" onclick="goBack()">‹</button>
        <span class="header-title">Add Patient</span>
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

            <form method="POST" id="patientForm" class="card">
                <div class="card-header">
                    <h3 class="card-title">Patient Information</h3>
                </div>

                <div class="form-group">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="name" class="form-input"
                        placeholder="Enter patient's full name"
                        value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Phone Number *</label>
                    <input type="tel" name="phone" class="form-input"
                        placeholder="Enter phone number"
                        value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-input"
                        placeholder="Enter email address"
                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Age</label>
                        <input type="number" name="age" class="form-input"
                            placeholder="Age" min="1" max="120"
                            value="<?= htmlspecialchars($_POST['age'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Gender</label>
                        <select name="gender" class="form-select">
                            <option value="">Select Gender</option>
                            <option value="Male" <?= ($_POST['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
                            <option value="Female" <?= ($_POST['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                            <option value="Other" <?= ($_POST['gender'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Address</label>
                    <textarea name="address" class="form-textarea"
                        placeholder="Enter complete address"><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Medical History</label>
                    <textarea name="medical_history" class="form-textarea"
                        placeholder="Previous treatments, surgeries, chronic conditions..."><?= htmlspecialchars($_POST['medical_history'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Allergies</label>
                    <textarea name="allergies" class="form-textarea"
                        placeholder="Drug allergies, food allergies, etc..."><?= htmlspecialchars($_POST['allergies'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Additional Notes</label>
                    <textarea name="notes" class="form-textarea"
                        placeholder="Any additional notes about the patient..."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary" data-original-text="Add Patient">
                    Add Patient
                </button>
            </form>

        </div>
    </main>

    <script src="assets/js/mobile-base.js"></script>
    <script>
        // Form validation
        document.getElementById('patientForm').addEventListener('submit', function(e) {
            if (!validateForm('patientForm')) {
                e.preventDefault();
                showMessage('error', 'Please fill in all required fields.');
            }
        });
    </script>
</body>

</html>