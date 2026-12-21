<?php
$page_title = 'Product Management';
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/header.php';

// Pagination settings
$limit = 10;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Filters
$search = trim($_GET['search'] ?? '');
$category_filter = isset($_GET['category']) ? intval($_GET['category']) : 0;
$sort_by = $_GET['sort_by'] ?? 'name';
$sort_order = $_GET['sort_order'] ?? 'ASC';

// Pagination defaults
$limit = isset($_GET['limit']) ? max(1, intval($_GET['limit'])) : 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Allowed sorting keys
$allowed_sort = [
    'name'       => 'p.name', 
    'sku'        => 'p.sku', 
    'unit_price' => 'p.unit_price', 
    'quantity'   => 'p.quantity'
];
$sort_column = $allowed_sort[$sort_by] ?? 'p.name';
$sort_dir = strtoupper($sort_order) === 'DESC' ? 'DESC' : 'ASC';

try {
    $db = Database::getInstance()->getConnection();
    
    $conditions = [];
    $params = [];
    
    // Fix: Use separate named parameters (:search1 and :search2)
    if (!empty($search)) {
        $conditions[] = "(p.name LIKE :search1 OR p.sku LIKE :search2)";
        $searchTerm = '%' . $search . '%';
        $params[':search1'] = $searchTerm;
        $params[':search2'] = $searchTerm;
    }
    
    if ($category_filter > 0) {
        $conditions[] = "p.category_id = :category_id";
        $params[':category_id'] = $category_filter;
    }
    
    $where_clause = "";
    if (!empty($conditions)) {
        $where_clause = " WHERE " . implode(" AND ", $conditions);
    }

    // 1. Total count query for pagination
    $count_query = "SELECT COUNT(*) FROM products p" . $where_clause;
    $count_stmt = $db->prepare($count_query);
    $count_stmt->execute($params);
    $total_rows = (int) $count_stmt->fetchColumn();
    $total_pages = $total_rows > 0 ? ceil($total_rows / $limit) : 1;
    
    // 2. Main product query
    $query = "SELECT p.*, c.name as category_name, s.name as supplier_name 
              FROM products p
              LEFT JOIN categories c ON p.category_id = c.id
              LEFT JOIN suppliers s ON p.supplier_id = s.id" 
              . $where_clause . 
              " ORDER BY $sort_column $sort_dir LIMIT :limit OFFSET :offset";
              
    $stmt = $db->prepare($query);

    // Bind search and filter parameters
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val, PDO::PARAM_STR);
    }
    
    // Bind integer pagination variables safely
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch categories for dropdown
    $categories = $db->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

} 
catch (PDOException $e) {
    // Log error and handle gracefully
    error_log("Database Error: " . $e->getMessage());
    $products = [];
    $categories = [];
    $total_rows = 0;
    $total_pages = 1;
}
$can_edit = isManager();
?>

<div class="container-fluid mt-2">
    <!-- Search and Filters Panel -->
    <div class="card glass-card p-4 mb-4">
        <form method="GET" action="index.php" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label for="search" class="form-label text-muted">Search SKU or Product Name</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-secondary text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control glass-input" id="search" name="search" value="<?php echo sanitize($search); ?>" placeholder="Type keyword...">
                </div>
            </div>
            
            <div class="col-md-3">
                <label for="category" class="form-label text-muted">Filter by Category</label>
                <select class="form-select glass-select" id="category" name="category">
                    <option value="0">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $category_filter == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo sanitize($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-3">
                <label for="sort_by" class="form-label text-muted">Sort By</label>
                <div class="d-flex gap-2">
                    <select class="form-select glass-select" id="sort_by" name="sort_by">
                        <option value="name" <?php echo $sort_by === 'name' ? 'selected' : ''; ?>>Name</option>
                        <option value="sku" <?php echo $sort_by === 'sku' ? 'selected' : ''; ?>>SKU</option>
                        <option value="unit_price" <?php echo $sort_by === 'unit_price' ? 'selected' : ''; ?>>Price</option>
                        <option value="quantity" <?php echo $sort_by === 'quantity' ? 'selected' : ''; ?>>Stock Level</option>
                    </select>
                    <select class="form-select glass-select" name="sort_order" style="max-width: 90px;">
                        <option value="ASC" <?php echo $sort_order === 'ASC' ? 'selected' : ''; ?>>Asc</option>
                        <option value="DESC" <?php echo $sort_order === 'DESC' ? 'selected' : ''; ?>>Desc</option>
                    </select>
                </div>
            </div>
            
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-filter"></i> Apply</button>
                <a href="index.php" class="btn btn-outline-light" title="Reset Filters"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <!-- Products List Card -->
    <div class="card glass-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="text-light mb-0"><i class="bi bi-box-seam-fill text-primary me-2"></i>Product Catalog</h4>
            <?php if ($can_edit): ?>
                <a href="add.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Add Product</a>
            <?php endif; ?>
        </div>
        
        <div class="table-responsive">
            <table class="table glass-table align-middle">
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Supplier</th>
                        <th class="text-end">Unit Price</th>
                        <th class="text-center">Stock Quantity</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No products found matching the criteria.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $prod): ?>
                            <?php 
                            $is_low = $prod['quantity'] <= $prod['min_stock_level']; 
                            $is_out = $prod['quantity'] == 0;
                            ?>
                            <tr>
                                <td class="font-monospace text-info"><?php echo sanitize($prod['sku']); ?></td>
                                <td class="fw-semibold text-light"><?php echo sanitize($prod['name']); ?></td>
                                <td><span class="badge bg-secondary"><?php echo sanitize($prod['category_name']); ?></span></td>
                                <td class="text-muted"><?php echo sanitize($prod['supplier_name']); ?></td>
                                <td class="text-end fw-medium text-light">₹<?php echo number_format($prod['unit_price'], 2); ?></td>
                                <td class="text-center">
                                    <span class="fw-bold <?php echo $is_out ? 'text-danger' : ($is_low ? 'text-warning' : 'text-success'); ?>">
                                        <?php echo $prod['quantity']; ?>
                                    </span>
                                    <small class="text-muted d-block" style="font-size: 0.75rem;">Min: <?php echo $prod['min_stock_level']; ?></small>
                                </td>
                                <td class="text-center">
                                    <?php if ($is_out): ?>
                                        <span class="badge alert-glass-danger"><i class="bi bi-x-circle me-1"></i> Out of Stock</span>
                                    <?php elseif ($is_low): ?>
                                        <span class="badge alert-glass-warning"><i class="bi bi-exclamation-triangle me-1"></i> Low Stock</span>
                                    <?php else: ?>
                                        <span class="badge alert-glass-success"><i class="bi bi-check-circle me-1"></i> In Stock</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group" role="group">
                                        <a href="details.php?id=<?php echo $prod['id']; ?>" class="btn btn-sm btn-outline-light me-2" title="View Details">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <?php if ($can_edit): ?>
                                            <a href="edit.php?id=<?php echo $prod['id']; ?>" class="btn btn-sm btn-outline-info me-2" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="delete.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this product? All historical logs will be deleted!');">
                                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                                <input type="hidden" name="id" value="<?php echo $prod['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                            </form>
                                        <?php endif; ?>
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
                        <a class="page-link bg-dark border-secondary text-light" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&sort_by=<?php echo $sort_by; ?>&sort_order=<?php echo $sort_order; ?>">Previous</a>
                    </li>
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                            <a class="page-link <?php echo $page == $i ? 'bg-primary border-primary' : 'bg-dark border-secondary text-light'; ?>" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&sort_by=<?php echo $sort_by; ?>&sort_order=<?php echo $sort_order; ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link bg-dark border-secondary text-light" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&sort_by=<?php echo $sort_by; ?>&sort_order=<?php echo $sort_order; ?>">Next</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
