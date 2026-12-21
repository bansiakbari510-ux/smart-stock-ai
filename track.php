<?php
$page_title = 'Inventory Adjustments';
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/header.php';

$error = '';
$success = '';
$db = Database::getInstance()->getConnection();
$selected_product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;


// Fetch all products for selection
try {
    $products = $db->query("SELECT id, name, sku, quantity FROM products ORDER BY name ASC")->fetchAll();
} catch (PDOException $e) {
    logMessage('ERROR', "Database error loading products: " . $e->getMessage());
    $error = 'Failed to load products list.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Security verification failed. Invalid token.';
    } else {
        $product_id = intval($_POST['product_id'] ?? 0);
        $type = $_POST['type'] ?? '';
        $qty = intval($_POST['quantity'] ?? 0);
        $direction = $_POST['direction'] ?? 'Add'; // Only for 'Adjustment' type
        $reason = trim($_POST['reason'] ?? '');
        
        // Validation
        if ($product_id <= 0 || !in_array($type, ['Stock In', 'Stock Out', 'Damaged', 'Adjustment'])) {
            $error = 'Please select a valid product and transaction type.';
        } elseif ($qty <= 0) {
            $error = 'Quantity must be a positive integer greater than zero.';
        } elseif (empty($reason)) {
            $error = 'Please provide a reason for the adjustment.';
        } else {
            try {
                // Fetch current stock
                $p_stmt = $db->prepare("SELECT name, quantity FROM products WHERE id = :id LIMIT 1");
                $p_stmt->execute([':id' => $product_id]);
                $product = $p_stmt->fetch();
                
                if (!$product) {
                    $error = 'Product not found.';
                } else {
                    $current_qty = intval($product['quantity']);
                    $net_change = 0;
                    
                    if ($type === 'Stock In') {
                        $net_change = $qty;
                    } elseif ($type === 'Stock Out' || $type === 'Damaged') {
                        $net_change = -$qty;
                    } elseif ($type === 'Adjustment') {
                        $net_change = ($direction === 'Add') ? $qty : -$qty;
                    }
                    
                    // Enforce Non-Negative Inventory Constraint!
                    if ($current_qty + $net_change < 0) {
                        $error = "Insufficient stock. Current stock is $current_qty, but the requested adjustment attempts to reduce it by " . abs($net_change) . ".";
                    } else {
                        // Start transaction
                        $db->beginTransaction();
                        
                        // 1. Update product quantity
                        $up_stmt = $db->prepare("UPDATE products SET quantity = quantity + :change WHERE id = :id");
                        $up_stmt->execute([
                            ':change' => $net_change,
                            ':id'     => $product_id
                        ]);
                        
                        // 2. Log Stock Movement
                        // For stock movements, write the signed quantity or absolute quantity based on log convention
                        // We will write the absolute quantity but record type (In/Out/Damaged/Adjustment) to keep it simple
                        // Or write the net change to see direction clearly. Let's write the signed change for absolute clarity!
                        $m_stmt = $db->prepare("INSERT INTO stock_movements (product_id, type, quantity, reason, created_by) 
                                                VALUES (:prod_id, :type, :qty, :reason, :user_id)");
                        $m_stmt->execute([
                            ':prod_id' => $product_id,
                            ':type'    => $type,
                            ':qty'     => $net_change, // signed net change
                            ':reason'  => $reason,
                            ':user_id' => $_SESSION['user_id']
                        ]);
                        
                        $db->commit();
                        
                        logMessage('INFO', "Manual Stock Adjustment ($type: $net_change) for product ID $product_id by " . $_SESSION['username']);
                        $success = 'Stock adjustment processed successfully.';
                        
                        // Refresh products list to show new stock counts
                        $products = $db->query("SELECT id, name, sku, quantity FROM products ORDER BY name ASC")->fetchAll();
                    }
                }
            } catch (PDOException $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                logMessage('ERROR', "Transaction failed on manual stock adjustment: " . $e->getMessage());
                $error = 'A database error occurred. Failed to process adjustment.';
            }
        }
    }
}
?>

<div class="container mt-2">
    <?php if (!empty($error)): ?>
        <div class="alert alert-glass-danger alert-dismissible fade show mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo sanitize($error); ?>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <div class="alert alert-glass-success alert-dismissible fade show mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> <?php echo sanitize($success); ?>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-7">
            <div class="card glass-card p-4">
                <h3 class="card-title text-light mb-4"><i class="bi bi-arrow-left-right text-primary me-2"></i>Manual Stock Adjustment</h3>
                
                <form action="" method="POST" class="row g-3">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="col-12">
                        <label for="product_id" class="form-label text-muted">Select Product *</label>
                        <select class="form-select glass-select" id="product_id" name="product_id" required>
                            <option value="" disabled <?php echo $selected_product_id === 0 ? 'selected' : ''; ?>>-- Select Product --</option>
                            <?php foreach ($products as $prod): ?>
                                <option value="<?php echo $prod['id']; ?>" <?php echo $selected_product_id === intval($prod['id']) ? 'selected' : ''; ?>>
                                    <?php echo sanitize($prod['name']); ?> (SKU: <?php echo sanitize($prod['sku']); ?>) | Current Stock: <?php echo $prod['quantity']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="type" class="form-label text-muted">Adjustment Type *</label>
                        <select class="form-select glass-select" id="type" name="type" required>
                            <option value="" disabled selected>-- Select Type --</option>
                            <option value="Stock In">Stock In (Addition)</option>
                            <option value="Stock Out">Stock Out (Reduction)</option>
                            <option value="Damaged">Damaged (Reduction)</option>
                            <option value="Adjustment">Stock Adjustment (Custom)</option>
                        </select>
                    </div>
                    
                    <!-- Direction - Only shown when Adjustment type is selected -->
                    <div class="col-md-6 d-none" id="direction-container">
                        <label for="direction" class="form-label text-muted">Adjustment Direction *</label>
                        <select class="form-select glass-select" id="direction" name="direction">
                            <option value="Add" selected>Add to Stock (+)</option>
                            <option value="Subtract">Subtract from Stock (-)</option>
                        </select>
                    </div>
                    
                    <div class="col-md-6" id="quantity-container">
                        <label for="quantity" class="form-label text-muted">Adjustment Quantity *</label>
                        <input type="number" min="1" class="form-control glass-input" id="quantity" name="quantity" required placeholder="Enter quantity">
                    </div>
                    
                    <div class="col-12">
                        <label for="reason" class="form-label text-muted">Adjustment Reason *</label>
                        <input type="text" class="form-control glass-input" id="reason" name="reason" required placeholder="e.g. Audit reconciliation, physical count fix, damaged goods logged">
                    </div>
                    
                    <div class="col-12 mt-4 d-flex justify-content-between">
                        <a href="<?php echo BASE_URL; ?>dashboard.php" class="btn btn-outline-light"><i class="bi bi-x-circle me-1"></i> Cancel</a>
                        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-circle me-1"></i> Process Adjustment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const typeSelect = document.getElementById("type");
        const dirContainer = document.getElementById("direction-container");
        
        typeSelect.addEventListener("change", function() {
            if (this.value === "Adjustment") {
                dirContainer.classList.remove("d-none");
            } else {
                dirContainer.classList.add("d-none");
            }
        });
    });
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
