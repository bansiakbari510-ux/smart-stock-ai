<?php
// Prevent direct access
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit("Direct access forbidden.");
}

// Ensure config has been loaded to access BASE_URL
if (!defined('BASE_URL')) {
    require_once dirname(__DIR__) . '/config/config.php';
}

/**
 * Enforce that the user is logged in.
 * If not, redirect to the login page.
 */
function requireLogin() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['username'])) {
        // Clear any half-formed session to be safe
        session_unset();
        session_destroy();
        
        // Redirect to login page
        header("Location: " . BASE_URL . "auth/login.php");
        exit();
    }
}

/**
 * Enforce that the logged-in user has one of the allowed roles.
 * If not, show an HTTP 403 Forbidden error or redirect.
 * 
 * @param array $allowedRoles Array of roles like ['Admin', 'Manager']
 */
function requireRoles(array $allowedRoles) {
    requireLogin();
    
    $userRole = $_SESSION['user_role'] ?? '';

    // Allow Superadmin full access everywhere
    if ($userRole === 'Superadmin') {
        return;
    }
    
    if (!in_array($userRole, $allowedRoles)) {
        // ... rest of 403 HTML page ...
        // ... rest of 403 HTML code remains the same ...        // Include access denied UI directly or output message
        echo "<!DOCTYPE html>
        <html>
        <head>
            <title>Access Denied</title>
            <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
            <style>
                body { background-color: #12141c; color: #fff; height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Inter', sans-serif; }
                .card { background: rgba(255, 255, 255, 0.05); border: 1px rgba(255,255,255,0.1) solid; backdrop-filter: blur(10px); }
            </style>
        </head>
        <body>
            <div class='container text-center'>
                <div class='card p-5 max-width-md mx-auto'>
                    <h1 class='text-danger mb-4'>403 - Access Denied</h1>
                    <p class='lead mb-4'>You do not have the required permissions to access this page.</p>
                    <p class='text-muted mb-4'>Required: " . implode(', ', $allowedRoles) . " | Your Role: " . ($userRole ?: 'None') . "</p>
                    <a href='" . BASE_URL . "dashboard.php' class='btn btn-outline-light'>Back to Dashboard</a>
                </div>
            </div>
        </body>
        </html>";
        exit();
    }
}
/**
 * Check if the user is an Admin or Superadmin
 */
function isAdmin() {
    return (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'Superadmin');
}

/**
 * Check if the user is a Manager, Admin, or Superadmin
 */
function isManager() {
    return (isset($_SESSION['user_role']) && in_array($_SESSION['user_role'], ['Admin', 'Superadmin', 'Manager']));
}