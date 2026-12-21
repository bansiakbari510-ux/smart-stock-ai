<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/db.php';

// If user is already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "dashboard.php");
    exit();
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Verify CSRF Token
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($csrf_token)) {
        logMessage('WARNING', "CSRF verification failed for login attempt. IP: " . $_SERVER['REMOTE_ADDR']);
        $error = 'Invalid request verification token. Please try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        // 2. Simple Brute-Force Mitigation
        if (!isset($_SESSION['login_attempts'])) {
            $_SESSION['login_attempts'] = 0;
            $_SESSION['last_attempt_time'] = time();
        }
        
        // Lockout for 30 seconds after 5 failed attempts
        if ($_SESSION['login_attempts'] >= 5 && (time() - $_SESSION['last_attempt_time'] < 30)) {
            $error = 'Too many failed login attempts. Please wait 30 seconds and try again.';
        } elseif (empty($username) || empty($password)) {
            $error = 'Please enter both username and password.';
        } else {
            try {
                // 3. Database Prepared Statement Query
                $db = Database::getInstance()->getConnection();
                $stmt = $db->prepare("SELECT * FROM users WHERE username = :username LIMIT 1");
                $stmt->execute([':username' => $username]);
                $user = $stmt->fetch();
                
                if ($user && password_verify($password, $user['password_hash'])) {
                    if ($user['status'] !== 'Active') {
                        $error = 'Your account has been deactivated. Please contact an administrator.';
                        logMessage('WARNING', "Deactivated user login attempt: $username");
                    } else {
                        // Successful Login!
                        // Regenerate Session ID to prevent Session Fixation!
                        session_regenerate_id(true);
                        
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['user_role'] = $user['role'];
                        
                        // Reset attempt counters
                        unset($_SESSION['login_attempts']);
                        unset($_SESSION['last_attempt_time']);
                        
                        logMessage('INFO', "User logged in: {$user['username']} (Role: {$user['role']})");
                        header("Location: " . BASE_URL . "dashboard.php");
                        exit();
                    }
                } else {
                    // Log fail and increment retry counter
                    $_SESSION['login_attempts']++;
                    $_SESSION['last_attempt_time'] = time();
                    logMessage('WARNING', "Failed login attempt for username: $username from IP: " . $_SERVER['REMOTE_ADDR']);
                    $error = 'Invalid username or password.';
                }
            } catch (PDOException $e) {
                logMessage('ERROR', "Database error during login: " . $e->getMessage());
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
    <title>Login - SmartStock AI</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Outfit:wght@500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        body {
            margin: 0;
            font-family: 'Inter', sans-serif;
            background-color: #3C5465;
            color: #59788E;
            display: flex;
            min-height: 100vh;
            overflow-x: hidden;
        }

        .split-left {
            flex: 1.1;
            background-color: #BCD4E6;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: flex-start;
            color: #151E3D;
            padding: 8% 10%;
            position: relative;
        }

        .split-left::before {
            content: '';
            position: absolute;
            top: -20%; left: -20%; width: 140%; height: 140%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.35) 0%, transparent 60%);
            z-index: 0;
            pointer-events: none;
        }

        .split-right {
            flex: 0.9;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            background-color: #BCD4E6;
            padding: 40px 24px;
            position: relative;
        }

        .login-box {
            width: 100%;
            max-width: 440px;
            background: #54758C;
            border-radius: 16px;
            padding: 44px 38px;
            box-shadow: 0 16px 40px rgba(21, 30, 61, 0.08);
            border: 1px solid rgba(21, 30, 61, 0.08);
            z-index: 2;
        }

        .brand-logo-left {
            font-family: 'Outfit', sans-serif;
            font-weight: 800;
            font-size: 2.2rem;
            margin-bottom: 24px;
            z-index: 1;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            color: #151E3D;
            text-decoration: none;
            transition: opacity 0.2s ease;
        }

        .brand-logo-left:hover {
            color: #151E3D;
            opacity: 0.9;
        }

        .brand-logo-icon, .brand-logo-accent {
            color: #2E5894;
        }

        .hero-title {
            font-family: 'Outfit', sans-serif;
            font-weight: 800;
            font-size: 3rem;
            line-height: 1.15;
            color: #0f172a;
            margin-bottom: 1.25rem;
            z-index: 1;
        }

        .marketing-text {
            font-size: 1.15rem;
            color: #59788E;
            line-height: 1.65;
            max-width: 460px;
            z-index: 1;
            margin: 0;
        }

        .form-control {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            color: #151E3D;
            border-radius: 10px;
            padding: 14px 16px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            background: #ffffff;
            border-color: #2E5894;
            box-shadow: 0 0 0 4px rgba(46, 88, 148, 0.15);
            outline: none;
            color: #151E3D;
        }

        .input-group-text {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-right: none;
            color: #59788E;
        }

        .btn-glow {
            background: #2E5894;
            color: white;
            border: none;
            box-shadow: 0 4px 14px rgba(46, 88, 148, 0.35);
            transition: all 0.3s ease;
            font-weight: 600;
            border-radius: 10px;
            padding: 14px;
            width: 100%;
            font-size: 1.05rem;
        }

        .btn-glow:hover {
            background: #5D89BA;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(46, 88, 148, 0.45);
            color: white;
        }

        .alert-danger {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #ef4444;
            border-radius: 10px;
            padding: 14px;
            font-size: 0.95rem;
        }

        .text-primary-custom {
            color: #2E5894 !important;
            transition: color 0.2s ease;
        }

        .text-primary-custom:hover {
            color: #151E3D !important;
        }

        @media (max-width: 991px) {
            body {
                flex-direction: column;
                height: auto;
            }
            .split-left {
                padding: 40px 24px 20px;
                align-items: center;
                text-align: center;
            }
            .hero-title {
                font-size: 2.2rem;
            }
            .split-right {
                padding: 20px 24px 40px;
            }
        }
    </style>
</head>
<body>

    <div class="split-left">
        <a href="<?php echo BASE_URL; ?>" class="brand-logo-left">
            <i class="bi bi-cpu-fill brand-logo-icon"></i>
            <span>SmartStock <span class="brand-logo-accent">AI</span></span>
        </a>
        <h1 class="hero-title">
            Predictive Inventory,<br>Optimized by <span style="color: #2E5894;">AI</span>.
        </h1>
        <p class="marketing-text">
            SmartStock AI combines advanced daily sales pattern forecasting with multi-level stock logging to prevent depletion, control margins, and automate supply operations.
        </p>
    </div>

    <div class="split-right">
        <div class="login-box">
            <h2 class="fw-bold mb-2" style="font-family: 'Outfit', sans-serif; color: black;">Welcome Back</h2>
            <p class="mb-4" style="color: black;">Please sign in to your account to continue</p>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger mb-4" role="alert">
                    <i class="bi bi-exclamation-circle-fill me-2"></i> <?php echo sanitize($error); ?>
                </div>
            <?php endif; ?>
            
            <form action="" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="mb-4">
                    <label for="username" class="form-label fw-semibold" style="color: #ffffff;">Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control" id="username" name="username" value="<?php echo sanitize($username); ?>" required style="border-left: none;" placeholder="Enter your username">
                    </div>
                </div>
                
                <div class="mb-4">
                    <div class="d-flex justify-content-between">
                        <label for="password" class="form-label fw-semibold" style="color: #ffffff;">Password</label>
                    </div>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password" required style="border-left: none;" placeholder="Enter your password">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-glow mt-2">Sign In</button>
            </form>
        </div>
    </div>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
