<?php
require_once __DIR__ . '/config/config.php';

// Set response code
http_response_code(404);

$is_logged_in = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Page Not Found | <?php echo APP_NAME; ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        :root {
            --bg-color: #0c0e14;
            --card-color: #12151e;
            --glass-card: rgba(255, 255, 255, 0.03);
            --glass-border: rgba(255, 255, 255, 0.08);
            --primary-accent: #6c5ce7;
            --primary-glow: rgba(108, 92, 231, 0.2);
            --secondary-accent: #00cec9;
            --text-main: #f5f6fa;
            --text-muted: #8b949e;
        }

        body {
            background-color: var(--bg-color);
            color: var(--text-main);
            font-family: 'Inter', sans-serif;
            overflow-x: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
        }

        /* Ambient background glow effects */
        .ambient-glow {
            position: absolute;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, var(--primary-glow) 0%, transparent 70%);
            z-index: -1;
            filter: blur(80px);
            pointer-events: none;
        }

        .glow-1 {
            top: 20%;
            left: 20%;
        }

        .glow-2 {
            bottom: 20%;
            right: 20%;
            background: radial-gradient(circle, rgba(0, 206, 201, 0.15) 0%, transparent 70%);
        }

        /* Glassmorphic Card */
        .error-card {
            background: var(--glass-card);
            backdrop-filter: blur(16px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 3rem;
            max-width: 500px;
            width: 90%;
            text-align: center;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
            transform: translateY(0);
            transition: all 0.3s ease;
        }

        .error-card:hover {
            border-color: rgba(108, 92, 231, 0.3);
            box-shadow: 0 20px 40px rgba(108, 92, 231, 0.1);
        }

        .error-code {
            font-size: 6rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary-accent), var(--secondary-accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            line-height: 1;
            margin-bottom: 1rem;
            letter-spacing: -2px;
            animation: pulse-glow 2s infinite alternate;
        }

        .error-icon {
            font-size: 3.5rem;
            color: var(--secondary-accent);
            margin-bottom: 1.5rem;
            display: inline-block;
        }

        .btn-glass-primary {
            background: linear-gradient(135deg, var(--primary-accent), #5b4cc4);
            border: none;
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-glass-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px var(--primary-glow);
            color: white;
        }

        .btn-glass-secondary {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--glass-border);
            color: var(--text-main);
            padding: 0.75rem 2rem;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-glass-secondary:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.2);
            color: var(--text-main);
        }

        @keyframes pulse-glow {
            from {
                filter: drop-shadow(0 0 2px rgba(108, 92, 231, 0.2));
            }
            to {
                filter: drop-shadow(0 0 12px rgba(108, 92, 231, 0.6));
            }
        }
    </style>
</head>
<body>
    <div class="ambient-glow glow-1"></div>
    <div class="ambient-glow glow-2"></div>

    <div class="error-card">
        <div class="error-icon">
            <i class="bi bi-exclamation-triangle"></i>
        </div>
        <div class="error-code">404</div>
        <h2 class="mb-3">Page Not Found</h2>
        <p class="text-muted mb-4">
            The page you are looking for might have been removed, had its name changed, or is temporarily unavailable.
        </p>
        <div class="d-flex flex-column flex-sm-row justify-content-center gap-3">
            <?php if ($is_logged_in): ?>
                <a href="<?php echo BASE_URL; ?>dashboard.php" class="btn-glass-primary">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
            <?php else: ?>
                <a href="<?php echo BASE_URL; ?>index.php" class="btn-glass-primary">
                    <i class="bi bi-house-door"></i> Home
                </a>
                <a href="<?php echo BASE_URL; ?>auth/login.php" class="btn-glass-secondary">
                    <i class="bi bi-box-arrow-in-right"></i> Login
                </a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
