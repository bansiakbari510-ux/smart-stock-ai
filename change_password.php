<?php
$page_title = 'Change Password';
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/header.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Verify CSRF Token
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($csrf_token)) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // 2. Validate Inputs
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = 'All fields are required.';
        } elseif ($new_password !== $confirm_password) {
            $error = 'New password and confirm password do not match.';
        } elseif (strlen($new_password) < 8) {
            $error = 'New password must be at least 8 characters long.';
        } elseif (!preg_match('/[A-Z]/', $new_password) || !preg_match('/[a-z]/', $new_password) || !preg_match('/[0-9]/', $new_password)) {
            $error = 'New password must contain at least one uppercase letter, one lowercase letter, and one number.';
        } else {
            try {
                $db = Database::getInstance()->getConnection();
                
                // Fetch current password hash from DB
                $stmt = $db->prepare("SELECT password_hash FROM users WHERE id = :id LIMIT 1");
                $stmt->execute([':id' => $_SESSION['user_id']]);
                $user = $stmt->fetch();
                
                if ($user && password_verify($current_password, $user['password_hash'])) {
                    // Update password in DB
                    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $update_stmt = $db->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
                    $update_stmt->execute([
                        ':hash' => $new_hash,
                        ':id'   => $_SESSION['user_id']
                    ]);
                    
                    logMessage('INFO', "Password changed successfully for user: " . $_SESSION['username']);
                    $success = 'Password changed successfully.';
                } else {
                    $error = 'Current password is incorrect.';
                }
            } catch (PDOException $e) {
                logMessage('ERROR', "Database error during password change: " . $e->getMessage());
                $error = 'A system error occurred. Please try again.';
            }
        }
    }
}
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card glass-card p-4">
                <h3 class="card-title text-light mb-4"><i class="bi bi-key-fill text-warning me-2"></i>Update Password</h3>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-glass-danger mb-4" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo sanitize($error); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-glass-success mb-4" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i> <?php echo sanitize($success); ?>
                    </div>
                <?php endif; ?>
                
                <form action="" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="mb-3">
                        <label for="current_password" class="form-label text-muted">Current Password</label>
                        <input type="password" class="form-control glass-input" id="current_password" name="current_password" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="new_password" class="form-label text-muted">New Password</label>
                        <input type="password" class="form-control glass-input" id="new_password" name="new_password" required>
                        <div class="form-text text-muted" style="font-size: 0.75rem;">Must be at least 8 characters, with 1 uppercase, 1 lowercase, and 1 number.</div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="confirm_password" class="form-label text-muted">Confirm New Password</label>
                        <input type="password" class="form-control glass-input" id="confirm_password" name="confirm_password" required>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center">
                        <a href="<?php echo BASE_URL; ?>dashboard.php" class="btn btn-outline-light"><i class="bi bi-arrow-left me-1"></i> Cancel</a>
                        <button type="submit" class="btn btn-glow px-4">Change Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
