<?php
$page_title = 'Purchase Orders';
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

// Enforce role permission: Only Admin/Manager can view POs
requireRoles(['Admin', 'Manager']);

require_once dirname(__DIR__) . '/includes/header.php';

try {
    $db = Database::getInstance()->getConnection();
    
    // Fetch all POs with supplier details
    $q = "SELECT po.*, s.name as supplier_name 
          FROM purchase_orders po
          JOIN suppliers s ON po.supplier_id = s.id
          ORDER BY po.created_at DESC";
    $purchase_orders = $db->query($q)->fetchAll();
    
} catch (PDOException $e) {
    logMessage('ERROR', "Database error loading POs: " . $e->getMessage());
    $_SESSION['error_msg'] = 'Failed to load purchase orders.';
    $purchase_orders = [];
}
?>

<div class="container-fluid mt-2">
    <div class="card glass-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="text-light mb-0"><i class="bi bi-cart-fill text-primary me-2"></i>Purchase Orders</h4>
            <a href="create.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Create Purchase Order</a>
        </div>
        
        <div class="table-responsive">
            <table class="table glass-table align-middle">
                <thead>
                    <tr>
                        <th>PO Number</th>
                        <th>Supplier</th>
                        <th>Date Created</th>
                        <th>Status</th>
                        <th class="text-end">Total Amount</th>
                        <th>Date Received</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($purchase_orders)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No purchase orders found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($purchase_orders as $po): ?>
                            <?php 
                            $status_badge = 'badge-glass';
                            if ($po['status'] === 'Received') $status_badge = 'alert-glass-success';
                            if ($po['status'] === 'Cancelled') $status_badge = 'alert-glass-danger';
                            if ($po['status'] === 'Pending') $status_badge = 'alert-glass-warning';
                            ?>
                            <tr>
                                <td class="font-monospace text-light fw-medium"><?php echo sanitize($po['po_number']); ?></td>
                                <td class="fw-semibold text-light"><?php echo sanitize($po['supplier_name']); ?></td>
                                <td class="text-muted" style="font-size: 0.85rem;"><?php echo date('Y-m-d H:i', strtotime($po['created_at'])); ?></td>
                                <td><span class="badge <?php echo $status_badge; ?>"><?php echo $po['status']; ?></span></td>
                                <td class="text-end text-light fw-semibold">₹<?php echo number_format($po['total_amount'], 2); ?></td>
                                <td class="text-muted" style="font-size: 0.85rem;">
                                    <?php echo $po['received_at'] ? date('Y-m-d H:i', strtotime($po['received_at'])) : '-'; ?>
                                </td>
                                <td class="text-end">
                                    <?php if ($po['status'] === 'Pending'): ?>
                                        <div class="d-flex justify-content-end gap-2">
                                            <form action="receive.php" method="POST" onsubmit="return confirm('Do you want to mark this PO as Received? Current stock will automatically increase.');">
                                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                                <input type="hidden" name="action" value="receive">
                                                <input type="hidden" name="id" value="<?php echo $po['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-box-seam me-1"></i> Receive</button>
                                            </form>
                                            
                                            <form action="receive.php" method="POST" onsubmit="return confirm('Are you sure you want to cancel this order?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                                <input type="hidden" name="action" value="cancel">
                                                <input type="hidden" name="id" value="<?php echo $po['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-x-circle"></i> Cancel</button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted" style="font-size: 0.85rem;"><i class="bi bi-check2-all me-1"></i> Processed</span>
                                    <?php endif; ?>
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
