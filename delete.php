<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce login
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['error_msg'] = 'Security verification failed. Invalid token.';
        header("Location: index.php");
        exit();
    }

    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    if ($id <= 0) {
        $_SESSION['error_msg'] = 'Invalid invoice ID.';
        header("Location: index.php");
        exit();
    }

    try {
        $db = Database::getInstance()->getConnection();

        // 1. Fetch bill details
        $bill_stmt = $db->prepare("SELECT bill_number FROM bills WHERE id = :id LIMIT 1");
        $bill_stmt->execute([':id' => $id]);
        $bill_num = $bill_stmt->fetchColumn();

        if (!$bill_num) {
            $_SESSION['error_msg'] = 'Bill record not found.';
            header("Location: index.php");
            exit();
        }

        // Start transaction
        $db->beginTransaction();

        // 2. Fetch all sales history items for this bill
        $items_stmt = $db->prepare("SELECT id, product_id, quantity FROM sales_history WHERE bill_id = :bill_id");
        $items_stmt->execute([':bill_id' => $id]);
        $items = $items_stmt->fetchAll();

        foreach ($items as $item) {
            $product_id = intval($item['product_id']);
            $quantity = intval($item['quantity']);

            // 3. Lock product row to prevent race conditions
            $lock_stmt = $db->prepare("SELECT name, quantity FROM products WHERE id = :id FOR UPDATE");
            $lock_stmt->execute([':id' => $product_id]);
            $product = $lock_stmt->fetch();

            if ($product) {
                // 4. Restore product quantity
                $p_update = $db->prepare("UPDATE products SET quantity = quantity + :qty WHERE id = :id");
                $p_update->execute([
                    ':qty' => $quantity,
                    ':id'  => $product_id
                ]);

                // 5. Log Stock Movement (Stock In / Adjustment)
                $m_stmt = $db->prepare("INSERT INTO stock_movements (product_id, type, quantity, reference_id, reason, created_by) 
                                        VALUES (:product_id, 'Stock In', :qty, :ref_id, :reason, :user_id)");
                $m_stmt->execute([
                    ':product_id' => $product_id,
                    ':qty'        => $quantity,
                    ':ref_id'     => $item['id'],
                    ':reason'     => "Returned stock due to deletion of Bill: $bill_num",
                    ':user_id'    => $_SESSION['user_id']
                ]);
            }
        }

        // 6. Delete bill (Cascade will delete items in sales_history, but just in case, let's delete them)
        $sh_delete = $db->prepare("DELETE FROM sales_history WHERE bill_id = :bill_id");
        $sh_delete->execute([':bill_id' => $id]);

        $bill_delete = $db->prepare("DELETE FROM bills WHERE id = :id");
        $bill_delete->execute([':id' => $id]);

        $db->commit();

        // Clear forecasting cache
        define('CACHE_FILE', ROOT_PATH . 'ai/forecast_cache.json');
        if (file_exists(CACHE_FILE)) {
            unlink(CACHE_FILE);
        }

        logMessage('INFO', "Deleted bill $bill_num (ID $id): returned items to inventory by " . $_SESSION['username']);
        $_SESSION['success_msg'] = "Bill $bill_num deleted and associated items returned to stock.";

    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        logMessage('ERROR', "Transaction failed deleting bill: " . $e->getMessage());
        $_SESSION['error_msg'] = 'Database error occurred. Failed to delete invoice.';
    }
}

header("Location: index.php");
exit();
