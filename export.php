<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

// Allow logged-in users to export sales history
requireLogin();

$search = trim($_GET['search'] ?? '');
$start_date = trim($_GET['start_date'] ?? '');
$end_date = trim($_GET['end_date'] ?? '');

$db = Database::getInstance()->getConnection();

$where_clauses = [];
$params = [];

if (!empty($search)) {
    $where_clauses[] = "(b.bill_number LIKE :search OR b.customer_name LIKE :search OR b.customer_phone LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}
if (!empty($start_date)) {
    $where_clauses[] = "b.sale_date >= :start_date";
    $params[':start_date'] = $start_date;
}
if (!empty($end_date)) {
    $where_clauses[] = "b.sale_date <= :end_date";
    $params[':end_date'] = $end_date;
}

$where_sql = "";
if (count($where_clauses) > 0) {
    $where_sql = "WHERE " . implode(" AND ", $where_clauses);
}

try {
    $filename = "billing_history_" . date('Ymd_His') . ".csv";
    $headers = ['Bill Date', 'Bill Number', 'Customer Name', 'Customer Phone', 'Payment Mode', 'Items Count', 'Subtotal (₹)', 'GST Amount (₹)', 'Grand Total (₹)'];
    
    $query = "SELECT b.sale_date, b.bill_number, b.customer_name, b.customer_phone, b.payment_mode, b.subtotal, b.gst_amount, b.grand_total,
                     (SELECT COUNT(*) FROM sales_history WHERE bill_id = b.id) as items_count
              FROM bills b
              $where_sql
              ORDER BY b.sale_date DESC, b.id DESC";
              
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $data = $stmt->fetchAll();
    
    $rows = [];
    foreach ($data as $r) {
        $rows[] = [
            $r['sale_date'],
            $r['bill_number'],
            $r['customer_name'],
            $r['customer_phone'] ?? '-',
            $r['payment_mode'],
            $r['items_count'],
            $r['subtotal'],
            $r['gst_amount'],
            $r['grand_total']
        ];
    }
    
    // Set file download headers
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    // Output CSV stream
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
    logMessage('ERROR', "Database error exporting billing history: " . $e->getMessage());
    echo "A database error occurred. Failed to export billing history.";
}
