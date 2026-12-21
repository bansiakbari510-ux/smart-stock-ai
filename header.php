<?php
// Prevent direct access
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit("Direct access forbidden.");
}

require_once dirname(dirname(__DIR__)) . '/config/config.php';
require_once dirname(dirname(__DIR__)) . '/includes/super_auth_check.php';

// Force Super Admin login check
requireSuperLogin();

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo generateCSRFToken(); ?>">
    <title><?php echo isset($page_title) ? $page_title . " - Super Admin" : "SmartStock AI Super Admin"; ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icon Library -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <!-- Custom Glassmorphism Stylesheet -->
    <style>
        :root {
            --bg-color: #BCD4E6;
            --sidebar-color: #151E3D;
            --glass-card: #151E3D;
            --glass-border: rgba(152, 151, 169, 0.25);
            --primary-accent: #ef4444; /* Red accent for Super Admin */
            --primary-glow: rgba(239, 68, 68, 0.25);
            --secondary-accent: #89CFF0;
            --success-color: #0D6EFD;
            --warning-color: #F59E0B;
            --danger-color: #ef4444;
            --text-main: #59788E;
            --text-muted: #9897A9;
        }

        body {
            background-color: var(--bg-color);
            color: var(--text-main);
            font-family: 'Inter', sans-serif;
            overflow-x: hidden;
            display: flex;
            min-height: 100vh;
        }

        h1, h2, h3, h4, h5, h6, .brand-name {
            font-family: 'Outfit', sans-serif;
            font-weight: 600;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        ::-webkit-scrollbar-track {
            background: var(--bg-color);
        }
        ::-webkit-scrollbar-thumb {
            background: rgba(0, 0, 0, 0.15);
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary-accent);
        }

        .glass-card {
            background: var(--glass-card);
            backdrop-filter: blur(12px);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            box-shadow: 0 8px 32px 0 rgba(99, 102, 241, 0.04);
            transition: transform 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease;
            color: #FFFFFF;
        }

        .glass-table {
            color: var(--text-main) !important;
            --bs-table-color: var(--text-main) !important;
            --bs-table-bg: transparent !important;
            --bs-table-border-color: var(--glass-border) !important;
            border-collapse: separate;
            border-spacing: 0 8px;
        }

        .glass-table td, .glass-table th {
            color: inherit !important;
        }

        .glass-table tr {
            background: #151E3D;
            transition: background-color 0.2s ease;
        }

        .glass-table tr:hover {
            background: #BCD4E6;
        }

        .glass-table th {
            background: transparent !important;
            border: none;
            color: var(--text-muted);
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 12px 16px;
        }

        .glass-table td {
            background: transparent !important;
            border-top: 1px solid var(--glass-border);
            border-bottom: 1px solid var(--glass-border);
            padding: 16px;
        }

        .glass-table td:first-child {
            border-left: 1px solid var(--glass-border);
            border-top-left-radius: 8px;
            border-bottom-left-radius: 8px;
        }

        .glass-table td:last-child {
            border-right: 1px solid var(--glass-border);
            border-top-right-radius: 8px;
            border-bottom-right-radius: 8px;
        }

        .glass-input, .glass-select {
            background: rgba(255, 255, 255, 0.85) !important;
            border: 1px solid var(--glass-border) !important;
            color: var(--text-main) !important;
            border-radius: 8px !important;
            padding: 10px 14px;
            transition: all 0.3s ease;
        }

        .glass-select option {
            background-color: var(--sidebar-color) !important;
            color: var(--text-main) !important;
        }

        .glass-input:focus, .glass-select:focus {
            background: #ffffff !important;
            border-color: var(--primary-accent) !important;
            box-shadow: 0 0 10px var(--primary-glow) !important;
            outline: none;
        }

        .sidebar {
            width: 260px;
            background-color: var(--sidebar-color);
            border-right: 1px solid var(--glass-border);
            height: 100vh;
            display: flex;
            flex-direction: column;
            position: fixed;
            transition: transform 0.3s ease;
            z-index: 1000;
            box-shadow: 4px 0 24px rgba(239, 68, 68, 0.03);
            overflow-y: auto;
        }

        .main-content {
            margin-left: 260px;
            flex-grow: 1;
            padding: 30px;
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }

        .sidebar-brand {
            padding: 24px;
            border-bottom: 1px solid var(--glass-border);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .sidebar-menu {
            list-style: none;
            padding: 20px 12px;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .sidebar-item a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: var(--text-muted);
            text-decoration: none;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .sidebar-item a:hover, .sidebar-item.active a {
            color: var(--primary-accent);
            background: rgba(239, 68, 68, 0.06);
            box-shadow: inset 3px 0 0 var(--primary-accent);
        }

        .sidebar-item a i {
            font-size: 1.2rem;
            transition: color 0.3s ease;
        }

        .sidebar-item a:hover i, .sidebar-item.active a i {
            color: var(--primary-accent);
        }

        .btn-glow {
            background: var(--primary-accent);
            color: white;
            border: 1px solid transparent;
            box-shadow: 0 4px 15px var(--primary-glow);
            transition: all 0.3s ease;
            font-weight: 500;
            border-radius: 8px;
        }

        .btn-glow:hover {
            background: #dc2626;
            color: white;
            box-shadow: 0 6px 20px rgba(239, 68, 68, 0.4);
            transform: translateY(-2px);
        }

        .btn-outline-custom {
            border: 1px solid var(--glass-border) !important;
            color: var(--text-main) !important;
            background: transparent !important;
            transition: all 0.2s ease;
        }
        
        .btn-outline-custom:hover {
            background: var(--primary-accent) !important;
            color: #fff !important;
            border-color: var(--primary-accent) !important;
        }

        .text-custom-main {
            color: var(--text-main) !important;
        }

        .text-muted {
            color: var(--text-muted) !important;
        }
        
        .badge-glass {
            background: rgba(239, 68, 68, 0.08);
            border: 1px solid var(--glass-border);
            color: var(--text-muted);
            padding: 6px 12px;
            border-radius: 30px;
            font-weight: 500;
        }

        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .sidebar.show {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>

    <!-- Super Admin Sidebar -->
    <div class="sidebar" id="sidebar-wrapper">
        <div class="sidebar-brand">
            <a href="<?php echo BASE_URL; ?>super-admin/index.php" class="d-flex align-items-center gap-2 text-decoration-none" style="outline: none;">
                <i class="bi bi-shield-lock-fill text-danger" style="font-size: 1.8rem;"></i>
                <span class="brand-name fs-4 tracking-wide" style="color: var(--text-main);">Super <span class="text-danger">Admin</span></span>
            </a>
        </div>
        
        <ul class="sidebar-menu">
            <li class="sidebar-item <?php echo $current_page === 'index.php' ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>super-admin/index.php">
                    <i class="bi bi-building"></i>
                    <span>Manage Clients</span>
                </a>
            </li>
            
            <li class="sidebar-item <?php echo $current_page === 'contacts.php' ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>super-admin/contacts.php">
                    <i class="bi bi-envelope-paper"></i>
                    <span>Contact Messages</span>
                </a>
            </li>

            <li class="sidebar-item <?php echo $current_page === 'feedbacks.php' ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>super-admin/feedbacks.php">
                    <i class="bi bi-chat-left-text"></i>
                    <span>User Feedbacks</span>
                </a>
            </li>
        </ul>
        
        <div class="mt-auto p-4 border-top border-secondary" style="border-color: var(--glass-border) !important;">
            <div class="d-flex align-items-center gap-2 text-muted mb-3" style="font-size: 0.85rem;">
                <i class="bi bi-shield-fill-check text-success"></i>
                <span>Platform Owner</span>
            </div>
            <a href="<?php echo BASE_URL; ?>super-admin/logout.php" class="btn btn-outline-danger w-100 btn-sm"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
        </div>
    </div>

    <div class="main-content">
        <!-- Top bar -->
        <header class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom" style="border-color: var(--glass-border) !important;">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-outline-custom d-lg-none" id="toggle-sidebar-btn">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="h3 mb-0"><?php echo isset($page_title) ? $page_title : 'Control Panel'; ?></h1>
            </div>
            
            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-md-block">
                    <div class="fw-semibold text-custom-main"><?php echo sanitize($_SESSION['super_admin_username']); ?></div>
                    <small class="text-muted"><span class="badge badge-glass text-danger">Super Admin</span></small>
                </div>
            </div>
        </header>
