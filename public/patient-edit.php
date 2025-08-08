<?php
require_once '../core/auth.php';
require_once '../core/database.php';
requireAuth();

$patientId = (int)($_GET['id'] ?? 0);
if (!$patientId) {
    header('Location: patients.php');
    exit;
}

$patient = DB::find('patients', $patientId);
if (!$patient) {
    header('Location: patients.php');
    exit;
}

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

    if (!$name || !$phone) {
        $error = 'Name and phone number are required.';
    } else {
        // Check if phone already exists for other patients
        $existing = DB::queryFirst("SELECT id FROM patients WHERE phone = ? AND id != ?", [$phone, $patientId]);
        if ($existing) {
            $error = 'A patient with this phone number already exists.';
        } else {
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

            $updated = DB::update('patients', $patientId, $patientData);
            if ($updated) {
                $success = 'Patient updated successfully!';
                $patient = array_merge($patient, $patientData);
                header("refresh:2;url=patient-view.php?id=$patientId");
            } else {
                $error = 'Failed to update patient. Please try again.';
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
    <title>Edit Patient - Dr Vishva Invoice</title>
    <link rel="stylesheet" href="assets/css/mobile-base.css">
</head>

<body>
    <header class="mobile-header">
        <button class="back-btn" onclick="goBack()">‹</button>
        <span class="header-title">Edit Patient</span>
        <div></div>
    </header>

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
                    <h3 class="card-title">Edit Patient Information</h3>
                    <p class="card-subtitle">Patient ID: #<?= $patient['id'] ?></p>
                </div>

                <div class="form-group">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="name" class="form-input"
                        value="<?= htmlspecialchars($patient['name']) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Phone Number *</label>
                    <input type="tel" name="phone" class="form-input"
                        value="<?= htmlspecialchars($patient['phone']) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-input"
                        value="<?= htmlspecialchars($patient['email'] ?? '') ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Age</label>
                        <input type="number" name="age" class="form-input"
                            value="<?= htmlspecialchars($patient['age'] ?? '') ?>" min="1" max="120">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Gender</label>
                        <select name="gender" class="form-select">
                            <option value="">Select Gender</option>
                            <option value="Male" <?= ($patient['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
                            <option value="Female" <?= ($patient['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                            <option value="Other" <?= ($patient['gender'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Address</label>
                    <textarea name="address" class="form-textarea"><?= htmlspecialchars($patient['address'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Medical History</label>
                    <textarea name="medical_history" class="form-textarea"><?= htmlspecialchars($patient['medical_history'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Allergies</label>
                    <textarea name="allergies" class="form-textarea"><?= htmlspecialchars($patient['allergies'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Additional Notes</label>
                    <textarea name="notes" class="form-textarea"><?= htmlspecialchars($patient['notes'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    Update Patient
                </button>
            </form>

        </div>
    </main>

    <script src="assets/js/mobile-base.js"></script>
    <script>
        function goBack() {
            window.location.href = 'patient-view.php?id=<?= $patient['id'] ?>';
        }
    </script>
</body>

</html>