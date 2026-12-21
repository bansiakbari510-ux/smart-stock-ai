<?php
$page_title = 'Supplier Management';
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce role permission: Only Admin/Manager can manage suppliers
requireRoles(['Admin', 'Manager']);

require_once dirname(__DIR__) . '/includes/header.php';

try {
    $db = Database::getInstance()->getConnection();
    // Load suppliers with count of products they supply
    $q = "SELECT s.*, COUNT(p.id) as product_count 
          FROM suppliers s 
          LEFT JOIN products p ON s.id = p.supplier_id 
          GROUP BY s.id 
          ORDER BY s.name ASC";
    $suppliers = $db->query($q)->fetchAll();
} catch (PDOException $e) {
    logMessage('ERROR', "Error fetching suppliers: " . $e->getMessage());
    $_SESSION['error_msg'] = 'Failed to load suppliers.';
    $suppliers = [];
}
?>

<div class="container-fluid mt-2">
    <div class="card glass-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="text-light mb-0"><i class="bi bi-truck-flatbed text-primary me-2"></i>Registered Suppliers</h4>
            <a href="add.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Add Supplier</a>
        </div>
        
        <div class="table-responsive">
            <table class="table glass-table align-middle">
                <thead>
                    <tr>
                        <th>Supplier Name</th>
                        <th>Contact Person</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th class="text-center">Supplied Products</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($suppliers)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No suppliers found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($suppliers as $sup): ?>
                            <tr>
                                <td class="fw-semibold text-light"><?php echo sanitize($sup['name']); ?></td>
                                <td class="text-light"><?php echo sanitize($sup['contact_name'] ?: '-'); ?></td>
                                <td>
                                    <?php if ($sup['email']): ?>
                                        <a href="mailto:<?php echo sanitize($sup['email']); ?>" class="text-info text-decoration-none">
                                            <i class="bi bi-envelope me-1"></i><?php echo sanitize($sup['email']); ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted"><?php echo sanitize($sup['phone'] ?: '-'); ?></td>
                                <td class="text-muted text-wrap" style="max-width: 200px;"><?php echo sanitize($sup['address'] ?: '-'); ?></td>
                                <td class="text-center"><span class="badge bg-secondary rounded-pill"><?php echo $sup['product_count']; ?></span></td>
                                <td class="text-end">
                                    <div class="btn-group" role="group">
                                        <a href="edit.php?id=<?php echo $sup['id']; ?>" class="btn btn-sm btn-outline-info me-2" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form action="delete.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this supplier? This action will fail if products are linked.');">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                            <input type="hidden" name="id" value="<?php echo $sup['id']; ?>">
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
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
