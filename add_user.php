<?php
$page_title = 'Add New User';
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/header.php';

// Access control: strictly require Admin role
requireRoles(['Superadmin']);
$error = '';
$username = '';
$role = 'Staff';
$status = 'Active';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Verify CSRF
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($csrf_token)) {
        $_SESSION['error_msg'] = 'Security verification failed. Invalid CSRF token.';
        header("Location: users.php");
        exit();
    }
    
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $role = $_POST['role'] ?? 'Staff';
    $status = $_POST['status'] ?? 'Active';
    
    // Validation
    if (empty($username) || empty($password) || empty($password_confirm)) {
        $error = 'All fields are required.';
    } elseif ($password !== $password_confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $error = 'Username can only contain letters, numbers, and underscores.';
   } elseif (!in_array($role, ['Superadmin', 'Admin', 'Manager', 'Staff'])) {
        $error = 'Invalid user role selected.';
    } elseif (!in_array($status, ['Active', 'Inactive'])) {
        $error = 'Invalid user status selected.';
    } else {
        try {
            $db = Database::getInstance()->getConnection();
            
            // Check if username already exists
            $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = :username");
            $stmt->execute([':username' => $username]);
            if ($stmt->fetchColumn() > 0) {
                $error = 'Username already exists.';
            } else {
                // Hash the password and insert user
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                
                $insert_stmt = $db->prepare("INSERT INTO users (username, password_hash, role, status) VALUES (:username, :password_hash, :role, :status)");
                $insert_stmt->execute([
                    ':username' => $username,
                    ':password_hash' => $password_hash,
                    ':role' => $role,
                    ':status' => $status
                ]);
                
                logMessage('INFO', "New user '$username' (Role: $role) added by " . $_SESSION['username']);
                $_SESSION['success_msg'] = "User '$username' added successfully.";
                
                // Redirect back to users page
                echo "<script>window.location.href = 'users.php';</script>";
                exit();
            }
        } catch (PDOException $e) {
            logMessage('ERROR', "Failed to add user: " . $e->getMessage());
            $error = 'A database error occurred. Failed to create user.';
        }
    }
}
?>

<div class="container-fluid mt-2" style="max-width: 600px;">
    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="users.php" class="btn btn-outline-custom rounded-circle" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;"><i class="bi bi-arrow-left"></i></a>
        <h2 class="h3 text-#54758C m-0">Add New System User</h2>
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
                <div class="form-text text-muted">Only letters, numbers, and underscores are allowed.</div>
            </div>
            
            <div class="mb-3">
                <label for="password" class="form-label text-muted">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-secondary text-muted"><i class="bi bi-lock"></i></span>
                    <input type="password" class="form-control glass-input" id="password" name="password" required placeholder="Minimum 6 characters...">
                </div>
            </div>
            
            <div class="mb-3">
                <label for="password_confirm" class="form-label text-muted">Confirm Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-secondary text-muted"><i class="bi bi-lock-fill"></i></span>
                    <input type="password" class="form-control glass-input" id="password_confirm" name="password_confirm" required placeholder="Re-enter password...">
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="role" class="form-label text-muted">Role</label>
                    <select class="form-select glass-select" id="role" name="role" required>
    <option value="Staff" <?php echo $role === 'Staff' ? 'selected' : ''; ?>>Staff</option>
    <option value="Manager" <?php echo $role === 'Manager' ? 'selected' : ''; ?>>Manager</option>
    <option value="Admin" <?php echo $role === 'Admin' ? 'selected' : ''; ?>>Admin</option>
<option value="Client" <?php echo $role === 'Client' ? 'selected' : ''; ?>>Client</option>
    <!-- Add your new role here -->
   <option value="Superadmin" <?php echo $role === 'Superadmin' ? 'selected' : ''; ?>>Superadmin</option>
</select>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="status" class="form-label text-muted">Status</label>
                    <select class="form-select glass-select" id="status" name="status" required>
                        <option value="Active" <?php echo $status === 'Active' ? 'selected' : ''; ?>>Active</option>
                        <option value="Inactive" <?php echo $status === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-3 mt-4">
                <a href="users.php" class="btn btn-outline-light px-4">Cancel</a>
                <button type="submit" class="btn btn-primary px-4">Create User</button>
            </div>
        </form>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
