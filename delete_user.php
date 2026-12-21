<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

// Access control: strictly require Admin role
requireRoles(['Superadmin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Verify CSRF
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($csrf_token)) {
        $_SESSION['error_msg'] = 'Security verification failed. Invalid CSRF token.';
        header("Location: users.php");
        exit();
    }
    
    $user_id = intval($_POST['id'] ?? 0);
    
    // Safety check: Prevent self-deletion
    if ($user_id === intval($_SESSION['user_id'])) {
        $_SESSION['error_msg'] = 'You cannot delete your own logged-in admin account.';
        header("Location: users.php");
        exit();
    }
    
    if ($user_id <= 0) {
        $_SESSION['error_msg'] = 'Invalid user ID.';
        header("Location: users.php");
        exit();
    }
    
    try {
        $db = Database::getInstance()->getConnection();
        
        // Fetch user info to log username
        $u_stmt = $db->prepare("SELECT username FROM users WHERE id = :id LIMIT 1");
        $u_stmt->execute([':id' => $user_id]);
        $user = $u_stmt->fetch();
        
        if ($user) {
            $stmt = $db->prepare("DELETE FROM users WHERE id = :id");
            $stmt->execute([':id' => $user_id]);
            
            logMessage('INFO', "User '{$user['username']}' (ID: $user_id) deleted by " . $_SESSION['username']);
            $_SESSION['success_msg'] = "User '{$user['username']}' deleted successfully.";
        } else {
            $_SESSION['error_msg'] = 'User not found.';
        }
    } catch (PDOException $e) {
        logMessage('ERROR', "Error deleting user ID $user_id: " . $e->getMessage());
        // Handle integrity constraint violations (user has sales or movements)
        if ($e->getCode() == '23000') {
            $_SESSION['error_msg'] = 'Cannot delete this user because they have recorded active sales history, bills, or stock movements. Please set their status to "Inactive" instead.';
        } else {
            $_SESSION['error_msg'] = 'A database error occurred. Failed to delete user.';
        }
    }
} else {
    $_SESSION['error_msg'] = 'Invalid request method.';
}

header("Location: users.php");
exit();
