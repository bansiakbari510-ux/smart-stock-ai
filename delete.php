<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce role permission: Only Admin/Manager can delete suppliers
requireRoles(['Admin', 'Manager']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Verify CSRF Token
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($csrf_token)) {
        $_SESSION['error_msg'] = 'Security verification failed. Invalid token.';
        header("Location: index.php");
        exit();
    }
    
    $supplier_id = intval($_POST['id'] ?? 0);
    
    if ($supplier_id <= 0) {
        $_SESSION['error_msg'] = 'Invalid supplier ID.';
        header("Location: index.php");
        exit();
    }
    
    try {
        $db = Database::getInstance()->getConnection();
        
        // Fetch supplier info to log name
        $s_stmt = $db->prepare("SELECT name FROM suppliers WHERE id = :id LIMIT 1");
        $s_stmt->execute([':id' => $supplier_id]);
        $supplier = $s_stmt->fetch();
        
        if ($supplier) {
            // Attempt delete. Foreign key is set to RESTRICT, so if there are products, this will fail.
            $stmt = $db->prepare("DELETE FROM suppliers WHERE id = :id");
            $stmt->execute([':id' => $supplier_id]);
            
            logMessage('INFO', "Supplier '{$supplier['name']}' deleted by " . $_SESSION['username']);
            $_SESSION['success_msg'] = 'Supplier deleted successfully.';
        } else {
            $_SESSION['error_msg'] = 'Supplier not found.';
        }
    } catch (PDOException $e) {
        logMessage('ERROR', "Error deleting supplier ID $supplier_id: " . $e->getMessage());
        // Check if constraint violation (SQLSTATE 23000)
        if ($e->getCode() == '23000') {
            $_SESSION['error_msg'] = 'Cannot delete supplier. There are active products supplied by this supplier.';
        } else {
            $_SESSION['error_msg'] = 'A database error occurred. Failed to delete supplier.';
        }
    }
} else {
    $_SESSION['error_msg'] = 'Invalid request method.';
}

header("Location: index.php");
exit();
