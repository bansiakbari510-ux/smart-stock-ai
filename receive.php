<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce role permission: Only Admin/Manager can process PO status
requireRoles(['Admin', 'Manager']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Verify CSRF Token
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($csrf_token)) {
        $_SESSION['error_msg'] = 'Security verification failed. Invalid token.';
        header("Location: index.php");
        exit();
    }
    
    $po_id = intval($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    
    if ($po_id <= 0 || !in_array($action, ['receive', 'cancel'])) {
        $_SESSION['error_msg'] = 'Invalid request parameters.';
        header("Location: index.php");
        exit();
    }
    
    try {
        $db = Database::getInstance()->getConnection();
        
        // 2. Fetch PO and verify status is 'Pending'
        $po_stmt = $db->prepare("SELECT * FROM purchase_orders WHERE id = :id LIMIT 1");
        $po_stmt->execute([':id' => $po_id]);
        $po = $po_stmt->fetch();
        
        if (!$po) {
            $_SESSION['error_msg'] = 'Purchase Order not found.';
            header("Location: index.php");
            exit();
        }
        
        if ($po['status'] !== 'Pending') {
            $_SESSION['error_msg'] = 'This Purchase Order has already been processed.';
            header("Location: index.php");
            exit();
        }
        
        if ($action === 'receive') {
            // Start Transaction to guarantee atomicity of updates!
            $db->beginTransaction();
            
            // A. Update PO status & received timestamp
            $up_po = $db->prepare("UPDATE purchase_orders SET status = 'Received', received_at = CURRENT_TIMESTAMP WHERE id = :id");
            $up_po->execute([':id' => $po_id]);
            
            // B. Fetch PO items
            $items_stmt = $db->prepare("SELECT * FROM purchase_order_items WHERE purchase_order_id = :po_id");
            $items_stmt->execute([':po_id' => $po_id]);
            $items = $items_stmt->fetchAll();
            
            // C. Loop through items, update received qty, increment product stock, and log movement
            $up_poi = $db->prepare("UPDATE purchase_order_items SET received_qty = ordered_qty WHERE id = :id");
            $up_stock = $db->prepare("UPDATE products SET quantity = quantity + :qty WHERE id = :prod_id");
            $log_movement = $db->prepare("INSERT INTO stock_movements (product_id, type, quantity, reference_id, reason, created_by) 
                                           VALUES (:prod_id, 'Stock In', :qty, :ref_id, :reason, :user_id)");
                                           
            foreach ($items as $item) {
                // Update PO item received quantity
                $up_poi->execute([':id' => $item['id']]);
                
                // Increment product stock
                $up_stock->execute([
                    ':qty'     => $item['ordered_qty'],
                    ':prod_id' => $item['product_id']
                ]);
                
                // Log Stock In movement
                $log_movement->execute([
                    ':prod_id' => $item['product_id'],
                    ':qty'     => $item['ordered_qty'],
                    ':ref_id'  => $po_id,
                    ':reason'  => "Received Purchase Order " . $po['po_number'],
                    ':user_id' => $_SESSION['user_id']
                ]);
            }
            
            $db->commit();
            
            logMessage('INFO', "Purchase Order '{$po['po_number']}' received and stock updated by " . $_SESSION['username']);
            $_SESSION['success_msg'] = "Purchase Order '{$po['po_number']}' items successfully received into inventory.";
            
        } elseif ($action === 'cancel') {
            // Cancel PO simply sets status to Cancelled
            $up_po = $db->prepare("UPDATE purchase_orders SET status = 'Cancelled' WHERE id = :id");
            $up_po->execute([':id' => $po_id]);
            
            logMessage('INFO', "Purchase Order '{$po['po_number']}' cancelled by " . $_SESSION['username']);
            $_SESSION['success_msg'] = "Purchase Order '{$po['po_number']}' cancelled.";
        }
        
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        logMessage('ERROR', "Failed processing PO ID $po_id: " . $e->getMessage());
        $_SESSION['error_msg'] = 'A database error occurred. Failed to process order.';
    }
} else {
    $_SESSION['error_msg'] = 'Invalid request method.';
}

header("Location: index.php");
exit();
?>
