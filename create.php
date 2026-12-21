<?php
$page_title = 'Create Purchase Order';
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce role permission: Only Admin/Manager can create POs
requireRoles(['Admin', 'Manager']);


$error = '';
$supplier_id = isset($_GET['supplier_id']) ? intval($_GET['supplier_id']) : 0;
$db = Database::getInstance()->getConnection();

// Step 1: Fetch all suppliers for selection
try {
    $suppliers = $db->query("SELECT id, name FROM suppliers ORDER BY name ASC")->fetchAll();
} catch (PDOException $e) {
    logMessage('ERROR', "Database error fetching suppliers: " . $e->getMessage());
    $error = 'Failed to load suppliers.';
}

// Step 2: Fetch products for selected supplier
$products = [];
$supplier = null;
if ($supplier_id > 0) {
    try {
        $s_stmt = $db->prepare("SELECT name FROM suppliers WHERE id = :id LIMIT 1");
        $s_stmt->execute([':id' => $supplier_id]);
        $supplier = $s_stmt->fetch();
        
        if ($supplier) {
            $p_stmt = $db->prepare("SELECT id, name, sku, unit_price, quantity, min_stock_level 
                                    FROM products 
                                    WHERE supplier_id = :supplier_id 
                                    ORDER BY name ASC");
            $p_stmt->execute([':supplier_id' => $supplier_id]);
            $products = $p_stmt->fetchAll();
        } else {
            $error = 'Supplier not found.';
            $supplier_id = 0;
        }
    } catch (PDOException $e) {
        logMessage('ERROR', "Database error fetching products: " . $e->getMessage());
        $error = 'Failed to load products.';
    }
}

// Form Submission processing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $supplier_id > 0) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Security verification failed. Invalid token.';
    } else {
        $qtys = $_POST['qtys'] ?? [];
        $order_items = [];
        $total_amount = 0.00;
        
        // Loop through inputs and validate quantities
        foreach ($qtys as $prod_id => $qty) {
            $qty = intval($qty);
            if ($qty > 0) {
                $prod_id = intval($prod_id);
                // Fetch product price to prevent price tampering
                try {
                    $p_stmt = $db->prepare("SELECT name, unit_price FROM products WHERE id = :id AND supplier_id = :supplier_id LIMIT 1");
                    $p_stmt->execute([':id' => $prod_id, ':supplier_id' => $supplier_id]);
                    $prod = $p_stmt->fetch();
                    
                    if ($prod) {
                        $item_total = $qty * $prod['unit_price'];
                        $total_amount += $item_total;
                        
                        $order_items[] = [
                            'product_id' => $prod_id,
                            'qty'        => $qty,
                            'unit_price' => $prod['unit_price']
                        ];
                    }
                } catch (PDOException $e) {
                    logMessage('ERROR', "Error validating product ID $prod_id: " . $e->getMessage());
                }
            }
        }
        
        if (empty($order_items)) {
            $error = 'Please enter a quantity greater than 0 for at least one product.';
        } else {
            try {
                // Start transaction
                $db->beginTransaction();
                
                // Generate unique PO Number
                $po_number = 'PO-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
                
                // 1. Insert Purchase Order
                $po_stmt = $db->prepare("INSERT INTO purchase_orders (po_number, supplier_id, status, total_amount) 
                                         VALUES (:po_number, :supplier_id, 'Pending', :total_amount)");
                $po_stmt->execute([
                    ':po_number'    => $po_number,
                    ':supplier_id'  => $supplier_id,
                    ':total_amount' => $total_amount
                ]);
                $po_id = $db->lastInsertId();
                
                // 2. Insert items
                $item_stmt = $db->prepare("INSERT INTO purchase_order_items (purchase_order_id, product_id, ordered_qty, unit_price) 
                                           VALUES (:po_id, :prod_id, :qty, :price)");
                foreach ($order_items as $item) {
                    $item_stmt->execute([
                        ':po_id'   => $po_id,
                        ':prod_id' => $item['product_id'],
                        ':qty'     => $item['qty'],
                        ':price'   => $item['unit_price']
                    ]);
                }
                
                $db->commit();
                
                logMessage('INFO', "Purchase Order '$po_number' created for supplier '$supplier_id' total '$total_amount' by " . $_SESSION['username']);
                $_SESSION['success_msg'] = "Purchase Order '$po_number' created successfully.";
                
                header("Location: index.php");
                exit();
            } catch (PDOException $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                logMessage('ERROR', "Transaction failed creating PO: " . $e->getMessage());
                $error = 'Database error occurred. Failed to create purchase order.';
            }
        }
    }
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container mt-2">
    <?php if (!empty($error)): ?>
        <div class="alert alert-glass-danger mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo sanitize($error); ?>
        </div>
    <?php endif; ?>

    <!-- Step 1: Select Supplier -->
    <?php if ($supplier_id <= 0): ?>
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card glass-card p-4">
                    <h3 class="card-title text-light mb-4"><i class="bi bi-cart-plus-fill text-success me-2"></i>Select Supplier</h3>
                    
                    <form method="GET" action="">
                        <div class="mb-4">
                            <label for="supplier_id" class="form-label text-muted">Choose Supplier *</label>
                            <select class="form-select glass-select" id="supplier_id" name="supplier_id" required>
                                <option value="" disabled selected>-- Choose Supplier --</option>
                                <?php foreach ($suppliers as $sup): ?>
                                    <option value="<?php echo $sup['id']; ?>"><?php echo sanitize($sup['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <a href="index.php" class="btn btn-outline-light"><i class="bi bi-arrow-left me-1"></i> Cancel</a>
                            <button type="submit" class="btn btn-primary px-4">Next <i class="bi bi-arrow-right ms-1"></i></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Step 2: Choose Products & Quantities -->
        <div class="card glass-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom border-secondary" style="border-color: var(--glass-border) !important;">
                <div>
                    <h3 class="text-light mb-0"><i class="bi bi-cart-plus-fill text-success me-2"></i>Create Purchase Order</h3>
                    <small class="text-muted">Supplier: <span class="text-info fw-bold"><?php echo sanitize($supplier['name']); ?></span></small>
                </div>
                <a href="create.php" class="btn btn-sm btn-outline-light"><i class="bi bi-arrow-left me-1"></i> Change Supplier</a>
            </div>
            
            <form action="" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="table-responsive">
                    <table class="table glass-table align-middle">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Product Name</th>
                                <th class="text-end">Cost Price</th>
                                <th class="text-center">Current Stock</th>
                                <th class="text-center">Min Level</th>
                                <th class="text-center" style="max-width: 150px;">Order Quantity</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($products)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No products are linked to this supplier. Please link products to this supplier first.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($products as $prod): ?>
                                    <?php $is_low = $prod['quantity'] <= $prod['min_stock_level']; ?>
                                    <tr>
                                        <td class="font-monospace text-info"><?php echo sanitize($prod['sku']); ?></td>
                                        <td class="fw-semibold text-light"><?php echo sanitize($prod['name']); ?></td>
                                        <td class="text-end text-light">₹<?php echo number_format($prod['unit_price'], 2); ?></td>
                                        <td class="text-center fw-semibold <?php echo $is_low ? 'text-warning' : 'text-light'; ?>">
                                            <?php echo $prod['quantity']; ?>
                                        </td>
                                        <td class="text-center text-muted"><?php echo $prod['min_stock_level']; ?></td>
                                        <td class="text-center">
                                            <input type="number" min="0" class="form-control glass-input text-center mx-auto" name="qtys[<?php echo $prod['id']; ?>]" placeholder="0" style="max-width: 120px;">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="d-flex justify-content-between mt-4">
                    <a href="index.php" class="btn btn-outline-light"><i class="bi bi-x-circle me-1"></i> Cancel</a>
                    <?php if (!empty($products)): ?>
                        <button type="submit" class="btn btn-glow px-4"><i class="bi bi-check-circle me-1"></i> Create Order</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
