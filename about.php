<?php
require_once __DIR__ . '/config/config.php';

$is_logged_in = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="About SmartStock AI">
    <title>About Us - SmartStock AI</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
        :root {
            --bg-color: #BCD4E6;
            --card-color: #ffffff;
            --glass-card: #59788E;
            --glass-border: #151E3D;
            --primary-accent: #BCD4E6;
            --primary-glow: rgba(99, 102, 241, 0.15);
            --secondary-accent: #06b6d4;
            --secondary-glow: rgba(6, 182, 212, 0.08);
            --text-main: #59788E;
            --text-muted: #9897A9;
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

        .navbar-glass {
            background: #151E3D;
            backdrop-filter: blur(16px);
            border-bottom: 1px solid var(--glass-border);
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
        }

        .nav-link:hover, .nav-link.active {
            color: var(--text-main);
        }

        .glass-card {
            background: var(--glass-card);
            backdrop-filter: blur(12px);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            color: #fff;
            padding: 40px;
        }
        
        .hero-title {
            font-size: 3.8rem;
            line-height: 1.15;
            background: linear-gradient(135deg, #0f172a 40%, #6366f1 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 800;
        }
    </style>
</head>
<body>

    <!-- Navigation Header -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-glass sticky-top py-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 text-white" href="index.php">
                <i class="bi bi-cpu-fill text-primary" style="color: var(--primary-accent) !important;"></i>
                <span>SmartStock <span style="color: var(--primary-accent);">AI</span></span>
            </a>
            
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item"><a class="nav-link px-3" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link px-3 active" href="about.php">About</a></li>
                    <li class="nav-item"><a class="nav-link px-3" href="index.php#features">Features</a></li>
                    <li class="nav-item"><a class="nav-link px-3" href="index.php#feedback">Feedback</a></li>
                    <li class="nav-item"><a class="nav-link px-3" href="index.php#contact">Contact Us</a></li>
                </ul>
                
                <div class="d-flex align-items-center gap-3">
                    <?php if ($is_logged_in): ?>
                        <a href="dashboard.php" class="btn btn-glow-primary btn-sm px-4 py-2" style="background:#2E5894;color:#fff;border-radius:10px;">
                            <i class="bi bi-speedometer2 me-2"></i>Dashboard
                        </a>
                    <?php else: ?>
                        <a href="auth/login.php" class="btn btn-glow-primary btn-sm px-4 py-2" style="background:#2E5894;color:#fff;border-radius:10px;">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- About Section -->
    <header class="py-5 my-md-4 position-relative">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-10 mx-auto text-center">
                    <h1 class="hero-title mb-4">About SmartStock.AI</h1>
                    <p class="text-muted fs-5 mb-5" style="max-width: 700px; margin: 0 auto; margin-bottom: 2rem;">
                        We are revolutionizing inventory management for businesses through the power of Artificial Intelligence.
                    </p>
                    
                    <div class="glass-card text-start">
                        <h3 class="mb-4 text-white">Our Mission</h3>
                        <p style="color: #BCD4E6;">
                            At SmartStock.AI, we believe that small and medium-sized enterprises deserve access to the same cutting-edge supply chain technologies used by industry giants. Our platform integrates seamless point-of-sale functionality with predictive machine learning models to eliminate stockouts and optimize purchasing patterns.
                        </p>
                        
                        <h3 class="mt-5 mb-4 text-white">Why Choose Us?</h3>
                        <ul style="color: #BCD4E6; line-height: 1.8;">
                            <li><strong>AI-Powered Forecasting:</strong> Anticipate demand trends before they happen.</li>
                            <li><strong>Cloud Syncing:</strong> Real-time inventory status across multiple channels.</li>
                            <li><strong>Smart Alerts:</strong> Automated purchase order generation when stock falls below predictive thresholds.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Footer -->
    <footer class="py-5 bg-dark bg-opacity-40" style="margin-top: 50px;">
        <div class="container">
            <div class="row align-items-center g-4">
                <div class="col-md-6 text-center text-md-start">
                    <span class="brand-name text-white font-monospace"><i class="bi bi-cpu-fill text-primary" style="color: var(--primary-accent) !important;"></i> SmartStock AI</span>
                    <p class="text-muted small mt-2 mb-0">&copy; <?php echo date('Y'); ?> SmartStock AI. Designed for predictive logistics & supply operations.</p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <a href="index.php#features" class="text-muted text-decoration-none mx-2 small">Features</a>
                    <a href="auth/login.php" class="text-muted text-decoration-none mx-2 small">Access System</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
