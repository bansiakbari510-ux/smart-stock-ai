<?php
$page_title = 'Edit Sale';
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce login
requireLogin();

$error = '';
$success = '';
$sale = null;

$db = Database::getInstance()->getConnection();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    $_SESSION['error_msg'] = 'Invalid sale ID.';
    header("Location: index.php");
    exit();
}

try {
    // Fetch sale record along with the product info
    $sale_stmt = $db->prepare("SELECT sh.*, p.name as product_name, p.sku as product_sku, p.quantity as current_stock 
                               FROM sales_history sh 
                               JOIN products p ON sh.product_id = p.id 
                               WHERE sh.id = :id LIMIT 1");
    $sale_stmt->execute([':id' => $id]);
    $sale = $sale_stmt->fetch();

    if (!$sale) {
        $_SESSION['error_msg'] = 'Sale record not found.';
        header("Location: index.php");
        exit();
    }

    // Load products list for dropdown selection
    $products = $db->query("SELECT id, name, sku, unit_price, quantity FROM products ORDER BY name ASC")->fetchAll();
} catch (PDOException $e) {
    logMessage('ERROR', "Database error loading data in edit sale: " . $e->getMessage());
    $_SESSION['error_msg'] = 'Database error loading sale record.';
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Security verification failed. Invalid token.';
    } else {
        $new_product_id = intval($_POST['product_id'] ?? 0);
        $new_qty = intval($_POST['quantity'] ?? 0);
        $new_price = floatval($_POST['unit_price'] ?? 0.00);
        $new_date = trim($_POST['sale_date'] ?? '');

        $old_product_id = intval($sale['product_id']);
        $old_qty = intval($sale['quantity']);

        // Validation rules
        if ($new_product_id <= 0 || $new_qty <= 0 || $new_price <= 0 || empty($new_date)) {
            $error = 'All fields are required and must have valid positive values.';
        } else {
            try {
                // Check new product details
                $prod_stmt = $db->prepare("SELECT name, quantity FROM products WHERE id = :id LIMIT 1");
                $prod_stmt->execute([':id' => $new_product_id]);
                $new_product = $prod_stmt->fetch();

                if (!$new_product) {
                    $error = 'Selected product does not exist.';
                } else {
                    $has_sufficient_stock = true;

                    if ($old_product_id === $new_product_id) {
                        // Same product, check if the net increase in quantity is available
                        $net_change = $new_qty - $old_qty;
                        $available_stock = intval($new_product['quantity']);
                        if ($net_change > 0 && $available_stock < $net_change) {
                            $has_sufficient_stock = false;
                            $error = "Insufficient stock. Only " . $available_stock . " additional units available of '" . $new_product['name'] . "' (needed " . $net_change . ").";
                        }
                    } else {
                        // Different product, check if the entire new quantity is available in new product stock
                        $new_available_stock = intval($new_product['quantity']);
                        if ($new_available_stock < $new_qty) {
                            $has_sufficient_stock = false;
                            $error = "Insufficient stock. Only " . $new_available_stock . " units available of '" . $new_product['name'] . "' (needed " . $new_qty . ").";
                        }
                    }

                    if ($has_sufficient_stock) {
                        // Begin transaction
                        $db->beginTransaction();

                        if ($old_product_id === $new_product_id) {
                            // Lock product row to prevent race conditions
                            $lock_stmt = $db->prepare("SELECT quantity FROM products WHERE id = :id FOR UPDATE");
                            $lock_stmt->execute([':id' => $new_product_id]);
                            $db_stock = intval($lock_stmt->fetchColumn());

                            $net_change = $new_qty - $old_qty;
                            if ($net_change > 0 && $db_stock < $net_change) {
                                $db->rollBack();
                                $error = "Insufficient stock. Product stock changed. Update failed.";
                            } else {
                                // Update product quantity
                                $p_update = $db->prepare("UPDATE products SET quantity = quantity - :net_change WHERE id = :id");
                                $p_update->execute([
                                    ':net_change' => $net_change,
                                    ':id'         => $new_product_id
                                ]);

                                // Update sales history record
                                $sh_update = $db->prepare("UPDATE sales_history SET quantity = :qty, unit_price = :price, sale_date = :sdate WHERE id = :id");
                                $sh_update->execute([
                                    ':qty'   => $new_qty,
                                    ':price' => $new_price,
                                    ':sdate' => $new_date,
                                    ':id'    => $id
                                ]);

                                // Log stock movement
                                if ($net_change !== 0) {
                                    $m_stmt = $db->prepare("INSERT INTO stock_movements (product_id, type, quantity, reference_id, reason, created_by) 
                                                            VALUES (:product_id, :type, :qty, :ref_id, :reason, :user_id)");
                                    $m_stmt->execute([
                                        ':product_id' => $new_product_id,
                                        ':type'        => $net_change > 0 ? 'Stock Out' : 'Adjustment',
                                        ':qty'        => abs($net_change),
                                        ':ref_id'     => $id,
                                        ':reason'     => "Sale ID $id updated. Qty changed from $old_qty to $new_qty",
                                        ':user_id'    => $_SESSION['user_id']
                                    ]);
                                }

                                $db->commit();
                                $_SESSION['success_msg'] = 'Sale record updated successfully.';
                                header("Location: index.php");
                                exit();
                            }
                        } else {
                            // Lock both product rows
                            $lock_stmt1 = $db->prepare("SELECT quantity FROM products WHERE id = :id FOR UPDATE");
                            $lock_stmt1->execute([':id' => $old_product_id]);
                            
                            $lock_stmt2 = $db->prepare("SELECT quantity FROM products WHERE id = :id FOR UPDATE");
                            $lock_stmt2->execute([':id' => $new_product_id]);
                            $db_stock_new = intval($lock_stmt2->fetchColumn());

                            if ($db_stock_new < $new_qty) {
                                $db->rollBack();
                                $error = "Insufficient stock of new product. Update failed.";
                            } else {
                                // 1. Restore stock to old product
                                $p_old_restore = $db->prepare("UPDATE products SET quantity = quantity + :old_qty WHERE id = :old_id");
                                $p_old_restore->execute([
                                    ':old_qty' => $old_qty,
                                    ':old_id'  => $old_product_id
                                ]);

                                // 2. Deduct stock from new product
                                $p_new_deduct = $db->prepare("UPDATE products SET quantity = quantity - :new_qty WHERE id = :new_id");
                                $p_new_deduct->execute([
                                    ':new_qty' => $new_qty,
                                    ':new_id'  => $new_product_id
                                ]);

                                // 3. Update sales history
                                $sh_update = $db->prepare("UPDATE sales_history SET product_id = :prod_id, quantity = :qty, unit_price = :price, sale_date = :sdate WHERE id = :id");
                                $sh_update->execute([
                                    ':prod_id' => $new_product_id,
                                    ':qty'     => $new_qty,
                                    ':price'   => $new_price,
                                    ':sdate'   => $new_date,
                                    ':id'      => $id
                                ]);

                                // 4. Log stock movement for old product (Stock In / Return)
                                $m_old = $db->prepare("INSERT INTO stock_movements (product_id, type, quantity, reference_id, reason, created_by) 
                                                       VALUES (:product_id, 'Stock In', :qty, :ref_id, :reason, :user_id)");
                                $m_old->execute([
                                    ':product_id' => $old_product_id,
                                    ':qty'        => $old_qty,
                                    ':ref_id'     => $id,
                                    ':reason'     => "Return due to product change on Sale ID $id",
                                    ':user_id'    => $_SESSION['user_id']
                                ]);

                                // 5. Log stock movement for new product (Stock Out)
                                $m_new = $db->prepare("INSERT INTO stock_movements (product_id, type, quantity, reference_id, reason, created_by) 
                                                       VALUES (:product_id, 'Stock Out', :qty, :ref_id, :reason, :user_id)");
                                $m_new->execute([
                                    ':product_id' => $new_product_id,
                                    ':qty'        => $new_qty,
                                    ':ref_id'     => $id,
                                    ':reason'     => "Deduction due to product change on Sale ID $id",
                                    ':user_id'    => $_SESSION['user_id']
                                ]);

                                $db->commit();
                                $_SESSION['success_msg'] = 'Sale record updated successfully.';
                                header("Location: index.php");
                                exit();
                            }
                        }
                    }
                }
            } catch (PDOException $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                logMessage('ERROR', "Transaction failed updating sale: " . $e->getMessage());
                $error = 'Database error occurred. Failed to update sale.';
            }
        }
    }
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container mt-2">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card glass-card p-4">
                <h3 class="card-title text-light mb-4"><i class="bi bi-pencil-square text-info me-2"></i>Edit Sale Record</h3>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-glass-danger mb-4" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo sanitize($error); ?>
                    </div>
                <?php endif; ?>
                
                <form action="" method="POST" class="row g-3">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="col-md-12">
                        <label for="product_id" class="form-label text-muted">Select Product *</label>
                        <select class="form-select glass-select" id="product_id" name="product_id" required>
                            <?php foreach ($products as $prod): ?>
                                <option value="<?php echo $prod['id']; ?>" 
                                        data-price="<?php echo $prod['unit_price']; ?>" 
                                        data-stock="<?php echo $prod['quantity']; ?>"
                                        <?php echo intval($sale['product_id']) === $prod['id'] ? 'selected' : ''; ?>>
                                    <?php echo sanitize($prod['name']); ?> (SKU: <?php echo sanitize($prod['sku']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="stock-info" class="form-text text-muted mt-1" style="font-size: 0.8rem;"></div>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="quantity" class="form-label text-muted">Quantity Sold *</label>
                        <input type="number" min="1" class="form-control glass-input" id="quantity" name="quantity" value="<?php echo htmlspecialchars($sale['quantity']); ?>" required>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="unit_price" class="form-label text-muted">Unit Price (₹) *</label>
                        <input type="number" step="0.01" min="0.01" class="form-control glass-input" id="unit_price" name="unit_price" value="<?php echo htmlspecialchars($sale['unit_price']); ?>" required>
                    </div>
                    
                    <div class="col-md-12">
                        <label for="sale_date" class="form-label text-muted">Sale Date *</label>
                        <input type="date" class="form-control glass-input" id="sale_date" name="sale_date" value="<?php echo sanitize($sale['sale_date']); ?>" required>
                    </div>
                    
                    <div class="col-12 mt-4 d-flex justify-content-between">
                        <a href="index.php" class="btn btn-outline-light"><i class="bi bi-arrow-left me-1"></i> Back to History</a>
                        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Update Sale</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var productSelect = document.getElementById('product_id');
    var priceInput = document.getElementById('unit_price');
    var stockInfo = document.getElementById('stock-info');
    var qtyInput = document.getElementById('quantity');
    
    // Store original sale info
    var originalProductId = <?php echo intval($sale['product_id']); ?>;
    var originalQty = <?php echo intval($sale['quantity']); ?>;

    function updateProductDetails() {
        var selectedOption = productSelect.options[productSelect.selectedIndex];
        if (!selectedOption || selectedOption.value == '0') {
            stockInfo.textContent = '';
            return;
        }

        var price = selectedOption.getAttribute('data-price');
        var stock = parseInt(selectedOption.getAttribute('data-stock') || '0');
        var selectedProductId = parseInt(productSelect.value);

        // Calculate actual available stock considering the current sale's quantity
        var effectiveStock = stock;
        if (selectedProductId === originalProductId) {
            effectiveStock += originalQty; // The original quantity is currently deducted, so we add it back to show true availability
        }

        // Display current available stock info
        stockInfo.textContent = 'Available Stock: ' + stock + ' units' + 
            (selectedProductId === originalProductId ? ' (' + effectiveStock + ' total available including current sale)' : '');
            
        if (effectiveStock <= 0) {
            stockInfo.className = 'form-text text-danger fw-bold mt-1';
        } else if (effectiveStock <= 10) {
            stockInfo.className = 'form-text text-warning fw-bold mt-1';
        } else {
            stockInfo.className = 'form-text text-success fw-bold mt-1';
        }

        qtyInput.max = effectiveStock;
    }

    productSelect.addEventListener('change', function() {
        var selectedOption = this.options[this.selectedIndex];
        if (selectedOption) {
            var price = selectedOption.getAttribute('data-price');
            priceInput.value = price ? parseFloat(price).toFixed(2) : '';
        }
        updateProductDetails();
    });
    
    // Run once on load
    updateProductDetails();
});
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
