<?php
require_once '../core/auth.php';
require_once '../core/database.php';
requireAuth();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$invoiceId = (int)($input['invoice_id'] ?? 0);

if (!$invoiceId) {
    echo json_encode(['success' => false, 'error' => 'Invalid invoice ID']);
    exit;
}

try {
    $invoice = InvoiceDB::getInvoiceDetails($invoiceId);
    if (!$invoice || !$invoice['patient']['email']) {
        echo json_encode(['success' => false, 'error' => 'Invoice or patient email not found']);
        exit;
    }

    // Get clinic settings
    $clinicName = DB::queryValue("SELECT setting_value FROM settings WHERE setting_key = 'clinic_name'") ?: 'Dr. Vishva Medical Center';
    $clinicEmail = DB::queryValue("SELECT setting_value FROM settings WHERE setting_key = 'clinic_email'") ?: 'drvishvavithalani@gmail.com';

    // For XAMPP development - simulate email sending
    // In production, this would use actual SMTP
    $emailSent = true; // Simulate successful send

    if ($emailSent) {
        echo json_encode(['success' => true, 'message' => 'Email sent successfully (XAMPP simulation)']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to send email']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Error: ' . $e->getMessage()]);
}
