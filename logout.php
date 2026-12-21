<?php
require_once dirname(__DIR__) . '/config/config.php';

// Log the logout action before session destruction
if (isset($_SESSION['username'])) {
    logMessage('INFO', "User logged out: " . $_SESSION['username']);
}

// 1. Unset all session variables
$_SESSION = [];

// 2. Destroy session cookie on client side
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// 3. Destroy session on server side
session_destroy();

// 4. Redirect to login page
header("Location: " . BASE_URL . "auth/login.php");
exit();
