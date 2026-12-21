<?php
$page_title = 'Add Product';
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce role permission: Only Admin/Manager can add products
requireRoles(['Admin', 'Manager']);


$error = '';
$success = '';

// Form fields values placeholder for sticky forms
$sku = '';
$name = '';
$category_id = 0;
$supplier_id = 0;
$unit_price = 0.00;
$quantity = 0;
$min_stock_level = 10;

try {
    $db = Database::getInstance()->getConnection();
    // Load categories & suppliers for dropdowns
    $categories = $db->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();
    $suppliers = $db->query("SELECT id, name FROM suppliers ORDER BY name ASC")->fetchAll();
} catch (PDOException $e) {
    logMessage('ERROR', "Database error loading dropdowns in add product: " . $e->getMessage());
    $error = 'Failed to load categories or suppliers.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Security verification failed. Invalid token.';
    } else {
        $sku = strtoupper(trim($_POST['sku'] ?? ''));
        $name = trim($_POST['name'] ?? '');
        $category_id = intval($_POST['category_id'] ?? 0);
        $supplier_id = intval($_POST['supplier_id'] ?? 0);
        $unit_price = floatval($_POST['unit_price'] ?? 0.00);
        $quantity = intval($_POST['quantity'] ?? 0);
        $min_stock_level = intval($_POST['min_stock_level'] ?? 10);
        
        // Validation rules
        if (empty($sku) || empty($name) || $category_id <= 0 || $supplier_id <= 0) {
            $error = 'All fields marked with an asterisk (*) are required.';
        } elseif (!preg_match('/^[A-Z0-9\-]{3,30}$/', $sku)) {
            $error = 'SKU must be 3-30 characters long and contain only uppercase letters, numbers, and hyphens.';
        } elseif ($unit_price < 0.01) {
            $error = 'Unit price must be a positive number greater than zero.';
        } elseif ($quantity < 0) {
            $error = 'Initial stock quantity cannot be negative.';
        } elseif ($min_stock_level < 1) {
            $error = 'Minimum stock level must be at least 1.';
        } else {
            try {
                // Check if SKU is unique
                $sku_stmt = $db->prepare("SELECT id FROM products WHERE sku = :sku LIMIT 1");
                $sku_stmt->execute([':sku' => $sku]);
                if ($sku_stmt->fetch()) {
                    $error = 'A product with this SKU already exists.';
                } else {
                    // Start PDO transaction
                    $db->beginTransaction();
                    
                    // 1. Insert Product
                    $p_stmt = $db->prepare("INSERT INTO products (sku, name, category_id, supplier_id, unit_price, quantity, min_stock_level) 
                                            VALUES (:sku, :name, :category_id, :supplier_id, :unit_price, :qty, :min_stock)");
                    $p_stmt->execute([
                        ':sku'          => $sku,
                        ':name'         => $name,
                        ':category_id'  => $category_id,
                        ':supplier_id'  => $supplier_id,
                        ':unit_price'   => $unit_price,
                        ':qty'          => $quantity,
                        ':min_stock'    => $min_stock_level
                    ]);
                    
                    $product_id = $db->lastInsertId();
                    
                    // 2. Log Stock Movement (Stock In if initial qty > 0)
                    if ($quantity > 0) {
                        $m_stmt = $db->prepare("INSERT INTO stock_movements (product_id, type, quantity, reason, created_by) 
                                                VALUES (:prod_id, 'Stock In', :qty, 'Initial Inventory Seeding on creation', :user_id)");
                        $m_stmt->execute([
                            ':prod_id' => $product_id,
                            ':qty'     => $quantity,
                            ':user_id' => $_SESSION['user_id']
                        ]);
                    }
                    
                    $db->commit();
                    
                    logMessage('INFO', "Product '$name' (SKU: $sku) added with initial stock $quantity by " . $_SESSION['username']);
                    $_SESSION['success_msg'] = 'Product added successfully.';
                    
                    header("Location: index.php");
                    exit();
                }
            } catch (PDOException $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                logMessage('ERROR', "Transaction failed adding product: " . $e->getMessage());
                $error = 'Database error occurred. Failed to save product.';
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
                <h3 class="card-title text-light mb-4"><i class="bi bi-plus-circle-fill text-success me-2"></i>Add New Product</h3>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-glass-danger mb-4" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo sanitize($error); ?>
                    </div>
                <?php endif; ?>
                
                <form action="" method="POST" class="row g-3">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="col-md-6">
                        <label for="sku" class="form-label text-muted">SKU (Stock Keeping Unit) *</label>
                        <input type="text" class="form-control glass-input font-monospace" id="sku" name="sku" value="<?php echo sanitize($sku); ?>" placeholder="e.g. TECH-LAP-001" required>
                        <div class="form-text text-muted" style="font-size: 0.72rem;">Only uppercase letters, numbers, and hyphens are allowed.</div>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="name" class="form-label text-muted">Product Name *</label>
                        <input type="text" class="form-control glass-input" id="name" name="name" value="<?php echo sanitize($name); ?>" placeholder="e.g. ProBook Laptop 15\" required>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="category_id" class="form-label text-muted">Category *</label>
                        <select class="form-select glass-select" id="category_id" name="category_id" required>
                            <option value="0" disabled <?php echo $category_id === 0 ? 'selected' : ''; ?>>Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $category_id == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo sanitize($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="supplier_id" class="form-label text-muted">Default Supplier *</label>
                        <select class="form-select glass-select" id="supplier_id" name="supplier_id" required>
                            <option value="0" disabled <?php echo $supplier_id === 0 ? 'selected' : ''; ?>>Select Supplier</option>
                            <?php foreach ($suppliers as $sup): ?>
                                <option value="<?php echo $sup['id']; ?>" <?php echo $supplier_id == $sup['id'] ? 'selected' : ''; ?>>
                                    <?php echo sanitize($sup['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4">
                        <label for="unit_price" class="form-label text-muted">Unit Price (₹) *</label>
                        <input type="number" step="0.01" class="form-control glass-input" id="unit_price" name="unit_price" value="<?php echo htmlspecialchars($unit_price); ?>" required>
                    </div>
                    
                    <div class="col-md-4">
                        <label for="quantity" class="form-label text-muted">Initial Stock Quantity *</label>
                        <input type="number" class="form-control glass-input" id="quantity" name="quantity" value="<?php echo htmlspecialchars($quantity); ?>" required>
                    </div>
                    
                    <div class="col-md-4">
                        <label for="min_stock_level" class="form-label text-muted">Min Stock Level (Alert threshold) *</label>
                        <input type="number" class="form-control glass-input" id="min_stock_level" name="min_stock_level" value="<?php echo htmlspecialchars($min_stock_level); ?>" required>
                    </div>
                    
                    <div class="col-12 mt-4 d-flex justify-content-between">
                        <a href="index.php" class="btn btn-outline-light"><i class="bi bi-arrow-left me-1"></i> Back to Catalog</a>
                        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Save Product</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
