<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce role permission: Only Admin/Manager can delete products
requireRoles(['Admin', 'Manager']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Verify CSRF Token
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($csrf_token)) {
        $_SESSION['error_msg'] = 'Security verification failed. Invalid token.';
        header("Location: index.php");
        exit();
    }
    
    $product_id = intval($_POST['id'] ?? 0);
    
    if ($product_id <= 0) {
        $_SESSION['error_msg'] = 'Invalid product ID.';
        header("Location: index.php");
        exit();
    }
    
    try {
        $db = Database::getInstance()->getConnection();
        
        // Fetch product info to log name
        $p_stmt = $db->prepare("SELECT name, sku FROM products WHERE id = :id LIMIT 1");
        $p_stmt->execute([':id' => $product_id]);
        $product = $p_stmt->fetch();
        
        if ($product) {
            // Delete product (on delete cascade handles stock_movements and sales_history, but RESTRICT is on categories and suppliers)
            $stmt = $db->prepare("DELETE FROM products WHERE id = :id");
            $stmt->execute([':id' => $product_id]);
            
            logMessage('INFO', "Product '{$product['name']}' (SKU: {$product['sku']}) deleted by " . $_SESSION['username']);
            $_SESSION['success_msg'] = 'Product deleted successfully.';
        } else {
            $_SESSION['error_msg'] = 'Product not found.';
        }
    } catch (PDOException $e) {
        logMessage('ERROR', "Error deleting product ID $product_id: " . $e->getMessage());
        // Check if constraint violation
        if ($e->getCode() == '23000') {
            $_SESSION['error_msg'] = 'Cannot delete product. It is referenced in active Purchase Orders or Sales History.';
        } else {
            $_SESSION['error_msg'] = 'A database error occurred. Failed to delete product.';
        }
    }
} else {
    $_SESSION['error_msg'] = 'Invalid request method.';
}

header("Location: index.php");
exit();
