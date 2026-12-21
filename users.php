<?php
$page_title = 'User Management';
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/header.php';

// Access control: strictly require Admin role
requireRoles(['Superadmin']);

// Pagination settings
$limit = 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Filters
$search = trim($_GET['search'] ?? '');
$role_filter = trim($_GET['role'] ?? '');
$status_filter = trim($_GET['status'] ?? '');

try {
    $db = Database::getInstance()->getConnection();
    
    $conditions = [];
    $params = [];
    
    if (!empty($search)) {
        $conditions[] = "username LIKE :search";
        $params[':search'] = '%' . $search . '%';
    }
    
    if (!empty($role_filter)) {
        $conditions[] = "role = :role";
        $params[':role'] = $role_filter;
    }
    
    if (!empty($status_filter)) {
        $conditions[] = "status = :status";
        $params[':status'] = $status_filter;
    }
    
    $where_clause = "";
    if (!empty($conditions)) {
        $where_clause = " WHERE " . implode(" AND ", $conditions);
    }
    
    // 1. Total count query for pagination
    $count_query = "SELECT COUNT(*) FROM users" . $where_clause;
    $count_stmt = $db->prepare($count_query);
    $count_stmt->execute($params);
    $total_rows = (int) $count_stmt->fetchColumn();
    $total_pages = $total_rows > 0 ? ceil($total_rows / $limit) : 1;
    
    // 2. Main users query
    $query = "SELECT id, username, role, status, created_at FROM users" 
              . $where_clause . 
              " ORDER BY username ASC LIMIT :limit OFFSET :offset";
              
    $stmt = $db->prepare($query);
    
    // Bind search and filter parameters
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val, PDO::PARAM_STR);
    }
    
    // Bind integer pagination variables safely
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Database Error in users list: " . $e->getMessage());
    $users = [];
    $total_rows = 0;
    $total_pages = 1;
}

// Handle status toggling directly
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    // Verify CSRF
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($token)) {
        $_SESSION['error_msg'] = 'Security verification failed. Invalid CSRF token.';
        header("Location: users.php");
        exit();
    }
    
    $target_user_id = intval($_POST['user_id'] ?? 0);
    $new_status = $_POST['status'] === 'Active' ? 'Active' : 'Inactive';
    
    // Safety check: prevent Admin from deactivating themselves
    if ($target_user_id === intval($_SESSION['user_id'])) {
        $_SESSION['error_msg'] = 'You cannot deactivate your own account.';
    } else {
        try {
            $stmt = $db->prepare("UPDATE users SET status = :status WHERE id = :id");
            $stmt->execute([':status' => $new_status, ':id' => $target_user_id]);
            logMessage('INFO', "User ID $target_user_id status updated to $new_status by " . $_SESSION['username']);
            $_SESSION['success_msg'] = 'User status updated successfully.';
        } catch (PDOException $e) {
            logMessage('ERROR', "Failed to toggle status: " . $e->getMessage());
            $_SESSION['error_msg'] = 'Failed to update user status.';
        }
    }
    header("Location: users.php");
    exit();
}
?>


    <!-- Search and Filters Panel -->
    <div class="card glass-card p-4 mb-4">
        <form method="GET" action="users.php" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label for="search" class="form-label text-muted">Search Username</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-secondary text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control glass-input" id="search" name="search" value="<?php echo sanitize($search); ?>" placeholder="Username keyword...">
                </div>
            </div>
            
            <div class="col-md-3">
                <label for="role" class="form-label text-muted">Filter by Role</label>
               <select class="form-select glass-select" id="role" name="role">
    <option value="">All Roles</option>
    <option value="Admin" <?php echo $role_filter === 'Admin' ? 'selected' : ''; ?>>Admin</option>
    <option value="Manager" <?php echo $role_filter === 'Manager' ? 'selected' : ''; ?>>Manager</option>
    <option value="Staff" <?php echo $role_filter === 'Staff' ? 'selected' : ''; ?>>Staff</option>
    <!-- Add your new role here -->
    <option value="Superadmin" <?php echo $role_filter === 'Superadmin' ? 'selected' : ''; ?>>Superadmin</option>
 <option value="Client" <?php echo $role_filter === 'Client' ? 'selected' : ''; ?>>Client</option>

</select>
            </div>
            
            <div class="col-md-3">
                <label for="status" class="form-label text-muted">Filter by Status</label>
                <select class="form-select glass-select" id="status" name="status">
                    <option value="">All Statuses</option>
                    <option value="Active" <?php echo $status_filter === 'Active' ? 'selected' : ''; ?>>Active</option>
                    <option value="Inactive" <?php echo $status_filter === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-filter"></i> Apply</button>
                <a href="users.php" class="btn btn-outline-light" title="Reset Filters"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <!-- Users Table Card -->
    <div class="card glass-card p-4">
        <div class="table-responsive">
            <table class="table glass-table align-middle">
                <thead>
                    <tr>
                        <th style="width: 10%;">ID</th>
                        <th style="width: 25%;">Username</th>
                        <th style="width: 20%;">Role</th>
                        <th style="width: 20%;">Status</th>
                        <th style="width: 25%;" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">No users found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td class="fw-semibold text-white"><?php echo sanitize($user['username']); ?></td>
                               <td>
    <?php if ($user['role'] === 'Admin' || $user['role'] === 'Superadmin'): ?>
    <span class="badge bg-danger"><?php echo $user['role']; ?></span>
    <?php elseif ($user['role'] === 'Manager'): ?>
        <span class="badge bg-warning text-dark">Manager</span>
    <?php elseif ($user['role'] === 'Superadmin'): ?>
        <span class="badge bg-primary">Superadmin</span>
    <?php else: ?>
        <span class="badge bg-info text-dark">Staff</span>
    <?php endif; ?>
</td>
                                <td>
                                    <span class="badge <?php echo $user['status'] === 'Active' ? 'bg-success' : 'bg-secondary'; ?>">
                                        <?php echo $user['status']; ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-2">
                                        <!-- Toggle Status Form -->
                                        <form method="POST" action="" class="m-0">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <input type="hidden" name="status" value="<?php echo $user['status'] === 'Active' ? 'Inactive' : 'Active'; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-light" 
                                                    title="<?php echo $user['status'] === 'Active' ? 'Deactivate' : 'Activate'; ?>"
                                                    <?php echo $user['id'] === intval($_SESSION['user_id']) ? 'disabled' : ''; ?>>
                                                <i class="bi <?php echo $user['status'] === 'Active' ? 'bi-toggle-on text-success' : 'bi-toggle-off text-muted'; ?>" style="font-size: 1.2rem;"></i>
                                            </button>
                                        </form>

                                        <!-- Edit Action -->
                                        <a href="edit_user.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-info" title="Edit User">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        <!-- Delete Action (Uses small form post for CSRF check) -->
                                        <form method="POST" action="delete_user.php" class="m-0" onsubmit="return confirm('Are you sure you want to delete user: <?php echo sanitize($user['username']); ?>?');">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                            <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete User"
                                                    <?php echo $user['id'] === intval($_SESSION['user_id']) ? 'disabled' : ''; ?>>
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <nav class="mt-4">
                <ul class="pagination justify-content-center m-0">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link bg-transparent border-secondary text-muted" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role_filter); ?>&status=<?php echo urlencode($status_filter); ?>">
                            <i class="bi bi-chevron-left"></i>
                        </a>
                    </li>
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo $page === $i ? 'active' : ''; ?>">
                            <a class="page-link <?php echo $page === $i ? 'bg-primary border-primary text-white' : 'bg-transparent border-secondary text-muted'; ?>" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role_filter); ?>&status=<?php echo urlencode($status_filter); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link bg-transparent border-secondary text-muted" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role_filter); ?>&status=<?php echo urlencode($status_filter); ?>">
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
