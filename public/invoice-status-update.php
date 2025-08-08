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
$newStatus = trim($input['status'] ?? '');

if (!$invoiceId || !$newStatus) {
    echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
    exit;
}

// Validate status
$validStatuses = ['Pending', 'Paid', 'Overdue', 'Partially Paid'];
if (!in_array($newStatus, $validStatuses)) {
    echo json_encode(['success' => false, 'error' => 'Invalid status']);
    exit;
}

try {
    // Update invoice status
    $updated = DB::update('invoices', $invoiceId, ['payment_status' => $newStatus]);

    if ($updated) {
        echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to update status']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
