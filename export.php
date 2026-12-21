<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce role permission: Only Admin/Manager can export reports
requireRoles(['Admin', 'Manager']);

$report_type = $_GET['report_type'] ?? 'inventory';
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

$db = Database::getInstance()->getConnection();

try {
    // 1. Compile report query and headers
    $filename = "";
    $headers = [];
    $rows = [];
    
    if ($report_type === 'inventory') {
        $filename = "inventory_valuation_" . date('Ymd') . ".csv";
        $headers = ['SKU', 'Product Name', 'Category', 'Unit Price (₹)', 'Stock Quantity', 'Asset Valuation (₹)'];
        
        $q = "SELECT p.sku, p.name, c.name as category_name, p.unit_price, p.quantity, (p.quantity * p.unit_price) as valuation 
              FROM products p
              JOIN categories c ON p.category_id = c.id
              ORDER BY valuation DESC";
        $data = $db->query($q)->fetchAll();
        
        foreach ($data as $r) {
            $rows[] = [$r['sku'], $r['name'], $r['category_name'], $r['unit_price'], $r['quantity'], $r['valuation']];
        }
        
    } elseif ($report_type === 'supplier') {
        $filename = "supplier_purchases_" . date('Ymd') . ".csv";
        $headers = ['Supplier Name', 'Contact Person', 'Received Orders Count', 'Total Spent (₹)'];
        
        $q = "SELECT s.name, s.contact_name, COUNT(po.id) as total_orders, SUM(po.total_amount) as total_spent 
              FROM suppliers s
              LEFT JOIN purchase_orders po ON s.id = po.supplier_id AND po.status = 'Received'
              GROUP BY s.id
              ORDER BY total_spent DESC";
        $data = $db->query($q)->fetchAll();
        
        foreach ($data as $r) {
            $rows[] = [$r['name'], $r['contact_name'], $r['total_orders'], $r['total_spent'] ?: '0.00'];
        }
        
    } elseif ($report_type === 'purchases') {
        $filename = "purchase_orders_log_" . date('Ymd') . ".csv";
        $headers = ['PO Number', 'Supplier', 'Created Date', 'Status', 'Received Date', 'Total Amount (₹)'];
        
        $q = "SELECT po.po_number, s.name as supplier_name, po.created_at, po.status, po.received_at, po.total_amount 
              FROM purchase_orders po
              JOIN suppliers s ON po.supplier_id = s.id
              WHERE DATE(po.created_at) BETWEEN :start AND :end
              ORDER BY po.created_at DESC";
        $stmt = $db->prepare($q);
        $stmt->execute([':start' => $start_date, ':end' => $end_date]);
        $data = $stmt->fetchAll();
        
        foreach ($data as $r) {
            $rows[] = [$r['po_number'], $r['supplier_name'], $r['created_at'], $r['status'], $r['received_at'] ?: 'N/A', $r['total_amount']];
        }
        
    } elseif ($report_type === 'low_stock') {
        $filename = "low_stock_alerts_" . date('Ymd') . ".csv";
        $headers = ['SKU', 'Product Name', 'Supplier', 'Current Stock', 'Min Stock Threshold', 'Deficit'];
        
        $q = "SELECT p.sku, p.name, s.name as supplier_name, p.quantity, p.min_stock_level, (p.min_stock_level - p.quantity) as deficit 
              FROM products p
              JOIN suppliers s ON p.supplier_id = s.id
              WHERE p.quantity <= p.min_stock_level
              ORDER BY p.quantity ASC";
        $data = $db->query($q)->fetchAll();
        
        foreach ($data as $r) {
            $rows[] = [$r['sku'], $r['name'], $r['supplier_name'], $r['quantity'], $r['min_stock_level'], $r['deficit']];
        }
    }
    
    // 2. Set file download headers
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    // 3. Output CSV stream
    $output = fopen('php://output', 'w');
    
    // Output BOM for Excel UTF-8 compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    fputcsv($output, $headers);
    foreach ($rows as $row) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit();
    
} catch (PDOException $e) {
    logMessage('ERROR', "Database error exporting reports: " . $e->getMessage());
    echo "A database error occurred. Failed to export report.";
}
