<?php
$page_title = 'Reports & Analytics';
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce role permission: Only Admin/Manager can view Reports
requireRoles(['Admin', 'Manager']);

require_once dirname(__DIR__) . '/includes/header.php';

$db = Database::getInstance()->getConnection();

$report_type = $_GET['report_type'] ?? 'inventory';
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

$report_data = [];
$report_title = '';

try {
    if ($report_type === 'inventory') {
        $report_title = 'Inventory Valuation Report';
        $q = "SELECT p.sku, p.name, c.name as category_name, p.unit_price, p.quantity, (p.quantity * p.unit_price) as valuation 
              FROM products p
              JOIN categories c ON p.category_id = c.id
              ORDER BY valuation DESC";
        $report_data = $db->query($q)->fetchAll();
        
    } elseif ($report_type === 'supplier') {
        $report_title = 'Supplier Purchase Summary';
        $q = "SELECT s.name, s.contact_name, COUNT(po.id) as total_orders, SUM(po.total_amount) as total_spent 
              FROM suppliers s
              LEFT JOIN purchase_orders po ON s.id = po.supplier_id AND po.status = 'Received'
              GROUP BY s.id
              ORDER BY total_spent DESC";
        $report_data = $db->query($q)->fetchAll();
        
    } elseif ($report_type === 'purchases') {
        $report_title = "Purchase Orders Log (" . sanitize($start_date) . " to " . sanitize($end_date) . ")";
        $q = "SELECT po.po_number, s.name as supplier_name, po.status, po.total_amount, po.created_at, po.received_at 
              FROM purchase_orders po
              JOIN suppliers s ON po.supplier_id = s.id
              WHERE DATE(po.created_at) BETWEEN :start AND :end
              ORDER BY po.created_at DESC";
        $stmt = $db->prepare($q);
        $stmt->execute([':start' => $start_date, ':end' => $end_date]);
        $report_data = $stmt->fetchAll();
        
    } elseif ($report_type === 'low_stock') {
        $report_title = 'Low Stock Warnings & Reorder Points';
        $q = "SELECT p.sku, p.name, s.name as supplier_name, p.quantity, p.min_stock_level, (p.min_stock_level - p.quantity) as deficit 
              FROM products p
              JOIN suppliers s ON p.supplier_id = s.id
              WHERE p.quantity <= p.min_stock_level
              ORDER BY p.quantity ASC";
        $report_data = $db->query($q)->fetchAll();
    }
} catch (PDOException $e) {
    logMessage('ERROR', "Database error compiling reports: " . $e->getMessage());
    $_SESSION['error_msg'] = 'Failed to compile report.';
}
?>

<div class="container-fluid mt-2">
    <!-- Filters Panel -->
    <div class="card glass-card p-4 mb-4">
        <form method="GET" action="" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="report_type" class="form-label text-muted">Select Report Type</label>
                <select class="form-select glass-select" id="report_type" name="report_type">
                    <option value="inventory" <?php echo $report_type === 'inventory' ? 'selected' : ''; ?>>Inventory Valuation</option>
                    <option value="supplier" <?php echo $report_type === 'supplier' ? 'selected' : ''; ?>>Supplier Purchases</option>
                    <option value="purchases" <?php echo $report_type === 'purchases' ? 'selected' : ''; ?>>Purchase Orders Log</option>
                    <option value="low_stock" <?php echo $report_type === 'low_stock' ? 'selected' : ''; ?>>Low Stock Alerts</option>
                </select>
            </div>
            
            <!-- Date ranges - Only meaningful for purchase orders log -->
            <div class="col-md-3 <?php echo $report_type !== 'purchases' ? 'd-none' : ''; ?>" id="date-start-container">
                <label for="start_date" class="form-label text-muted">Start Date</label>
                <input type="date" class="form-control glass-input" id="start_date" name="start_date" value="<?php echo sanitize($start_date); ?>">
            </div>
            
            <div class="col-md-3 <?php echo $report_type !== 'purchases' ? 'd-none' : ''; ?>" id="date-end-container">
                <label for="end_date" class="form-label text-muted">End Date</label>
                <input type="date" class="form-control glass-input" id="end_date" name="end_date" value="<?php echo sanitize($end_date); ?>">
            </div>
            
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-file-earmark-text"></i> Generate Report</button>
            </div>
        </form>
    </div>

    <!-- Report Output Card -->
    <div class="card glass-card p-4" id="printable-report">
        <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom border-secondary" style="border-color: var(--glass-border) !important;">
            <div>
                <h4 class="text-light mb-0" id="report-title-text"><?php echo $report_title; ?></h4>
                <small class="text-muted">Generated on <?php echo date('Y-m-d H:i'); ?> | By: <?php echo sanitize($_SESSION['username']); ?></small>
            </div>
            <div class="d-print-none d-flex gap-2">
                <button onclick="window.print();" class="btn btn-sm btn-outline-light"><i class="bi bi-printer me-1"></i> Print</button>
                <a href="export.php?report_type=<?php echo $report_type; ?>&start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>" class="btn btn-sm btn-primary"><i class="bi bi-file-earmark-excel me-1"></i> Export Excel</a>
            </div>
        </div>
        
        <div class="table-responsive">
            <!-- Render different tables based on report type -->
            <?php if ($report_type === 'inventory'): ?>
                <table class="table glass-table align-middle">
                    <thead>
                        <tr>
                            <th>SKU</th>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th class="text-end">Unit Price</th>
                            <th class="text-center">Stock Quantity</th>
                            <th class="text-end">Asset Valuation</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $total_val = 0; 
                        $total_qty = 0;
                        ?>
                        <?php foreach ($report_data as $row): ?>
                            <?php 
                            $total_val += $row['valuation'];
                            $total_qty += $row['quantity'];
                            ?>
                            <tr>
                                <td class="font-monospace text-info"><?php echo sanitize($row['sku']); ?></td>
                                <td class="fw-semibold text-light"><?php echo sanitize($row['name']); ?></td>
                                <td><span class="badge bg-secondary"><?php echo sanitize($row['category_name']); ?></span></td>
                                <td class="text-end text-light">₹<?php echo number_format($row['unit_price'], 2); ?></td>
                                <td class="text-center text-light"><?php echo $row['quantity']; ?></td>
                                <td class="text-end text-success fw-semibold">₹<?php echo number_format($row['valuation'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="fw-bold" style="background: rgba(255,255,255,0.05);">
                            <td colspan="4" class="text-end text-light">GRAND TOTALS:</td>
                            <td class="text-center text-light"><?php echo $total_qty; ?></td>
                            <td class="text-end text-success">₹<?php echo number_format($total_val, 2); ?></td>
                        </tr>
                    </tbody>
                </table>
                
            <?php elseif ($report_type === 'supplier'): ?>
                <table class="table glass-table align-middle">
                    <thead>
                        <tr>
                            <th>Supplier Name</th>
                            <th>Contact Person</th>
                            <th class="text-center">Received Purchase Orders</th>
                            <th class="text-end">Total Expenditures</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $total_spent = 0; ?>
                        <?php foreach ($report_data as $row): ?>
                            <?php $total_spent += floatval($row['total_spent']); ?>
                            <tr>
                                <td class="fw-semibold text-light"><?php echo sanitize($row['name']); ?></td>
                                <td class="text-muted"><?php echo sanitize($row['contact_name']); ?></td>
                                <td class="text-center text-light"><?php echo $row['total_orders']; ?></td>
                                <td class="text-end text-success fw-semibold">₹<?php echo number_format($row['total_spent'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="fw-bold" style="background: rgba(255,255,255,0.05);">
                            <td colspan="3" class="text-end text-light">TOTAL EXPENDITURE:</td>
                            <td class="text-end text-success">₹<?php echo number_format($total_spent, 2); ?></td>
                        </tr>
                    </tbody>
                </table>
                
            <?php elseif ($report_type === 'purchases'): ?>
                <table class="table glass-table align-middle">
                    <thead>
                        <tr>
                            <th>PO Number</th>
                            <th>Supplier</th>
                            <th>Date Created</th>
                            <th>Status</th>
                            <th>Date Received</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $total_po = 0; ?>
                        <?php foreach ($report_data as $row): ?>
                            <?php $total_po += floatval($row['total_amount']); ?>
                            <?php 
                            $status_badge = 'badge-glass';
                            if ($row['status'] === 'Received') $status_badge = 'alert-glass-success';
                            if ($row['status'] === 'Cancelled') $status_badge = 'alert-glass-danger';
                            if ($row['status'] === 'Pending') $status_badge = 'alert-glass-warning';
                            ?>
                            <tr>
                                <td class="font-monospace text-light fw-medium"><?php echo sanitize($row['po_number']); ?></td>
                                <td class="fw-semibold text-light"><?php echo sanitize($row['supplier_name']); ?></td>
                                <td class="text-muted" style="font-size: 0.82rem;"><?php echo date('Y-m-d H:i', strtotime($row['created_at'])); ?></td>
                                <td><span class="badge <?php echo $status_badge; ?>"><?php echo $row['status']; ?></span></td>
                                <td class="text-muted" style="font-size: 0.82rem;">
                                    <?php echo $row['received_at'] ? date('Y-m-d H:i', strtotime($row['received_at'])) : '-'; ?>
                                </td>
                                <td class="text-end text-light fw-semibold">₹<?php echo number_format($row['total_amount'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="fw-bold" style="background: rgba(255,255,255,0.05);">
                            <td colspan="5" class="text-end text-light">TOTAL ORDERS AMOUNT:</td>
                            <td class="text-end text-success">₹<?php echo number_format($total_po, 2); ?></td>
                        </tr>
                    </tbody>
                </table>
                
            <?php elseif ($report_type === 'low_stock'): ?>
                <table class="table glass-table align-middle">
                    <thead>
                        <tr>
                            <th>SKU</th>
                            <th>Product Name</th>
                            <th>Supplier</th>
                            <th class="text-center">Current Stock</th>
                            <th class="text-center">Min Threshold</th>
                            <th class="text-center text-danger">Deficit (Reorder Qty)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report_data as $row): ?>
                            <tr>
                                <td class="font-monospace text-info"><?php echo sanitize($row['sku']); ?></td>
                                <td class="fw-semibold text-light"><?php echo sanitize($row['name']); ?></td>
                                <td class="text-muted"><?php echo sanitize($row['supplier_name']); ?></td>
                                <td class="text-center text-danger fw-bold"><?php echo $row['quantity']; ?></td>
                                <td class="text-center text-muted"><?php echo $row['min_stock_level']; ?></td>
                                <td class="text-center text-warning fw-bold">+<?php echo $row['deficit']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Custom CSS print layout -->
<style>
    @media print {
        body * {
            visibility: hidden;
        }
        #printable-report, #printable-report * {
            visibility: visible;
        }
        #printable-report {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            background: #fff !important;
            color: #000 !important;
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
        }
        #printable-report th {
            color: #444 !important;
            border-bottom: 2px solid #000 !important;
        }
        #printable-report td {
            color: #000 !important;
            border-bottom: 1px solid #ccc !important;
        }
        #printable-report tr {
            background: transparent !important;
        }
        #report-title-text {
            color: #000 !important;
        }
        .d-print-none {
            display: none !important;
        }
    }
</style>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const typeSelect = document.getElementById("report_type");
        const startContainer = document.getElementById("date-start-container");
        const endContainer = document.getElementById("date-end-container");
        
        typeSelect.addEventListener("change", function() {
            if (this.value === "purchases") {
                startContainer.classList.remove("d-none");
                endContainer.classList.remove("d-none");
            } else {
                startContainer.classList.add("d-none");
                endContainer.classList.add("d-none");
            }
        });
    });
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
