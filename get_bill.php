<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce login
requireLogin();

header('Content-Type: application/json');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid Bill ID.']);
    exit();
}

try {
    $db = Database::getInstance()->getConnection();
    
    // Fetch bill details
    $bill_stmt = $db->prepare("SELECT b.*, u.username as creator_name 
                               FROM bills b 
                               LEFT JOIN users u ON b.created_by = u.id 
                               WHERE b.id = :id LIMIT 1");
    $bill_stmt->execute([':id' => $id]);
    $bill = $bill_stmt->fetch();
    
    if (!$bill) {
        echo json_encode(['status' => 'error', 'message' => 'Bill not found.']);
        exit();
    }
    
    // Fetch items
    $items_stmt = $db->prepare("SELECT sh.*, p.name as product_name, p.sku 
                                FROM sales_history sh 
                                JOIN products p ON sh.product_id = p.id 
                                WHERE sh.bill_id = :bill_id");
    $items_stmt->execute([':bill_id' => $id]);
    $items = $items_stmt->fetchAll();
    
    echo json_encode([
        'status' => 'success',
        'bill' => $bill,
        'items' => $items
    ]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
