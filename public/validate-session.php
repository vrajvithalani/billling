<?php
require_once '../core/auth.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$response = ['valid' => isLoggedIn()];

if (!$response['valid']) {
    http_response_code(401);
}

echo json_encode($response);
