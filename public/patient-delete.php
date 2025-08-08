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
$patientId = (int)($input['id'] ?? 0);

if (!$patientId) {
    echo json_encode(['success' => false, 'error' => 'Invalid patient ID']);
    exit;
}

try {
    // Check if patient exists
    $patient = DB::find('patients', $patientId);
    if (!$patient) {
        echo json_encode(['success' => false, 'error' => 'Patient not found']);
        exit;
    }

    // Check if patient has any invoices
    $invoiceCount = DB::countWhere('invoices', ['patient_id' => $patientId]);
    if ($invoiceCount > 0) {
        echo json_encode([
            'success' => false,
            'error' => "Cannot delete patient. They have {$invoiceCount} invoice(s) in the system. Please delete or reassign invoices first."
        ]);
        exit;
    }

    // Delete the patient
    $deleted = DB::delete('patients', $patientId);

    if ($deleted) {
        echo json_encode(['success' => true, 'message' => 'Patient deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to delete patient']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
