<?php
require_once dirname(__DIR__) . '/config/config.php';

if (isset($_SESSION['super_admin_username'])) {
    logMessage('INFO', "Super Admin logged out: " . $_SESSION['super_admin_username']);
}

$_SESSION = [];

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

session_destroy();

header("Location: " . BASE_URL . "super-admin/login.php");
exit();
