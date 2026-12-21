<?php
$page_title = 'Edit User';
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/header.php';

// Access control: strictly require Admin role
requireRoles(['Superadmin']);

$error = '';
$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

try {
    $db = Database::getInstance()->getConnection();
    
    // Fetch target user data
    $stmt = $db->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $_SESSION['error_msg'] = 'User not found.';
        echo "<script>window.location.href = 'users.php';</script>";
        exit();
    }
} catch (PDOException $e) {
    logMessage('ERROR', "Database error fetching user: " . $e->getMessage());
    $_SESSION['error_msg'] = 'Database error loading user information.';
    echo "<script>window.location.href = 'users.php';</script>";
    exit();
}

$username = $user['username'];
$role = $user['role'];
$status = $user['status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Verify CSRF
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($csrf_token)) {
        $_SESSION['error_msg'] = 'Security verification failed. Invalid CSRF token.';
        header("Location: users.php");
        exit();
    }
    
    $username_input = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $role_input = $_POST['role'] ?? 'Staff';
    $status_input = $_POST['status'] ?? 'Active';
    
    // Safety check: Cannot demote or deactivate self
    $is_self = ($user_id === intval($_SESSION['user_id']));
    
    // Validation
    if (empty($username_input)) {
        $error = 'Username is required.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username_input)) {
        $error = 'Username can only contain letters, numbers, and underscores.';
    } elseif (!empty($password) && strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif (!empty($password) && $password !== $password_confirm) {
        $error = 'Passwords do not match.';
    } elseif ($is_self && $role_input !== $role) {
        $error = 'You cannot change your own role.';
    } elseif ($is_self && $status_input !== 'Active') {
        $error = 'You cannot deactivate your own account.';
    } elseif (!in_array($role_input, ['Superadmin', 'Admin'])) {
        $error = 'Invalid role selected.';
    } elseif (!in_array($status_input, ['Active', 'Inactive'])) {
        $error = 'Invalid status selected.';
    } else {
        try {
            // Check if username is taken by another user
            $check_stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = :username AND id != :id");
            $check_stmt->execute([':username' => $username_input, ':id' => $user_id]);
            if ($check_stmt->fetchColumn() > 0) {
                $error = 'Username is already taken by another user.';
            } else {
                // Perform update
                if (!empty($password)) {
                    // Update username, role, status, and password
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $update_stmt = $db->prepare("UPDATE users SET username = :username, password_hash = :password_hash, role = :role, status = :status WHERE id = :id");
                    $update_stmt->execute([
                        ':username' => $username_input,
                        ':password_hash' => $password_hash,
                        ':role' => $role_input,
                        ':status' => $status_input,
                        ':id' => $user_id
                    ]);
                } else {
                    // Update username, role, status (no password change)
                    $update_stmt = $db->prepare("UPDATE users SET username = :username, role = :role, status = :status WHERE id = :id");
                    $update_stmt->execute([
                        ':username' => $username_input,
                        ':role' => $role_input,
                        ':status' => $status_input,
                        ':id' => $user_id
                    ]);
                }
                
                // If the user modified their own username, update the session
                if ($is_self) {
                    $_SESSION['username'] = $username_input;
                }
                
                logMessage('INFO', "User ID $user_id ('$username_input') updated by " . $_SESSION['username']);
                $_SESSION['success_msg'] = "User settings updated successfully.";
                
                echo "<script>window.location.href = 'users.php';</script>";
                exit();
            }
        } catch (PDOException $e) {
            logMessage('ERROR', "Failed to update user: " . $e->getMessage());
            $error = 'A database error occurred. Failed to update user.';
        }
    }
}
?>

<div class="container-fluid mt-2" style="max-width: 600px;">
    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="users.php" class="btn btn-outline-custom rounded-circle" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;"><i class="bi bi-arrow-left"></i></a>
        <h2 class="h3 text-#54758C m-0">Edit System User</h2>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-glass-danger mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo sanitize($error); ?>
        </div>
    <?php endif; ?>

    <div class="card glass-card p-4">
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <div class="mb-3">
                <label for="username" class="form-label text-muted">Username</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-secondary text-muted"><i class="bi bi-person"></i></span>
                    <input type="text" class="form-control glass-input" id="username" name="username" value="<?php echo sanitize($username); ?>" required placeholder="Enter username...">
                </div>
            </div>
            
            <div class="mb-3">
                <label for="password" class="form-label text-muted">Reset Password <small class="text-secondary">(Leave blank to keep current password)</small></label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-secondary text-muted"><i class="bi bi-lock"></i></span>
                    <input type="password" class="form-control glass-input" id="password" name="password" placeholder="New password (min 6 chars)...">
                </div>
            </div>
            
            <div class="mb-3">
                <label for="password_confirm" class="form-label text-muted">Confirm Reset Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-secondary text-muted"><i class="bi bi-lock-fill"></i></span>
                    <input type="password" class="form-control glass-input" id="password_confirm" name="password_confirm" placeholder="Confirm new password...">
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="role" class="form-label text-muted">Role</label>
                    <select class="form-select glass-select" id="role" name="role" required <?php echo ($user_id === intval($_SESSION['user_id'])) ? 'disabled' : ''; ?>>
                        
                        <option value="Admin" <?php echo $role === 'Admin' ? 'selected' : ''; ?>>Admin</option>
                        <option value="Superadmin" <?php echo $role === 'Superadmin' ? 'selected' : ''; ?>>Superadmin</option>
                    </select>
                    <?php if ($user_id === intval($_SESSION['user_id'])): ?>
                        <input type="hidden" name="role" value="<?php echo $role; ?>">
                        <div class="form-text text-secondary">You cannot change your own role.</div>
                    <?php endif; ?>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="status" class="form-label text-muted">Status</label>
                    <select class="form-select glass-select" id="status" name="status" required <?php echo ($user_id === intval($_SESSION['user_id'])) ? 'disabled' : ''; ?>>
                        <option value="Active" <?php echo $status === 'Active' ? 'selected' : ''; ?>>Active</option>
                        <option value="Inactive" <?php echo $status === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                    <?php if ($user_id === intval($_SESSION['user_id'])): ?>
                        <input type="hidden" name="status" value="Active">
                        <div class="form-text text-secondary">You cannot deactivate yourself.</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-3 mt-4">
                <a href="users.php" class="btn btn-outline-light px-4">Cancel</a>
                <button type="submit" class="btn btn-glow px-4">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
