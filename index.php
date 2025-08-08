<?php

/**
 * Main Entry Point for Dr. Vishva Invoice System
 * URL: http://localhost/vishva/index.php (or just http://localhost/vishva/)
 */

require_once __DIR__ . '/core/auth.php';

// Check user authentication status and redirect accordingly
if (isLoggedIn()) {
    // User is authenticated - redirect to dashboard
    header('Location: public/dashboard.php');
    exit;
} else {
    // User is not authenticated - redirect to login
    header('Location: web/login.php');
    exit;
}
