<?php
$page_title = 'Edit Product';
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce role permission: Only Admin/Manager can edit products
requireRoles(['Admin', 'Manager']);


$error = '';
$success = '';
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id <= 0) {
    $_SESSION['error_msg'] = 'Invalid product ID.';
    header("Location: index.php");
    exit();
}

try {
    $db = Database::getInstance()->getConnection();
    
    // Fetch product details
    $p_stmt = $db->prepare("SELECT * FROM products WHERE id = :id LIMIT 1");
    $p_stmt->execute([':id' => $product_id]);
    $product = $p_stmt->fetch();
    
    if (!$product) {
        $_SESSION['error_msg'] = 'Product not found.';
        header("Location: index.php");
        exit();
    }
    
    // Load categories & suppliers for dropdowns
    $categories = $db->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();
    $suppliers = $db->query("SELECT id, name FROM suppliers ORDER BY name ASC")->fetchAll();
} catch (PDOException $e) {
    logMessage('ERROR', "Database error loading product ID $product_id: " . $e->getMessage());
    $_SESSION['error_msg'] = 'Failed to load product details.';
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Security verification failed. Invalid token.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $category_id = intval($_POST['category_id'] ?? 0);
        $supplier_id = intval($_POST['supplier_id'] ?? 0);
        $unit_price = floatval($_POST['unit_price'] ?? 0.00);
        $min_stock_level = intval($_POST['min_stock_level'] ?? 10);
        
        // Validation rules
        if (empty($name) || $category_id <= 0 || $supplier_id <= 0) {
            $error = 'All fields marked with an asterisk (*) are required.';
        } elseif ($unit_price < 0.01) {
            $error = 'Unit price must be a positive number greater than zero.';
        } elseif ($min_stock_level < 1) {
            $error = 'Minimum stock level must be at least 1.';
        } else {
            try {
                // Update Product
                $u_stmt = $db->prepare("UPDATE products 
                                        SET name = :name, category_id = :category_id, supplier_id = :supplier_id, 
                                            unit_price = :unit_price, min_stock_level = :min_stock 
                                        WHERE id = :id");
                $u_stmt->execute([
                    ':name'         => $name,
                    ':category_id'  => $category_id,
                    ':supplier_id'  => $supplier_id,
                    ':unit_price'   => $unit_price,
                    ':min_stock'    => $min_stock_level,
                    ':id'           => $product_id
                ]);
                
                logMessage('INFO', "Product ID $product_id ('$name') updated by " . $_SESSION['username']);
                $_SESSION['success_msg'] = 'Product updated successfully.';
                
                header("Location: index.php");
                exit();
            } catch (PDOException $e) {
                logMessage('ERROR', "Error updating product ID $product_id: " . $e->getMessage());
                $error = 'Database error occurred. Failed to update product.';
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
                <h3 class="card-title text-light mb-4"><i class="bi bi-pencil-square text-info me-2"></i>Edit Product</h3>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-glass-danger mb-4" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo sanitize($error); ?>
                    </div>
                <?php endif; ?>
                
                <form action="" method="POST" class="row g-3">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="col-md-6">
                        <label class="form-label text-muted">SKU (Stock Keeping Unit)</label>
                        <input type="text" class="form-control glass-input font-monospace bg-dark text-muted" value="<?php echo sanitize($product['sku']); ?>" disabled style="opacity: 0.6;">
                        <div class="form-text text-muted" style="font-size: 0.72rem;">SKU code cannot be modified.</div>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="name" class="form-label text-muted">Product Name *</label>
                        <input type="text" class="form-control glass-input" id="name" name="name" value="<?php echo sanitize($product['name']); ?>" required>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="category_id" class="form-label text-muted">Category *</label>
                        <select class="form-select glass-select" id="category_id" name="category_id" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $product['category_id'] == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo sanitize($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="supplier_id" class="form-label text-muted">Default Supplier *</label>
                        <select class="form-select glass-select" id="supplier_id" name="supplier_id" required>
                            <?php foreach ($suppliers as $sup): ?>
                                <option value="<?php echo $sup['id']; ?>" <?php echo $product['supplier_id'] == $sup['id'] ? 'selected' : ''; ?>>
                                    <?php echo sanitize($sup['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4">
                        <label for="unit_price" class="form-label text-muted">Unit Price (₹) *</label>
                        <input type="number" step="0.01" class="form-control glass-input" id="unit_price" name="unit_price" value="<?php echo htmlspecialchars($product['unit_price']); ?>" required>
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label text-muted">Current Stock Quantity</label>
                        <div class="d-flex align-items-center">
                            <input type="text" class="form-control glass-input bg-dark text-muted flex-grow-1" value="<?php echo htmlspecialchars($product['quantity']); ?>" disabled style="opacity: 0.6;">
                            <a href="../inventory/track.php?product_id=<?php echo $product['id']; ?>" class="btn btn-primary btn-sm ms-2" style="white-space: nowrap;"><i class="bi bi-arrow-left-right me-1"></i> Adjust Stock</a>
                        </div>
                        <div class="form-text text-muted" style="font-size: 0.72rem;">Adjust stock via 'Stock Adjustments'.</div>
                    </div>
                    
                    <div class="col-md-4">
                        <label for="min_stock_level" class="form-label text-muted">Min Stock Level (Alert threshold) *</label>
                        <input type="number" class="form-control glass-input" id="min_stock_level" name="min_stock_level" value="<?php echo htmlspecialchars($product['min_stock_level']); ?>" required>
                    </div>
                    
                    <div class="col-12 mt-4 d-flex justify-content-between">
                        <a href="index.php" class="btn btn-outline-light"><i class="bi bi-arrow-left me-1"></i> Back to Catalog</a>
                        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-circle me-1"></i> Update Product</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
