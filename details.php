<?php
$page_title = 'Product Details';
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';


$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id <= 0) {
    $_SESSION['error_msg'] = 'Invalid product ID.';
    header("Location: index.php");
    exit();
}

try {
    $db = Database::getInstance()->getConnection();
    
    // 1. Fetch Product details with Category and Supplier names
    $p_stmt = $db->prepare("SELECT p.*, c.name as category_name, s.name as supplier_name, s.email as supplier_email, s.phone as supplier_phone
                            FROM products p
                            JOIN categories c ON p.category_id = c.id
                            JOIN suppliers s ON p.supplier_id = s.id
                            WHERE p.id = :id LIMIT 1");
    $p_stmt->execute([':id' => $product_id]);
    $product = $p_stmt->fetch();
    
    if (!$product) {
        $_SESSION['error_msg'] = 'Product not found.';
        header("Location: index.php");
        exit();
    }
    
    // 2. Fetch Historical Stock Movements
    $m_stmt = $db->prepare("SELECT sm.*, u.username 
                            FROM stock_movements sm
                            JOIN users u ON sm.created_by = u.id
                            WHERE sm.product_id = :prod_id 
                            ORDER BY sm.created_at DESC");
    $m_stmt->execute([':prod_id' => $product_id]);
    $movements = $m_stmt->fetchAll();
    
    // 3. Fetch purchase history summary for this product
    $po_stmt = $db->prepare("SELECT poi.ordered_qty, poi.received_qty, po.po_number, po.created_at, po.status
                             FROM purchase_order_items poi
                             JOIN purchase_orders po ON poi.purchase_order_id = po.id
                             WHERE poi.product_id = :prod_id
                             ORDER BY po.created_at DESC LIMIT 5");
    $po_stmt->execute([':prod_id' => $product_id]);
    $purchases = $po_stmt->fetchAll();
    
} catch (PDOException $e) {
    logMessage('ERROR', "Database error loading product details ID $product_id: " . $e->getMessage());
    $_SESSION['error_msg'] = 'Failed to load details.';
    header("Location: index.php");
    exit();
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container-fluid mt-2">
    <div class="row">
        <!-- Product Main Info Column -->
        <div class="col-lg-5 mb-4">
            <div class="card glass-card p-4">
                <div class="d-flex justify-content-between align-items-start border-bottom border-secondary pb-3 mb-4">
                    <div>
                        <span class="badge badge-glass mb-2 text-info font-monospace"><?php echo sanitize($product['sku']); ?></span>
                        <h3 class="text-light mb-0"><?php echo sanitize($product['name']); ?></h3>
                    </div>
                    <?php if (isManager()): ?>
                        <a href="edit.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-primary"><i class="bi bi-pencil me-1"></i> Edit</a>
                    <?php endif; ?>
                </div>
                
                <div class="row g-3" style="font-size: 0.95rem;">
                    <div class="col-6">
                        <div class="text-muted" style="font-size: 0.8rem;">Category</div>
                        <div class="fw-semibold text-light mt-1"><?php echo sanitize($product['category_name']); ?></div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted" style="font-size: 0.8rem;">Unit Price</div>
                        <div class="fw-semibold text-light mt-1">₹<?php echo number_format($product['unit_price'], 2); ?></div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted" style="font-size: 0.8rem;">Current Quantity</div>
                        <div class="fw-bold mt-1 <?php echo ($product['quantity'] <= $product['min_stock_level']) ? 'text-warning' : 'text-success'; ?>">
                            <?php echo $product['quantity']; ?>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted" style="font-size: 0.8rem;">Alert Threshold (Min)</div>
                        <div class="fw-semibold text-light mt-1"><?php echo $product['min_stock_level']; ?> items</div>
                    </div>
                    <div class="col-12">
                        <hr class="border-secondary">
                        <div class="text-muted" style="font-size: 0.8rem;">Supplier</div>
                        <div class="fw-semibold text-light mt-1"><?php echo sanitize($product['supplier_name']); ?></div>
                        <div class="text-muted mt-1" style="font-size: 0.85rem;">
                            <i class="bi bi-envelope me-1"></i><?php echo sanitize($product['supplier_email'] ?: 'N/A'); ?> <br>
                            <i class="bi bi-telephone me-1"></i><?php echo sanitize($product['supplier_phone'] ?: 'N/A'); ?>
                        </div>
                    </div>
                    <div class="col-12">
                        <hr class="border-secondary">
                        <div class="text-muted" style="font-size: 0.85rem;">
                            Registered: <?php echo date('Y-m-d H:i', strtotime($product['created_at'])); ?> <br>
                            Last Updated: <?php echo date('Y-m-d H:i', strtotime($product['updated_at'])); ?>
                        </div>
                    </div>
                </div>
                
                <div class="mt-4">
                    <a href="index.php" class="btn btn-outline-light w-100"><i class="bi bi-arrow-left me-1"></i> Back to Catalog</a>
                </div>
            </div>
        </div>
        
        <!-- Stock Movements and Purchase Orders Column -->
        <div class="col-lg-7">
            <!-- Movements History Card -->
            <div class="card glass-card p-4 mb-4">
                <h4 class="text-light mb-3"><i class="bi bi-arrow-left-right text-primary me-2"></i>Stock Movement History</h4>
                <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                    <table class="table glass-table align-middle" style="font-size: 0.9rem;">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th class="text-center">Qty</th>
                                <th>Reason</th>
                                <th>Logged By</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($movements)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">No stock movement logs found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($movements as $mv): ?>
                                    <?php 
                                    $badge_class = 'alert-glass-success';
                                    if ($mv['type'] === 'Stock Out') $badge_class = 'alert-glass-warning';
                                    if ($mv['type'] === 'Damaged') $badge_class = 'alert-glass-danger';
                                    if ($mv['type'] === 'Adjustment') $badge_class = 'badge-glass';
                                    ?>
                                    <tr>
                                        <td class="text-muted" style="font-size: 0.8rem;"><?php echo date('Y-m-d H:i', strtotime($mv['created_at'])); ?></td>
                                        <td><span class="badge <?php echo $badge_class; ?>"><?php echo $mv['type']; ?></span></td>
                                        <td class="text-center fw-semibold text-light"><?php echo $mv['quantity']; ?></td>
                                        <td class="text-muted text-wrap" style="max-width: 150px;"><?php echo sanitize($mv['reason'] ?: '-'); ?></td>
                                        <td><?php echo sanitize($mv['username']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Purchase Orders Card -->
            <div class="card glass-card p-4">
                <h4 class="text-light mb-3"><i class="bi bi-cart-fill text-success me-2"></i>Recent Purchase Orders</h4>
                <div class="table-responsive">
                    <table class="table glass-table align-middle" style="font-size: 0.9rem;">
                        <thead>
                            <tr>
                                <th>PO Number</th>
                                <th>Date Created</th>
                                <th class="text-center">Ordered</th>
                                <th class="text-center">Received</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($purchases)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">No recent purchase orders found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($purchases as $pur): ?>
                                    <?php 
                                    $status_badge = 'badge-glass';
                                    if ($pur['status'] === 'Received') $status_badge = 'alert-glass-success';
                                    if ($pur['status'] === 'Cancelled') $status_badge = 'alert-glass-danger';
                                    ?>
                                    <tr>
                                        <td class="font-monospace text-light fw-medium"><?php echo sanitize($pur['po_number']); ?></td>
                                        <td class="text-muted" style="font-size: 0.8rem;"><?php echo date('Y-m-d', strtotime($pur['created_at'])); ?></td>
                                        <td class="text-center text-light"><?php echo $pur['ordered_qty']; ?></td>
                                        <td class="text-center text-light"><?php echo $pur['received_qty']; ?></td>
                                        <td><span class="badge <?php echo $status_badge; ?>"><?php echo $pur['status']; ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
