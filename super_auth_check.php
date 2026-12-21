<?php
// Prevent direct access
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit("Direct access forbidden.");
}

if (!defined('BASE_URL')) {
    require_once dirname(__DIR__) . '/config/config.php';
}

/**
 * Enforce that the Super Admin is logged in.
 * If not, redirect to the Super Admin login page.
 */
function requireSuperLogin() {
    if (!isset($_SESSION['super_admin_id']) || !isset($_SESSION['super_admin_username'])) {
        // Clear any half-formed session to be safe
        session_unset();
        session_destroy();
        
        // Redirect to Super Admin login page
        header("Location: " . BASE_URL . "super-admin/login.php");
        exit();
    }
}
