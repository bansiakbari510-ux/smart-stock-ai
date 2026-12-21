<?php
require_once __DIR__ . '/config/config.php';

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$username = $_SESSION['username'] ?? '';
$user_role = $_SESSION['user_role'] ?? '';

// Fetch metrics from DB if database is active
$stats = [
    'total_products' => 0,
    'total_suppliers' => 0,
    'total_sales' => 0,
    'inventory_value' => 0.00
];

$db_connected = false;
try {
    require_once __DIR__ . '/config/db.php';
    $db = Database::getInstance()->getConnection();
    if ($db) {
        $stats['total_products'] = $db->query("SELECT COUNT(*) FROM products")->fetchColumn();
        $stats['total_suppliers'] = $db->query("SELECT COUNT(*) FROM suppliers")->fetchColumn();
        $stats['total_sales'] = $db->query("SELECT SUM(quantity) FROM sales_history")->fetchColumn() ?: 0;
        $stats['inventory_value'] = $db->query("SELECT SUM(quantity * unit_price) FROM products")->fetchColumn() ?: 0.00;
        $db_connected = true;
    }
} catch (Exception $e) {
    // Fail-safe fallbacks in case database is not initialized yet
    $stats['total_products'] = 6;
    $stats['total_suppliers'] = 4;
    $stats['total_sales'] = 3520;
    $stats['inventory_value'] = 46075.00;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SmartStock AI - Modern Inventory Management & Demand Forecasting System Powered by Machine Learning.">
    <title>SmartStock AI - Intelligent Inventory & Demand Forecasting</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <!-- Chart.js for Simulation -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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

        /* Custom text selection highlight color */
        ::selection {
            background-color: #06b6d4;
            color: #ffffff;
        }

        h1, h2, h3, h4, h5, h6, .brand-name {
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
        }

        /* Ambient background glow effects */
        .ambient-glow-1 {
            position: absolute;
            top: 10%;
            left: 15%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, var(--primary-glow) 0%, transparent 70%);
            z-index: -1;
            filter: blur(80px);
            pointer-events: none;
        }

        .ambient-glow-2 {
            position: absolute;
            top: 50%;
            right: 10%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, var(--secondary-glow) 0%, transparent 70%);
            z-index: -1;
            filter: blur(100px);
            pointer-events: none;
        }

        /* Navbar Styling */
        .navbar-glass {
            background: #151E3D;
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
            box-shadow: 0 8px 32px 0 rgba(99, 102, 241, 0.03);
            transition: transform 0.3s cubic-bezier(0.165, 0.84, 0.44, 1), border-color 0.3s ease, box-shadow 0.3s ease;
        }

        .glass-card:hover {
            transform: translateY(-5px);
            border-color: rgba(99, 102, 241, 0.3);
            box-shadow: 0 12px 40px 0 rgba(99, 102, 241, 0.08);
        }

        /* Hero Text Gradient */
        .hero-title {
            font-size: 3.8rem;
            line-height: 1.15;
            background: linear-gradient(135deg, #0f172a 40%, #6366f1 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 800;
        }

        .badge-premium {
            background: rgba(99, 102, 241, 0.08);
            border: 1px solid rgba(99, 102, 241, 0.2);
            color: #6366f1;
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

        /* Buttons */
        .btn-glow-primary {
            background: #2E5894;
            color: white;
            border: 1px solid transparent;
            box-shadow: 0 4px 20px var(--primary-glow);
            transition: all 0.3s ease;
            font-weight: 600;
            border-radius: 10px;
            padding: 12px 28px;
        }

        .btn-glow-primary:hover {
            background: #5D89BA;
            color: white;
            box-shadow: 0 6px 24px rgba(99, 102, 241, 0.4);
            transform: translateY(-2px);
        }

        .btn-glow-secondary {
            background: #F7F4F9;
            color: var(--text-main);
            border: 1px solid var(--glass-border);
            transition: all 0.3s ease;
            font-weight: 600;
            border-radius: 10px;
            padding: 12px 28px;
        }

        .btn-glow-secondary:hover {
            background: #ffffff;
            color: var(--text-main);
            border-color: rgba(99, 102, 241, 0.2);
            transform: translateY(-2px);
        }

        /* Features Section */
        .feature-icon-wrapper {
            width: 56px;
            height: 56px;
            border-radius: 12px;
            background: rgba(99, 102, 241, 0.08);
            border: 1px solid rgba(99, 102, 241, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            color: var(--primary-accent);
            font-size: 1.6rem;
            transition: all 0.3s ease;
        }

        .glass-card:hover .feature-icon-wrapper {
            background: var(--primary-accent);
            color: white;
            box-shadow: 0 0 15px var(--primary-glow);
        }

        /* Forms Styling */
        .contact-section, .feedback-section {
            color: #ffffff;
        }

        .contact-section label, .feedback-section label {
            color: #BCD4E6;
            font-weight: 500;
            margin-bottom: 6px;
        }

        .contact-section .form-control, .feedback-section .form-control,
        .contact-section .form-select, .feedback-section .form-select {
            background-color: rgba(21, 30, 61, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #ffffff;
            border-radius: 8px;
            padding: 10px 14px;
        }

        .contact-section .form-control:focus, .feedback-section .form-control:focus,
        .contact-section .form-select:focus, .feedback-section .form-select:focus {
            background-color: rgba(21, 30, 61, 0.8);
            border-color: var(--secondary-accent);
            color: #ffffff;
            box-shadow: 0 0 10px var(--secondary-glow);
        }

        .contact-section .form-control::placeholder, .feedback-section .form-control::placeholder {
            color: var(--text-muted);
        }

        .contact-section select option, .feedback-section select option {
            background-color: #151E3D;
            color: #ffffff;
        }

        /* Simulator Slider */
        .sim-slider {
            -webkit-appearance: none;
            width: 100%;
            height: 6px;
            border-radius: 3px;
            background: var(--glass-border);
            outline: none;
            transition: background 0.3s ease;
        }

        .sim-slider::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: var(--secondary-accent);
            cursor: pointer;
            box-shadow: 0 0 10px var(--secondary-glow);
            transition: transform 0.1s ease;
        }

        .sim-slider::-webkit-slider-thumb:hover {
            transform: scale(1.2);
        }

        /* Tech Badges */
        .tech-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #00356B;
            border: 1px solid var(--glass-border);
            padding: 8px 16px;
            border-radius: 30px;
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--text-muted);
            margin: 6px;
        }

        /* Animations */
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }

        .floating-element {
            animation: float 4s ease-in-out infinite;
        }

        /* Responsive scaling */
        @media (max-width: 991px) {
            .hero-title {
                font-size: 2.8rem;
            }
        }
    </style>
</head>
<body>

    <div class="ambient-glow-1"></div>
    <div class="ambient-glow-2"></div>

    <!-- Navigation Header -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-glass sticky-top py-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 text-white" href="#" id="nav-logo">
                <i class="bi bi-cpu-fill text-primary" style="color: var(--primary-accent) !important;"></i>
                <span>SmartStock <span style="color: var(--primary-accent);">AI</span></span>
            </a>
            
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item"><a class="nav-link px-3 active" href="index.php" id="link-home">Home</a></li>
                    <li class="nav-item"><a class="nav-link px-3" href="about.php" id="link-about">About</a></li>
                    <li class="nav-item"><a class="nav-link px-3" href="index.php#features" id="link-features">Features</a></li>
                    <li class="nav-item"><a class="nav-link px-3" href="index.php#feedback" id="link-feedback">Feedback</a></li>
                    <li class="nav-item"><a class="nav-link px-3" href="index.php#contact" id="link-contact">Contact Us</a></li>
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

    <!-- Hero Section -->
    <header class="py-5 my-md-4 position-relative">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6 text-center text-lg-start">
                    <div class="badge-premium floating-element">
                        <i class="bi bi-stars"></i> Next-Gen Inventory Forecasts
                    </div>
                    <h1 class="hero-title mb-4" id="main-headline">Predictive Inventory, Optimized by AI.</h1>
                    <p class="text-muted fs-5 mb-5" style="max-width: 540px; margin: 0 auto; margin-bottom: 2rem;">
                        SmartStock AI combines advanced daily sales pattern forecasting with multi-level stock logging to prevent depletion, control margins, and automate supply operations.
                    </p>
                    <div class="d-flex flex-column flex-sm-row justify-content-center justify-content-lg-start gap-3">
                        <?php if ($is_logged_in): ?>
                            <a href="dashboard.php" class="btn btn-glow-primary px-4 py-3" id="hero-btn-dash">
                                <i class="bi bi-grid-fill me-2"></i>Enter Dashboard
                            </a>
                        <?php else: ?>
                            <a href="auth/login.php" class="btn btn-glow-primary px-4 py-3" id="hero-btn-login">
                                <i class="bi bi-shield-lock-fill me-2"></i>Access System
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <div class="card glass-card p-4 position-relative overflow-hidden">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="bg-success rounded-circle" style="width: 8px; height: 8px;"></span>
                                <small class="text-muted fw-semibold">Real-Time Database Sync</small>
                            </div>
                            <span class="badge bg-dark border border-secondary bg-color">MySQL 8.0</span>
                        </div>
                        
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="p-3 rounded bg-dark bg-opacity-20 border border-secondary d-flex flex-column justify-content-between" style="border-color: rgba(255,255,255,0.05) !important; height: 115px;">
                                    <small style="color: #BCD4E6;">Total Products</small>
                                    <h3 class="mt-1 mb-0 font-monospace text-white" id="count-products"><?php echo number_format($stats['total_products']); ?></h3>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 rounded bg-dark bg-opacity-20 border border-secondary d-flex flex-column justify-content-between" style="border-color: rgba(255,255,255,0.05) !important; height: 115px;">
                                    <small style="color: #BCD4E6;">Suppliers</small>
                                    <h3 class="mt-1 mb-0 font-monospace text-white" id="count-suppliers"><?php echo number_format($stats['total_suppliers']); ?></h3>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 rounded bg-dark bg-opacity-20 border border-secondary d-flex flex-column justify-content-between" style="border-color: rgba(255,255,255,0.05) !important; height: 115px;">
                                    <small style="color: #BCD4E6;">Total Items Sold</small>
                                    <h3 class="mt-1 mb-0 font-monospace text-white" id="count-sales"><?php echo number_format($stats['total_sales']); ?></h3>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 rounded bg-dark bg-opacity-20 border border-secondary d-flex flex-column justify-content-between" style="border-color: rgba(255,255,255,0.05) !important; height: 115px;">
                                    <small style="color: #BCD4E6;">Catalog Value</small>
                                    <h3 class="mt-1 mb-0 font-monospace text-white" id="count-value">₹<?php echo number_format($stats['inventory_value'], 2); ?></h3>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-4 pt-3 border-top border-secondary" style="border-color: rgba(255,255,255,0.05) !important;">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted small"><i class="bi bi-clock-history me-1"></i> Database Status</span>
                                <span class="badge" id="db-indicator" style="background-color: #151E3D !important; border: 1px solid #151E3D !important; color: #BCD4E6 !important; font-size: 14px;">
                                    <?php echo $db_connected ? 'Connected' : 'Demo Mode Active'; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Core Features Section -->
    <section id="features" class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="h1 text-black">Full-Suite Features</h2>
                <p class="text-muted mx-auto" style="max-width: 580px;">Everything you need to automate inventory, generate high-fidelity demand models, and optimize supplier transactions.</p>
            </div>
            
            <div class="row g-4">
                <!-- Feature 1 -->
                <div class="col-md-6 col-lg-3">
                    <div class="card glass-card p-4 h-100" id="card-feat-forecast">
                        <div class="feature-icon-wrapper">
                            <i class="bi bi-cpu"></i>
                        </div>
                        <h5>AI Demand Forecasting</h5>
                        <p class="text-muted small mb-0">Trains a regression forecaster on daily sales records to calculate projected demand, caching results for instant loading.</p>
                    </div>
                </div>
                <!-- Feature 2 -->
                <div class="col-md-6 col-lg-3">
                    <div class="card glass-card p-4 h-100" id="card-feat-db">
                        <div class="feature-icon-wrapper">
                            <i class="bi bi-database"></i>
                        </div>
                        <h5>3NF Normalized Relational Schema</h5>
                        <p class="text-muted small mb-0">Fully transactional MySQL layout including stock movement audits, order logs, product mapping, and history tracking.</p>
                    </div>
                </div>
                <!-- Feature 3 -->
                <div class="col-md-6 col-lg-3">
                    <div class="card glass-card p-4 h-100" id="card-feat-orders">
                        <div class="feature-icon-wrapper">
                            <i class="bi bi-file-earmark-spreadsheet"></i>
                        </div>
                        <h5>PO Lifecycle Automation</h5>
                        <p class="text-muted small mb-0">Generates purchase orders, manages supplier states, and automatically increments inventory counts upon certified reception.</p>
                    </div>
                </div>
                <!-- Feature 4 -->
                <div class="col-md-6 col-lg-3">
                    <div class="card glass-card p-4 h-100" id="card-feat-rbac">
                        <div class="feature-icon-wrapper">
                            <i class="bi bi-shield-lock"></i>
                        </div>
                        <h5>Granular Role Access</h5>
                        <p class="text-muted small mb-0">Hardened PHP sessions route operations securely. Distinct layouts and capabilities for Admin, Manager, and Staff.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>



    <!-- Contact Us Section -->
    <section id="contact" class="py-5 position-relative">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <div class="card glass-card p-4 contact-section">
                        <h2 class="h3 text-white mb-4"><i class="bi bi-envelope-fill me-2 text-primary"></i>Contact Us</h2>
                        
                        <?php if (isset($_SESSION['contact_success'])): ?>
                            <div class="alert alert-glass-success alert-dismissible fade show mb-3" role="alert">
                                <i class="bi bi-check-circle-fill me-2"></i> <?php echo sanitize($_SESSION['contact_success']); unset($_SESSION['contact_success']); ?>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>
                        <?php if (isset($_SESSION['contact_error'])): ?>
                            <div class="alert alert-glass-danger alert-dismissible fade show mb-3" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo sanitize($_SESSION['contact_error']); unset($_SESSION['contact_error']); ?>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>

                        <form action="process_contact.php" method="POST">
                            <div class="mb-3 form-group">
                                <label for="contact-name" class="form-label">Name</label>
                                <input type="text" class="form-control" id="contact-name" name="name" placeholder="Your Name" required>
                            </div>

                            <div class="mb-3 form-group">
                                <label for="contact-email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="contact-email" name="email" placeholder="Your Email" required>
                            </div>

                            <div class="mb-3 form-group">
                                <label for="contact-subject" class="form-label">Subject</label>
                                <input type="text" class="form-control" id="contact-subject" name="subject" placeholder="Subject" required>
                            </div>

                            <div class="mb-4 form-group">
                                <label for="contact-message" class="form-label">Message</label>
                                <textarea class="form-control" id="contact-message" name="message" rows="4" placeholder="How can we help?" required></textarea>
                            </div>

                            <button type="submit" name="submit_contact" class="btn btn-glow-primary w-100">Send Message</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Feedback Section -->
    <section id="feedback" class="py-5 position-relative bg-dark bg-opacity-10 border-top border-bottom border-secondary" style="border-color: var(--glass-border) !important;">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <div class="card glass-card p-4 feedback-section">
                        <h2 class="h3 text-white mb-4"><i class="bi bi-chat-square-heart-fill me-2 text-info"></i>Give Feedback</h2>
                        
                        <?php if (isset($_SESSION['feedback_success'])): ?>
                            <div class="alert alert-glass-success alert-dismissible fade show mb-3" role="alert">
                                <i class="bi bi-check-circle-fill me-2"></i> <?php echo sanitize($_SESSION['feedback_success']); unset($_SESSION['feedback_success']); ?>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>
                        <?php if (isset($_SESSION['feedback_error'])): ?>
                            <div class="alert alert-glass-danger alert-dismissible fade show mb-3" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo sanitize($_SESSION['feedback_error']); unset($_SESSION['feedback_error']); ?>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>

                        <form action="process_feedback.php" method="POST">
                            <div class="mb-3 form-group">
                                <label for="feedback-name" class="form-label">Name (Optional)</label>
                                <input type="text" class="form-control" id="feedback-name" name="name" placeholder="Your Name">
                            </div>

                            <div class="mb-3 form-group">
                                <label for="rating" class="form-label">Rating</label>
                                <select class="form-select" id="rating" name="rating" required>
                                    <option value="" disabled selected>Select Rating</option>
                                    <option value="5">5 - Excellent</option>
                                    <option value="4">4 - Very Good</option>
                                    <option value="3">3 - Average</option>
                                    <option value="2">2 - Poor</option>
                                    <option value="1">1 - Very Poor</option>
                                </select>
                            </div>

                            <div class="mb-4 form-group">
                                <label for="feedback-comments" class="form-label">Feedback</label>
                                <textarea class="form-control" id="feedback-comments" name="comments" rows="4" placeholder="Share your suggestions or feedback..." required></textarea>
                            </div>

                            <button type="submit" name="submit_feedback" class="btn btn-glow-primary w-100">Submit Feedback</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>



    <!-- Footer -->
    <footer class="py-5 bg-dark bg-opacity-40">
        <div class="container">
            <div class="row align-items-center g-4">
                <div class="col-md-6 text-center text-md-start">
                    <span class="brand-name text-white font-monospace"><i class="bi bi-cpu-fill text-primary" style="color: var(--primary-accent) !important;"></i> SmartStock AI</span>
                    <p class="text-muted small mt-2 mb-0">&copy; <?php echo date('Y'); ?> SmartStock AI. Designed for predictive logistics & supply operations.</p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <a href="#features" class="text-muted text-decoration-none mx-2 small">Features</a>
                    <a href="auth/login.php" class="text-muted text-decoration-none mx-2 small">Access System</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>