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
$serviceId = (int)($input['id'] ?? 0);

if (!$serviceId) {
    echo json_encode(['success' => false, 'error' => 'Invalid service ID']);
    exit;
}

// Check if service exists
$service = DB::find('services', $serviceId);
if (!$service) {
    echo json_encode(['success' => false, 'error' => 'Service not found']);
    exit;
}

// Check if service is used in any invoices
$usageCount = DB::queryValue("SELECT COUNT(*) FROM invoice_items WHERE service_id = ?", [$serviceId]);
if ($usageCount > 0) {
    echo json_encode(['success' => false, 'error' => 'Cannot delete service that has been used in invoices']);
    exit;
}

// Soft delete the service (set is_active to 0)
$deleted = DB::update('services', $serviceId, ['is_active' => 0]);

if ($deleted) {
    echo json_encode(['success' => true, 'message' => 'Service deleted successfully']);
} else {
    echo json_encode(['success' => false, 'error' => 'Failed to delete service']);
}
