<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';

// If super admin is already logged in, redirect to dashboard
if (isset($_SESSION['super_admin_id'])) {
    header("Location: " . BASE_URL . "super-admin/index.php");
    exit();
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($csrf_token)) {
        logMessage('WARNING', "CSRF verification failed for Super Admin login attempt. IP: " . $_SERVER['REMOTE_ADDR']);
        $error = 'Invalid request verification token. Please try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (!isset($_SESSION['super_login_attempts'])) {
            $_SESSION['super_login_attempts'] = 0;
            $_SESSION['super_last_attempt_time'] = time();
        }
        
        if ($_SESSION['super_login_attempts'] >= 5 && (time() - $_SESSION['super_last_attempt_time'] < 30)) {
            $error = 'Too many failed login attempts. Please wait 30 seconds and try again.';
        } elseif (empty($username) || empty($password)) {
            $error = 'Please enter both username and password.';
        } else {
            try {
                $db = Database::getInstance()->getConnection();
                $stmt = $db->prepare("SELECT * FROM super_admins WHERE username = :username LIMIT 1");
                $stmt->execute([':username' => $username]);
                $super_admin = $stmt->fetch();
                
                if ($super_admin && password_verify($password, $super_admin['password_hash'])) {
                    session_regenerate_id(true);
                    
                    $_SESSION['super_admin_id'] = $super_admin['id'];
                    $_SESSION['super_admin_username'] = $super_admin['username'];
                    
                    unset($_SESSION['super_login_attempts']);
                    unset($_SESSION['super_last_attempt_time']);
                    
                    logMessage('INFO', "Super Admin logged in: {$super_admin['username']}");
                    header("Location: " . BASE_URL . "super-admin/index.php");
                    exit();
                } else {
                    $_SESSION['super_login_attempts']++;
                    $_SESSION['super_last_attempt_time'] = time();
                    logMessage('WARNING', "Failed Super Admin login attempt for username: $username from IP: " . $_SERVER['REMOTE_ADDR']);
                    $error = 'Invalid username or password.';
                }
            } catch (PDOException $e) {
                logMessage('ERROR', "Database error during Super Admin login: " . $e->getMessage());
                $error = 'A system error occurred. Please try again later.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Login - SmartStock AI</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Outfit:wght@500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        body {
            background-color: #BCD4E6;
            color: #334155;
            font-family: 'Inter', sans-serif;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            overflow: hidden;
            position: relative;
        }

        .ambient-glow {
            position: absolute;
            top: 20%;
            left: 20%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(239, 68, 68, 0.15) 0%, transparent 70%);
            z-index: -1;
            filter: blur(80px);
            pointer-events: none;
        }

        .login-container {
            width: 100%;
            max-width: 420px;
            padding: 15px;
            z-index: 1;
        }

        .glass-card {
            background: #151E3D;
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            box-shadow: 0 10px 40px 0 rgba(15, 23, 42, 0.08);
            padding: 40px 30px;
        }

        .brand-logo {
            font-family: 'Outfit', sans-serif;
            font-weight: 800;
            font-size: 2.2rem;
            text-align: center;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            color: #f8fafc !important;
        }

        .glass-input {
            background: #ffffff !important;
            border: 1px solid rgba(148, 163, 184, 0.25) !important;
            color: #334155 !important;
            border-radius: 8px !important;
            padding: 12px 14px;
            transition: all 0.3s ease;
        }

        .glass-input:focus {
            background: #76ABDF !important;
            border-color: #64748b !important;
            box-shadow: 0 0 10px rgba(148, 163, 184, 0.2) !important;
            outline: none;
        }

        .btn-glow {
            background: #ef4444;
            color: white;
            border: none;
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.2);
            transition: all 0.3s ease;
            font-weight: 600;
            border-radius: 8px;
            padding: 12px;
            width: 100%;
        }

        .btn-glow:hover {
            background: #dc2626;
            color: white;
            box-shadow: 0 6px 20px rgba(239, 68, 68, 0.3);
            transform: translateY(-1px);
        }

        .alert-glass-danger {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #ef4444;
            border-radius: 8px;
            padding: 12px;
            font-size: 0.9rem;
        }

        .text-primary {
            color: #ef4444 !important;
        }
        
        .text-muted {
            color: #94a3b8 !important;
        }
    </style>
</head>
<body>

    <div class="ambient-glow"></div>

    <div class="login-container">
        <div class="glass-card">
            <div class="brand-logo">
                <i class="bi bi-shield-lock-fill text-primary" style="font-size: 2.2rem;"></i>
                <span>Super <span class="text-primary">Admin</span></span>
            </div>
            
            <h5 class="text-center text-muted mb-4">SmartStock AI Platform Control</h5>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-glass-danger mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo sanitize($error); ?>
                </div>
            <?php endif; ?>
            
            <form action="" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="mb-3">
                    <label for="username" class="form-label text-muted">Username</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-secondary text-muted" style="border-right: none;"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control glass-input" id="username" name="username" value="<?php echo sanitize($username); ?>" required style="border-left: none;">
                    </div>
                </div>
                
                <div class="mb-4">
                    <label for="password" class="form-label text-muted">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-secondary text-muted" style="border-right: none;"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control glass-input" id="password" name="password" required style="border-left: none;">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-glow">Sign In</button>
            </form>
            
            <div class="text-center mt-4 text-muted" style="font-size: 0.85rem;">
                <p class="mb-0">&copy; <?php echo date('Y'); ?> SmartStock AI. All rights reserved.</p>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
