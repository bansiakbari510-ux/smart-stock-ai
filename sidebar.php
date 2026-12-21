<?php
// Prevent direct access
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit("Direct access forbidden.");
}

$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));

// Helper function to check active menu
function isActive($pages, $current_page, $dir = null, $current_dir = null) {
    if ($dir !== null && $current_dir !== $dir) {
        return '';
    }
    if (is_array($pages)) {
        return in_array($current_page, $pages) ? 'active' : '';
    }
    return $current_page === $pages ? 'active' : '';
}
?>
<div class="sidebar" id="sidebar-wrapper">
    <div class="sidebar-brand">
        <a href="<?php echo BASE_URL; ?>" class="d-flex align-items-center gap-2 text-decoration-none" style="outline: none;">
            <i class="bi bi-cpu-fill text-primary" style="font-size: 1.8rem; color: var(--primary-accent) !important;"></i>
            <span class="brand-name fs-4 tracking-wide" style="color: var(--text-main);">SmartStock <span class="text-primary" style="color: var(--primary-accent) !important;">AI</span></span>
        </a>
    </div>
    
    <ul class="sidebar-menu">
        <li class="sidebar-item <?php echo isActive('dashboard.php', $current_page); ?>">
            <a href="<?php echo BASE_URL; ?>dashboard.php">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        </li>
        
        <li class="sidebar-item <?php echo isActive(['index.php', 'add.php', 'edit.php', 'details.php'], $current_page, 'products', $current_dir); ?>">
            <a href="<?php echo BASE_URL; ?>products/index.php">
                <i class="bi bi-box-seam"></i>
                <span>Products</span>
            </a>
        </li>

        <li class="sidebar-item <?php echo isActive('categories.php', $current_page, 'products', $current_dir); ?>">
            <a href="<?php echo BASE_URL; ?>products/categories.php">
                <i class="bi bi-tags"></i>
                <span>Categories</span>
            </a>
        </li>

        <!-- Staff role hides Supplier and PO management modules -->
        <?php if (isManager()): ?>
            <li class="sidebar-item <?php echo isActive(['index.php', 'add.php', 'edit.php'], $current_page, 'suppliers', $current_dir); ?>">
                <a href="<?php echo BASE_URL; ?>suppliers/index.php">
                    <i class="bi bi-truck"></i>
                    <span>Suppliers</span>
                </a>
            </li>

            <li class="sidebar-item <?php echo isActive(['index.php', 'create.php', 'receive.php'], $current_page, 'purchase_orders', $current_dir); ?>">
                <a href="<?php echo BASE_URL; ?>purchase_orders/index.php">
                    <i class="bi bi-cart"></i>
                    <span>Purchase Orders</span>
                </a>
            </li>
        <?php endif; ?>

        <li class="sidebar-item <?php echo isActive('track.php', $current_page, 'inventory', $current_dir); ?>">
            <a href="<?php echo BASE_URL; ?>inventory/track.php">
                <i class="bi bi-arrow-left-right"></i>
                <span>Stock Adjustments</span>
            </a>
        </li>

        <li class="sidebar-item <?php echo isActive('transactions.php', $current_page, 'inventory', $current_dir); ?>">
            <a href="<?php echo BASE_URL; ?>inventory/transactions.php">
                <i class="bi bi-journal-text"></i>
                <span>Transaction History</span>
            </a>
        </li>

        <li class="sidebar-item <?php echo isActive('index.php', $current_page, 'sales', $current_dir); ?>">
            <a href="<?php echo BASE_URL; ?>sales/index.php">
                <i class="bi bi-receipt"></i>
                <span>Sales History</span>
            </a>
        </li>

        <?php if (isManager()): ?>
            <li class="sidebar-item <?php echo isActive('index.php', $current_page, 'reports', $current_dir); ?>">
                <a href="<?php echo BASE_URL; ?>reports/index.php">
                    <i class="bi bi-graph-up-arrow"></i>
                    <span>Reports & Analytics</span>
                </a>
            </li>
        <?php endif; ?>

        <?php if (isAdmin()): ?>
            <li class="sidebar-item <?php echo isActive('index.php', $current_page, 'admin', $current_dir); ?>">
                <a href="<?php echo BASE_URL; ?>admin/index.php">
                    <i class="bi bi-shield-lock-fill"></i>
                    <span>Admin Dashboard</span>
                </a>
            </li>
            <li class="sidebar-item <?php echo isActive(['users.php', 'add_user.php', 'edit_user.php'], $current_page, 'admin', $current_dir); ?>">
                <a href="<?php echo BASE_URL; ?>admin/users.php">
                    <i class="bi bi-people"></i>
                    <span>Manage Users</span>
                </a>
            </li>
            <li class="sidebar-item <?php echo isActive('contacts.php', $current_page, 'admin', $current_dir); ?>">
                <a href="<?php echo BASE_URL; ?>admin/contacts.php">
                    <i class="bi bi-envelope-paper"></i>
                    <span>Contact Messages</span>
                </a>
            </li>
            <li class="sidebar-item <?php echo isActive('feedbacks.php', $current_page, 'admin', $current_dir); ?>">
                <a href="<?php echo BASE_URL; ?>admin/feedbacks.php">
                    <i class="bi bi-chat-left-text"></i>
                    <span>User Feedbacks</span>
                </a>
            </li>
        <?php endif; ?>
    </ul>
    
    <div class="mt-auto p-4 border-top border-secondary" style="border-color: var(--glass-border) !important;">
        <div class="d-flex align-items-center gap-2 text-muted" style="font-size: 0.85rem;">
            <i class="bi bi-shield-fill-check text-success"></i>
            <span>Session Secure</span>
        </div>
    </div>
</div>
