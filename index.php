<?php
$page_title = 'Sales History (Invoices)';
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/header.php';

$db = Database::getInstance()->getConnection();

// 1. Inputs & Filters
$search = trim($_GET['search'] ?? '');
$start_date = trim($_GET['start_date'] ?? '');
$end_date = trim($_GET['end_date'] ?? '');

$where_clauses = [];
$params = [];

if (!empty($search)) {
    // COALESCE converts NULL values to empty strings or default text so LIKE works cleanly
    $where_clauses[] = "(
        b.bill_number LIKE :s1 
        OR COALESCE(b.customer_name, '') LIKE :s2 
        OR (b.customer_name IS NULL AND :s3 LIKE '%walk-in%')
        OR COALESCE(b.customer_phone, '') LIKE :s4
    )";
    
    // Pass distinct named parameters for PDO safety
    $params[':s1'] = '%' . $search . '%';
    $params[':s2'] = '%' . $search . '%';
    $params[':s3'] = $search;
    $params[':s4'] = '%' . $search . '%';
}
// AFTER
if (!empty($start_date)) {
    $where_clauses[] = "DATE(b.sale_date) >= :start_date";
    $params[':start_date'] = $start_date;
}
if (!empty($end_date)) {
    $where_clauses[] = "DATE(b.sale_date) <= :end_date";
    $params[':end_date'] = $end_date;
}

$where_sql = "";
if (count($where_clauses) > 0) {
    $where_sql = "WHERE " . implode(" AND ", $where_clauses);
}

try {
    // 2. Fetch KPI summary data for the current filters
    $kpi_query = "SELECT COUNT(*) as total_bills, SUM(subtotal) as total_subtotal, SUM(gst_amount) as total_gst, SUM(grand_total) as total_revenue
                  FROM bills b
                  $where_sql";
    $kpi_stmt = $db->prepare($kpi_query);
    $kpi_stmt->execute($params);
    $kpis = $kpi_stmt->fetch();

    $total_bills_count = $kpis['total_bills'] ?? 0;
    $total_subtotal = $kpis['total_subtotal'] ?? 0.00;
    $total_gst = $kpis['total_gst'] ?? 0.00;
    $total_revenue_generated = $kpis['total_revenue'] ?? 0.00;

   // 3. Pagination setup
$limit = 15; // Records per page

// Calculate total pages based on count, but hard-cap at 5
$calculated_pages = ceil($total_bills_count / $limit);
$total_pages = min(5, max(1, $calculated_pages));

// Retrieve current requested page
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;

// Strictly clamp requested page between 1 and 5
if ($page < 1) {
    $page = 1;
}
if ($page > $total_pages) {
    $page = $total_pages;
}

$offset = ($page - 1) * $limit;

    // 4. Fetch the paginated sales records
    $query = "SELECT b.id, b.bill_number, b.customer_name, b.customer_phone, b.sale_date, b.subtotal, b.gst_amount, b.grand_total, b.payment_mode, u.username as creator_name,
                     (SELECT COUNT(*) FROM sales_history WHERE bill_id = b.id) as items_count
              FROM bills b
              LEFT JOIN users u ON b.created_by = u.id
              $where_sql
              ORDER BY b.sale_date DESC, b.id DESC
              LIMIT $limit OFFSET $offset";
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $bills = $stmt->fetchAll();

} catch (PDOException $e) {
    logMessage('ERROR', "Database error compiling bills history: " . $e->getMessage());
    $_SESSION['error_msg'] = 'Failed to compile billing history logs.';
    $bills = [];
    $total_bills_count = 0;
    $total_subtotal = 0.00;
    $total_gst = 0.00;
    $total_revenue_generated = 0.00;
    $total_pages = 0;
}
?>

<div class="container-fluid mt-2 mb-5">
    

    <!-- Filters Panel -->
    <div class="card glass-card p-4 mb-4">
        <form method="GET" action="index.php" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label for="search" class="form-label text-muted">Search Invoice / Customer</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-secondary text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control glass-input" id="search" name="search" value="<?php echo sanitize($search); ?>" placeholder="Bill #, customer name or phone...">
                </div>
            </div>
            
            <div class="col-md-3">
                <label for="start_date" class="form-label text-muted">Start Date</label>
                <input type="date" class="form-control glass-input" id="start_date" name="start_date" value="<?php echo sanitize($start_date); ?>">
            </div>
            
            <div class="col-md-3">
                <label for="end_date" class="form-label text-muted">End Date</label>
                <input type="date" class="form-control glass-input" id="end_date" name="end_date" value="<?php echo sanitize($end_date); ?>">
            </div>
            
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-filter"></i> Filter</button>
                <a href="index.php" class="btn btn-outline-light" title="Reset Filters"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <!-- Sales Table Card -->
    <div class="card glass-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom border-secondary" style="border-color: var(--glass-border) !important;">
            <h4 class="text-light mb-0"><i class="bi bi-journal-text text-primary me-2"></i>Sales History (Invoices & Billing)</h4>
            <div class="d-flex gap-2">
                <a href="add.php" class="btn btn-sm btn-primary btn-success" style="background: var(--success-color); border-color: var(--success-color); box-shadow: 0 4px 15px rgba(143, 151, 121, 0.25);">
                    <i class="bi bi-plus-circle me-1"></i> New Billing
                </a>
                <a href="export.php?search=<?php echo urlencode($search); ?>&start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>" class="btn btn-sm btn-primary">
                    <i class="bi bi-file-earmark-excel me-1"></i> Export CSV
                </a>
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="table glass-table align-middle" style="font-size: 0.92rem;">
                <thead>
                    <tr>
                        <th>Bill Date</th>
                        <th>Bill Number</th>
                        <th>Customer Details</th>
                        <th class="text-center">Items</th>
                        <th class="text-center">Payment Mode</th>
                        <th class="text-end">Subtotal</th>
                        <th class="text-end">GST Amount</th>
                        <th class="text-end">Grand Total</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($bills)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">No billing records found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($bills as $row): ?>
                            <tr>
                                <td class="text-muted" style="font-size: 0.85rem;"><?php echo date('Y-m-d', strtotime($row['sale_date'])); ?></td>
                                <td class="font-monospace text-info fw-semibold"><?php echo sanitize($row['bill_number']); ?></td>
                                <td class="text-light">
                                    <div class="fw-semibold"><?php echo sanitize($row['customer_name']); ?></div>
                                    <?php if (!empty($row['customer_phone'])): ?>
                                        <div class="text-muted" style="font-size: 0.8rem;"><i class="bi bi-telephone me-1"></i><?php echo sanitize($row['customer_phone']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center text-light"><?php echo $row['items_count']; ?></td>
                                <td class="text-center">
                                    <span class="badge bg-secondary text-dark" style="font-weight: 500; font-size: 0.8rem; background-color: #89CFF0 !important;"><?php echo sanitize($row['payment_mode']); ?></span>
                                </td>
                                <td class="text-end text-light">₹<?php echo number_format($row['subtotal'], 2); ?></td>
                                <td class="text-end text-warning">₹<?php echo number_format($row['gst_amount'], 2); ?></td>
                                <td class="text-end text-success fw-semibold">₹<?php echo number_format($row['grand_total'], 2); ?></td>
                                <td class="text-end">
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-outline-info me-2 btn-view-invoice" data-id="<?php echo $row['id']; ?>" title="View Invoice">
                                            <i class="bi bi-file-earmark-text"></i> View
                                        </button>
                                        <form action="delete.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this invoice? Associated stock levels will be reverted.');">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                            <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination controls -->
        <?php if ($total_pages > 1): ?>
            <nav class="d-flex justify-content-center mt-3">
                <ul class="pagination pagination-sm">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link bg-dark border-secondary text-light" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>">Previous</a>
                    </li>
                    <?php 
                    $range = 2;
                    $initial_num = $page - $range;
                    $condition_limit_num = ($page + $range) + 1;

                    for ($i = 1; $i <= $total_pages; $i++): 
                        if ($i >= $initial_num && $i < $condition_limit_num): ?>
                            <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                                <a class="page-link <?php echo $page == $i ? 'bg-primary border-primary' : 'bg-dark border-secondary text-light'; ?>" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endif;
                    endfor; ?>
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link bg-dark border-secondary text-light" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>">Next</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<!-- Invoice Preview Modal -->
<div class="modal fade" id="invoiceModal" tabindex="-1" aria-labelledby="invoiceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content glass-card" style="background-color: var(--sidebar-color); border: 1px solid var(--glass-border);">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-light" id="invoiceModalLabel"><i class="bi bi-receipt text-success me-2"></i>Invoice Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="invoice-print-area">
                <!-- Receipt details parsed and rendered dynamically by JS -->
                <div class="d-flex justify-content-between align-items-start mb-4">
                    <div>
                        <h4 class="text-light mb-1 fw-bold"><?php echo APP_NAME; ?></h4>
                        <p class="text-muted small mb-0">Intelligent Inventory & Retail Billing System</p>
                    </div>
                    <div class="text-end">
                        <h5 class="text-info font-monospace mb-1 fw-bold" id="receipt-bill-number">BILL-XXXX</h5>
                        <p class="text-muted small mb-0" id="receipt-bill-date">Date: 2026-08-17</p>
                    </div>
                </div>

                <hr class="border-secondary my-3">

                <div class="row mb-4">
                    <div class="col-sm-6">
                        <h6 class="text-muted mb-2">Billed To:</h6>
                        <h6 class="text-light mb-1" id="receipt-customer-name">Customer Name</h6>
                        <p class="text-muted small mb-0" id="receipt-customer-phone">Phone: -</p>
                    </div>
                    <div class="col-sm-6 text-sm-end mt-3 mt-sm-0">
                        <h6 class="text-muted mb-2">Payment Details:</h6>
                        <p class="text-light mb-1">Method: <strong class="text-info" id="receipt-payment-mode">Cash</strong></p>
                        <p class="text-muted small mb-0">Issued By: <span id="receipt-creator">Admin</span></p>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered text-light border-secondary">
                        <thead class="bg-dark text-muted">
                            <tr>
                                <th>Product / SKU</th>
                                <th class="text-center" style="width: 10%;">Qty</th>
                                <th class="text-end" style="width: 15%;">Unit Price</th>
                                <th class="text-center" style="width: 10%;">GST %</th>
                                <th class="text-end" style="width: 15%;">GST Amt</th>
                                <th class="text-end" style="width: 20%;">Total (₹)</th>
                            </tr>
                        </thead>
                        <tbody id="receipt-items-container">
                            <!-- Populated dynamically -->
                        </tbody>
                    </table>
                </div>

                <!-- Grand Totals breakdown -->
                <div class="row justify-content-end mt-4">
                    <div class="col-md-6">
                        <div class="p-3 rounded" style="background: rgba(0, 0, 0, 0.2);">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Subtotal (Before Tax):</span>
                                <span class="text-light" id="receipt-subtotal">₹0.00</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">CGST (Half-GST):</span>
                                <span class="text-muted" id="receipt-cgst">₹0.00</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">SGST (Half-GST):</span>
                                <span class="text-muted" id="receipt-sgst">₹0.00</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2 border-bottom border-secondary pb-2">
                                <span class="text-muted">Total GST Tax:</span>
                                <span class="text-warning" id="receipt-total-gst">₹0.00</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pt-2">
                                <strong class="text-light">Grand Total:</strong>
                                <strong class="text-success h5 mb-0" id="receipt-grand-total">₹0.00</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-secondary">
                <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary btn-primary" onclick="printInvoice()"><i class="bi bi-printer me-1"></i> Print Receipt</button>
            </div>
        </div>
    </div>
</div>

<style>
/* Print Styles */
@media print {
    body * {
        visibility: hidden;
    }
    #invoice-print-area, #invoice-print-area * {
        visibility: visible;
    }
    #invoice-print-area {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        color: #000 !important;
        background: #fff !important;
    }
    .modal-content {
        background: #fff !important;
        border: none !important;
        box-shadow: none !important;
    }
    .text-light, .text-info, .text-warning, .text-success, .text-muted, h4, h5, h6, strong, span, td, th {
        color: #000 !important;
    }
    hr {
        border-color: #000 !important;
    }
    table, th, td {
        border-color: #000 !important;
    }
}
</style>

<script>
function printInvoice() {
    window.print();
}

document.addEventListener('DOMContentLoaded', function() {
    const invoiceModal = new bootstrap.Modal(document.getElementById('invoiceModal'));
    
    document.querySelectorAll('.btn-view-invoice').forEach(btn => {
        btn.addEventListener('click', function() {
            const billId = this.getAttribute('data-id');
            
            // Fetch via AJAX
            fetch(`get_bill.php?id=${billId}`)
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        const bill = data.bill;
                        const items = data.items;
                        
                        document.getElementById('receipt-bill-number').textContent = bill.bill_number;
                        document.getElementById('receipt-bill-date').textContent = 'Date: ' + bill.sale_date;
                        document.getElementById('receipt-customer-name').textContent = bill.customer_name || 'Walk-in Customer';
                        document.getElementById('receipt-customer-phone').textContent = 'Phone: ' + (bill.customer_phone || '-');
                        document.getElementById('receipt-payment-mode').textContent = bill.payment_mode;
                        document.getElementById('receipt-creator').textContent = bill.creator_name || 'System';
                        
                        document.getElementById('receipt-subtotal').textContent = '₹' + parseFloat(bill.subtotal).toFixed(2);
                        document.getElementById('receipt-total-gst').textContent = '₹' + parseFloat(bill.gst_amount).toFixed(2);
                        document.getElementById('receipt-cgst').textContent = '₹' + (parseFloat(bill.gst_amount) / 2.0).toFixed(2);
                        document.getElementById('receipt-sgst').textContent = '₹' + (parseFloat(bill.gst_amount) / 2.0).toFixed(2);
                        document.getElementById('receipt-grand-total').textContent = '₹' + parseFloat(bill.grand_total).toFixed(2);
                        
                        // Populate items
                        const container = document.getElementById('receipt-items-container');
                        container.innerHTML = '';
                        
                        items.forEach(item => {
                            const tr = document.createElement('tr');
                            const unitSub = item.quantity * item.unit_price;
                            tr.innerHTML = `
                                <td>
                                    <div class="fw-semibold">${item.product_name}</div>
                                    <span class="text-muted small font-monospace">${item.sku}</span>
                                </td>
                                <td class="text-center font-monospace">${item.quantity}</td>
                                <td class="text-end font-monospace">₹${parseFloat(item.unit_price).toFixed(2)}</td>
                                <td class="text-center font-monospace">${parseFloat(item.gst_rate).toFixed(0)}%</td>
                                <td class="text-end font-monospace">₹${parseFloat(item.gst_amount).toFixed(2)}</td>
                                <td class="text-end font-monospace fw-semibold">₹${parseFloat(item.total_price).toFixed(2)}</td>
                            `;
                            container.appendChild(tr);
                        });
                        
                        invoiceModal.show();
                    } else {
                        alert('Error loading invoice: ' + data.message);
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('An error occurred while fetching invoice details.');
                });
        });
    });
});
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
