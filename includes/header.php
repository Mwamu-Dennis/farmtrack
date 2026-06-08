<?php
/**
 * Header Template
 * FarmTrack - Smart header that adapts based on user login status
 */

// Start session if not started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);

// Get current user data if logged in
$currentUser = null;
if ($is_logged_in && isset($db)) {
    if (function_exists('getCurrentUser')) {
        $currentUser = getCurrentUser($db);
    }
}

// Get current page name for active states
$current_page = basename($_SERVER['PHP_SELF']);
$current_folder = basename(dirname($_SERVER['PHP_SELF']));

// Check if current page is dashboard
$is_dashboard = ($current_folder == 'dashboard' || 
                 $current_folder == 'crops' || 
                 $current_folder == 'livestock' || 
                 $current_folder == 'inventory' || 
                 $current_folder == 'finance' || 
                 $current_folder == 'tasks' || 
                 $current_folder == 'ai' || 
                 $current_folder == 'reports' || 
                 $current_folder == 'profile' || 
                 $current_folder == 'settings');

// Define which folders are dashboard areas
$dashboard_folders = ['dashboard', 'crops', 'livestock', 'inventory', 'finance', 'tasks', 'ai', 'reports', 'profile', 'settings'];
$is_dashboard_area = in_array($current_folder, $dashboard_folders);

// Define which pages are landing pages (public)
$landing_pages = ['index.php', 'about.php', 'pricing.php', 'contact.php', 'blog.php'];
$is_landing_page = in_array($current_page, $landing_pages) || $current_page == 'index.php';

// Determine which header to show:
// - Show landing page navbar ONLY on public pages when NOT logged in
// - Show dashboard navbar ONLY on dashboard pages when logged in
$show_landing_navbar = (!$is_logged_in && $is_landing_page);
$show_dashboard_navbar = ($is_logged_in && $is_dashboard_area);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' . APP_NAME : APP_NAME; ?></title>
    
    <!-- Meta Tags -->
    <meta name="description" content="<?php echo isset($pageDescription) ? $pageDescription : 'FarmTrack - Smart Farm Management System with AI Integration'; ?>">
    <meta name="keywords" content="farm management, agriculture, AI farming, crop tracking, livestock management">
    <meta name="author" content="FarmTrack Team">
    
    <!-- ===================================================== -->
    <!-- FAVICON - Browser Tab Icon -->
    <!-- ===================================================== -->
    <!-- SVG Favicon (Modern browsers - best quality) -->
    <link rel="icon" type="image/svg+xml" href="<?php echo APP_URL; ?>/assets/images/favicon.svg">
    <!-- ICO Favicon (Older browsers) -->
    <link rel="icon" type="image/x-icon" href="<?php echo APP_URL; ?>/assets/images/favicon.ico">
    <!-- PNG Favicon (Fallback) -->
    <link rel="icon" type="image/png" href="<?php echo APP_URL; ?>/assets/images/favicon.png">
    <!-- Apple Touch Icon (iOS devices) -->
    <link rel="apple-touch-icon" href="<?php echo APP_URL; ?>/assets/images/apple-touch-icon.png">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Core CSS - Always loaded -->
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/responsive.css">
    
    <!-- Dashboard CSS - Only for logged in users -->
    <?php if ($is_logged_in): ?>
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/dashboard.css">
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/forms.css">
    <?php endif; ?>
    
    <!-- AOS Animation - Only for non-logged in users (landing pages) -->
    <?php if (!$is_logged_in): ?>
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <?php endif; ?>
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/dashboard_toggle_fix.css">
</head>
<body>
    <!-- Preloader - Only for non-logged in users -->
    <?php if (!$is_logged_in): ?>
    <div class="preloader">
        <div class="loader"></div>
    </div>
    <?php endif; ?>

    <!-- LANDING PAGE NAVBAR - Only on public pages when NOT logged in -->
    <?php if ($show_landing_navbar): ?>
    <nav class="navbar" id="navbar">
        <div class="container nav-container">
            <div class="logo">
                <a href="<?php echo APP_URL; ?>/index.php">
                    <i class="fas fa-leaf"></i>
                    <span>Farm<span class="track">Track</span></span>
                </a>
            </div>
            
            <div class="nav-toggle" id="navToggle">
                <i class="fas fa-bars"></i>
            </div>
            
            <ul class="nav-menu" id="navMenu">
                <li><a href="<?php echo APP_URL; ?>/index.php#home" class="nav-link <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">Home</a></li>
                <li><a href="<?php echo APP_URL; ?>/index.php#features" class="nav-link">Features</a></li>
                <li><a href="<?php echo APP_URL; ?>/index.php#how-it-works" class="nav-link">How It Works</a></li>
                <li><a href="<?php echo APP_URL; ?>/index.php#ai-capabilities" class="nav-link">AI Capabilities</a></li>
                <li><a href="<?php echo APP_URL; ?>/about.php" class="nav-link <?php echo ($current_page == 'about.php') ? 'active' : ''; ?>">About</a></li>
                <li><a href="<?php echo APP_URL; ?>/pricing.php" class="nav-link <?php echo ($current_page == 'pricing.php') ? 'active' : ''; ?>">Pricing</a></li>
                <li><a href="<?php echo APP_URL; ?>/contact.php" class="nav-link <?php echo ($current_page == 'contact.php') ? 'active' : ''; ?>">Contact</a></li>
                <li class="nav-buttons">
                    <a href="<?php echo APP_URL; ?>/auth/login.php" class="btn btn-outline">Login</a>
                    <a href="<?php echo APP_URL; ?>/auth/register.php" class="btn btn-primary">Get Started</a>
                </li>
            </ul>
        </div>
    </nav>
    <?php endif; ?>

    <!-- DASHBOARD NAVBAR - Only on dashboard pages when logged in -->
    <?php if ($show_dashboard_navbar): ?>
    <nav class="dashboard-navbar">
        <div class="nav-left">
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>
            <div class="page-title">
                <?php echo isset($pageTitle) ? $pageTitle : 'Dashboard'; ?>
            </div>
        </div>
        
        <div class="nav-right">
            <!-- Notifications - Only on dashboard -->
            <div class="dropdown">
                <button class="notification-btn" data-bs-toggle="dropdown">
                    <i class="fas fa-bell"></i>
                    <span class="notification-badge" id="notificationCount">0</span>
                </button>
                <div class="dropdown-menu dropdown-menu-end notification-dropdown">
                    <div class="dropdown-header">
                        <h6>Notifications</h6>
                        <a href="#" id="markAllRead">Mark all as read</a>
                    </div>
                    <div class="notification-list" id="notificationList">
                        <div class="text-center p-3">Loading...</div>
                    </div>
                    <div class="dropdown-footer">
                        <a href="<?php echo APP_URL; ?>/settings/notifications.php">View All</a>
                    </div>
                </div>
            </div>
            
            <!-- User Menu -->
            <div class="dropdown">
                <button class="user-menu-btn" data-bs-toggle="dropdown">
                    <?php if (!empty($currentUser['profile_image'])): ?>
                        <img src="<?php echo APP_URL; ?>/assets/uploads/profiles/<?php echo $currentUser['profile_image']; ?>" alt="Profile">
                    <?php else: ?>
                        <i class="fas fa-user-circle fa-2x"></i>
                    <?php endif; ?>
                    <span><?php echo htmlspecialchars($currentUser['full_name'] ?? 'User'); ?></span>
                    <i class="fas fa-chevron-down"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="<?php echo APP_URL; ?>/profile/index.php"><i class="fas fa-id-card"></i> My Profile</a></li>
                    <li><a class="dropdown-item" href="<?php echo APP_URL; ?>/settings/index.php"><i class="fas fa-cog"></i> Settings</a></li>
                    <li><a class="dropdown-item" href="<?php echo APP_URL; ?>/settings/notifications.php"><i class="fas fa-bell"></i> Notification Settings</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="<?php echo APP_URL; ?>/auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>
    <?php endif; ?>

    <!-- Main Content Start -->
    <main>