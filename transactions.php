<?php
$page_title = 'Transaction History';
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/header.php';

// Pagination settings
$limit = 15;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$search = trim($_GET['search'] ?? '');
$db = Database::getInstance()->getConnection();

$where_clauses = [];
$params = [];

if (!empty($search)) {
    $where_clauses[] = "(
        COALESCE(p.sku, '') LIKE :s1
        OR COALESCE(p.name, '') LIKE :s2
        OR COALESCE(sm.type, '') LIKE :s3
        OR COALESCE(sm.reason, '') LIKE :s4
        OR COALESCE(u.username, '') LIKE :s5
        OR (u.username IS NULL AND :s6 LIKE '%system%')
    )";

    $params[':s1'] = '%' . $search . '%';
    $params[':s2'] = '%' . $search . '%';
    $params[':s3'] = '%' . $search . '%';
    $params[':s4'] = '%' . $search . '%';
    $params[':s5'] = '%' . $search . '%';
    $params[':s6'] = $search;
}

$where_sql = "";
if (count($where_clauses) > 0) {
    $where_sql = "WHERE " . implode(" AND ", $where_clauses);
}

try {
    // 1. Fetch total count for pagination
    $count_query = "SELECT COUNT(*) 
                    FROM stock_movements sm
                    JOIN products p ON sm.product_id = p.id
                    LEFT JOIN users u ON sm.created_by = u.id
                    $where_sql";
    $count_stmt = $db->prepare($count_query);
    $count_stmt->execute($params);
    $total_rows = $count_stmt->fetchColumn();
    $total_pages = ceil($total_rows / $limit);

    // 2. Main query
    $query = "SELECT sm.*, p.name as product_name, p.sku, COALESCE(u.username, 'System') as username 
              FROM stock_movements sm
              JOIN products p ON sm.product_id = p.id
              LEFT JOIN users u ON sm.created_by = u.id
              $where_sql
              ORDER BY sm.created_at DESC 
              LIMIT $limit OFFSET $offset";
              
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $movements = $stmt->fetchAll();    
} catch (PDOException $e) {
    logMessage('ERROR', "Database error loading stock movements: " . $e->getMessage());
    $_SESSION['error_msg'] = 'Failed to load transaction logs.';
    $movements = [];
    $total_pages = 0;
}
?>

<div class="container-fluid mt-2">
    <!-- Filter Panel -->
    <div class="card glass-card p-4 mb-4">
        <form method="GET" action="transactions.php" class="row g-3 align-items-end">
            <div class="col-md-9">
                <label for="search" class="form-label text-muted">Search Transaction Logs</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-secondary text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control glass-input" id="search" name="search" value="<?php echo sanitize($search); ?>" placeholder="Search by SKU, product name, type, or reason...">
                </div>
            </div>
            
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-filter"></i> Search</button>
                <a href="transactions.php" class="btn btn-outline-light" title="Reset Filters"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <!-- Movements Log Card -->
    <div class="card glass-card p-4">
        <h4 class="text-light mb-3"><i class="bi bi-journal-text text-primary me-2"></i>Stock Movement Logs</h4>
        
        <div class="table-responsive">
            <table class="table glass-table align-middle" style="font-size: 0.92rem;">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>SKU</th>
                        <th>Product Name</th>
                        <th>Type</th>
                        <th class="text-center">Quantity Change</th>
                        <th>Reason / Details</th>
                        <th>Logged By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($movements)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No transactions found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($movements as $mv): ?>
                            <?php 
                            $badge_class = 'badge-glass';
                            $qty_display = $mv['quantity'];
                            
                            // Visual color indicators based on positive/negative net changes
                            if ($mv['quantity'] > 0) {
                                $badge_class = 'alert-glass-success';
                                $qty_display = '+' . $mv['quantity'];
                            } else {
                                $badge_class = 'alert-glass-danger';
                                // It's already negative, so it will print with '-' sign
                            }
                            // Specific tags overrides
                            if ($mv['type'] === 'Damaged') {
                                $badge_class = 'alert-glass-danger';
                            }
                            ?>
                            <tr>
                                <td class="text-muted" style="font-size: 0.82rem;"><?php echo date('Y-m-d H:i:s', strtotime($mv['created_at'])); ?></td>
                                <td class="font-monospace text-info"><?php echo sanitize($mv['sku']); ?></td>
                                <td class="fw-semibold text-light"><?php echo sanitize($mv['product_name']); ?></td>
                                <td>
                                    <span class="badge <?php echo $badge_class; ?>" style="font-size: 0.8rem;"><?php echo $mv['type']; ?></span>
                                </td>
                                <td class="text-center fw-bold <?php echo $mv['quantity'] > 0 ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo $qty_display; ?>
                                </td>
                                <td class="text-muted text-wrap" style="max-width: 250px;"><?php echo sanitize($mv['reason'] ?: '-'); ?></td>
                                <td><?php echo sanitize($mv['username']); ?></td>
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
                        <a class="page-link bg-dark border-secondary text-light" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                    </li>
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                            <a class="page-link <?php echo $page == $i ? 'bg-primary border-primary' : 'bg-dark border-secondary text-light'; ?>" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link bg-dark border-secondary text-light" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">Next</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
