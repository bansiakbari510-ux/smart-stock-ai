<?php
require_once __DIR__ . '/config/config.php';

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SmartStock AI - Project Changes Log">
    <title>Project Changes - SmartStock AI</title>
    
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
            --primary-glow: rgba(108, 92, 231, 0.4);
            --secondary-accent: #00cec9;
            --secondary-glow: rgba(0, 206, 201, 0.3);
            --text-main: #f5f6fa;
            --text-muted: #8b949e;
        }

        body {
            background-color: var(--bg-color);
            color: var(--text-main);
            font-family: 'Inter', sans-serif;
            overflow-x: hidden;
        }

        h1, h2, h3, h4, h5, h6, .brand-name {
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
        }

        /* Ambient background glow effects */
        .ambient-glow-1 {
            position: absolute;
            top: 5%;
            left: 10%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, var(--primary-glow) 0%, transparent 70%);
            z-index: -1;
            filter: blur(80px);
            pointer-events: none;
        }

        .ambient-glow-2 {
            position: absolute;
            top: 40%;
            right: 5%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, var(--secondary-glow) 0%, transparent 70%);
            z-index: -1;
            filter: blur(100px);
            pointer-events: none;
        }

        /* Navbar Styling */
        .navbar-glass {
            background: rgba(12, 14, 20, 0.7);
            backdrop-filter: blur(16px);
            border-bottom: 1px solid var(--glass-border);
            transition: all 0.3s ease;
        }

        .navbar-brand {
            font-family: 'Outfit', sans-serif;
            font-weight: 800;
            font-size: 1.6rem;
            letter-spacing: -0.5px;
        }

        .nav-link {
            color: var(--text-muted);
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .nav-link:hover, .nav-link.active {
            color: var(--text-main);
        }

        /* Glassmorphic Components */
        .glass-card {
            background: var(--glass-card);
            backdrop-filter: blur(12px);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.4);
            transition: transform 0.3s cubic-bezier(0.165, 0.84, 0.44, 1), border-color 0.3s ease, box-shadow 0.3s ease;
        }

        .glass-card:hover {
            transform: translateY(-2px);
            border-color: rgba(0, 206, 201, 0.3);
            box-shadow: 0 12px 40px 0 rgba(0, 206, 201, 0.1);
        }

        .hero-title {
            font-size: 3.2rem;
            line-height: 1.15;
            background: linear-gradient(135deg, #ffffff 40%, #00cec9 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 800;
        }

        .badge-premium {
            background: rgba(0, 206, 201, 0.1);
            border: 1px solid rgba(0, 206, 201, 0.3);
            color: var(--secondary-accent);
            padding: 8px 16px;
            border-radius: 30px;
            font-size: 0.85rem;
            font-weight: 600;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
        }

        .btn-glow-primary {
            background: var(--primary-accent);
            color: white;
            border: 1px solid transparent;
            box-shadow: 0 4px 20px var(--primary-glow);
            transition: all 0.3s ease;
            font-weight: 600;
            border-radius: 10px;
            padding: 12px 28px;
        }

        .btn-glow-primary:hover {
            background: #5b4cc4;
            color: white;
            box-shadow: 0 6px 24px rgba(108, 92, 231, 0.6);
            transform: translateY(-2px);
        }

        .btn-glow-secondary {
            background: rgba(255, 255, 255, 0.05);
            color: var(--text-main);
            border: 1px solid var(--glass-border);
            transition: all 0.3s ease;
            font-weight: 600;
            border-radius: 10px;
            padding: 12px 28px;
        }

        .btn-glow-secondary:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-color: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }

        .change-timeline {
            border-left: 2px solid var(--glass-border);
            padding-left: 24px;
            margin-left: 12px;
        }

        .timeline-item {
            position: relative;
            margin-bottom: 30px;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: -33px;
            top: 4px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: var(--secondary-accent);
            border: 3px solid var(--bg-color);
            box-shadow: 0 0 8px var(--secondary-glow);
        }

        .file-badge {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--glass-border);
            color: var(--text-main);
            font-family: monospace;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.9rem;
        }

        .action-badge-modify {
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            color: #ffc107;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .action-badge-new {
            background: rgba(40, 167, 69, 0.1);
            border: 1px solid rgba(40, 167, 69, 0.3);
            color: #28a745;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .hover-light {
            transition: color 0.2s ease;
        }
        .hover-light:hover {
            color: #ffffff !important;
        }
    </style>
</head>
<body>

    <div class="ambient-glow-1"></div>
    <div class="ambient-glow-2"></div>

    <!-- Navigation Header -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-glass sticky-top py-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 text-white" href="index.php" id="nav-logo">
                <i class="bi bi-cpu-fill text-primary" style="color: var(--primary-accent) !important;"></i>
                <span>SmartStock <span style="color: var(--primary-accent);">AI</span></span>
            </a>
            
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item"><a class="nav-link px-3" href="index.php#features" id="link-features">Features</a></li>
                    <li class="nav-item"><a class="nav-link px-3" href="index.php#simulator" id="link-sim">Interactive Sim</a></li>
                    <li class="nav-item"><a class="nav-link px-3" href="index.php#techstack" id="link-tech">Technology</a></li>
                    <li class="nav-item"><a class="nav-link px-3" href="index.php#project-pages" id="link-pages">System Pages</a></li>
                    <li class="nav-item"><a class="nav-link px-3 active" href="changes.php" id="link-changes" style="color: var(--secondary-accent);"><i class="bi bi-code-square me-1"></i>Project Changes</a></li>
                </ul>
                
                <div class="d-flex align-items-center gap-3">
                    <?php if ($is_logged_in): ?>
                        <a href="dashboard.php" class="btn btn-glow-primary btn-sm px-4 py-2" id="nav-btn-dash">
                            <i class="bi bi-speedometer2 me-2"></i>Dashboard
                        </a>
                    <?php else: ?>
                        <a href="auth/login.php" class="btn btn-glow-primary btn-sm px-4 py-2" id="nav-btn-login">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content Header -->
    <header class="py-5 my-md-2 position-relative">
        <div class="container text-center">
            <div class="badge-premium">
                <i class="bi bi-git"></i> Version 1.1.0 Updates
            </div>
            <h1 class="hero-title mb-4">Project Modification Logs</h1>
            <p class="text-muted mx-auto fs-5 mb-5" style="max-width: 600px;">
                Review the latest code updates, newly integrated components, and visual enhancements added to this project.
            </p>
        </div>
    </header>

    <!-- Changes Timeline -->
    <section class="pb-5">
        <div class="container" style="max-width: 800px;">
            <div class="card glass-card p-4 p-md-5">
                <h3 class="text-white mb-4"><i class="bi bi-list-task text-primary me-2"></i>Changelog & File Changes</h3>
                
                <div class="change-timeline">
                    <!-- Change Item 1 -->
                    <div class="timeline-item">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="action-badge-modify">MODIFY</span>
                            <span class="file-badge">index.php</span>
                        </div>
                        <h5 class="text-white">Added System Pages Navbar and Directory Section</h5>
                        <p class="text-muted small">
                            Updated the main landing homepage to introduce a quick navigation grid of all project files and modules. Added links to Navbar and Footer for seamless navigation.
                        </p>
                    </div>

                    <!-- Change Item 2 -->
                    <div class="timeline-item">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="action-badge-new">NEW</span>
                            <span class="file-badge">changes.php</span>
                        </div>
                        <h5 class="text-white">Created Project Modifications Dashboard</h5>
                        <p class="text-muted small">
                            Created this matching premium dark-themed changes dashboard, listing all file updates and code changes made to the codebase in this session.
                        </p>
                    </div>
                </div>

                <div class="mt-4 pt-4 border-top border-secondary" style="border-color: rgba(255,255,255,0.05) !important;">
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3">
                        <a href="index.php" class="btn btn-glow-secondary w-100 w-sm-auto">
                            <i class="bi bi-arrow-left me-2"></i>Back to Home Page
                        </a>
                        <a href="dashboard.php" class="btn btn-glow-primary w-100 w-sm-auto">
                            Go to App Dashboard <i class="bi bi-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="py-5 bg-dark bg-opacity-40 border-top border-secondary" style="border-color: var(--glass-border) !important;">
        <div class="container">
            <div class="row align-items-center g-4">
                <div class="col-md-6 text-center text-md-start">
                    <span class="brand-name text-white font-monospace"><i class="bi bi-cpu-fill text-primary" style="color: var(--primary-accent) !important;"></i> SmartStock AI</span>
                    <p class="text-muted small mt-2 mb-0">&copy; <?php echo date('Y'); ?> SmartStock AI. Designed for predictive logistics & supply operations.</p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <a href="index.php#features" class="text-muted text-decoration-none mx-2 small">Features</a>
                    <a href="index.php#simulator" class="text-muted text-decoration-none mx-2 small">Simulator</a>
                    <a href="index.php#project-pages" class="text-muted text-decoration-none mx-2 small">System Pages</a>
                    <a href="changes.php" class="text-muted text-decoration-none mx-2 small" style="color: var(--secondary-accent) !important;">Project Changes</a>
                    <a href="auth/login.php" class="text-muted text-decoration-none mx-2 small">Access System</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
