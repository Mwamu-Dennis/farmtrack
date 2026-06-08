<?php
/**
 * Dashboard Sidebar Template
 * FarmTrack - Complete sidebar with admin section
 * Only shown for logged in users
 */

if (!isLoggedIn()) {
    return;
}

// Ensure $currentUser is defined
if (!isset($currentUser) || !$currentUser) {
    // Try to get current user if not set
    global $db;
    if (isset($db) && function_exists('getCurrentUser')) {
        $currentUser = getCurrentUser($db);
    } else {
        $currentUser = null;
    }
}

// Get current page for active state
$current_page = basename($_SERVER['PHP_SELF']);
$current_folder = basename(dirname($_SERVER['PHP_SELF']));

// Safe access to user properties with null coalescing
$userName = $currentUser['full_name'] ?? 'User';
$userFarm = $currentUser['farm_name'] ?? 'My Farm';
$userRole = $currentUser['role'] ?? 'farmer';
$userProfileImage = $currentUser['profile_image'] ?? null;
?>
<aside class="dashboard-sidebar">
    <div class="sidebar-header">
        <div class="user-info">
            <?php if (!empty($userProfileImage)): ?>
                <img src="<?php echo APP_URL; ?>/assets/uploads/profiles/<?php echo $userProfileImage; ?>" alt="Profile" class="user-avatar">
            <?php else: ?>
                <div class="user-avatar-placeholder">
                    <i class="fas fa-user-circle"></i>
                </div>
            <?php endif; ?>
            <div class="user-details">
                <h4><?php echo htmlspecialchars($userName); ?></h4>
                <p><?php echo htmlspecialchars($userFarm); ?></p>
                <?php if ($userRole == 'admin'): ?>
                    <span class="role-badge role-admin">Admin</span>
                <?php elseif ($userRole == 'farmer'): ?>
                    <span class="role-badge role-farmer">Farmer</span>
                <?php elseif ($userRole == 'worker'): ?>
                    <span class="role-badge role-worker">Worker</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <nav class="sidebar-nav">
        <ul>
            <!-- Dashboard -->
            <li class="<?php echo ($current_folder == 'dashboard' && $current_page == 'index.php') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/dashboard/index.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            
            <!-- Farm Management Section -->
            <li class="nav-section">Farm Management</li>
            
            <!-- Crops -->
            <li class="<?php echo ($current_folder == 'crops') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/crops/index.php">
                    <i class="fas fa-seedling"></i>
                    <span>Crops</span>
                </a>
            </li>
            
            <!-- Livestock -->
            <li class="<?php echo ($current_folder == 'livestock') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/livestock/index.php">
                    <i class="fas fa-cow"></i>
                    <span>Livestock</span>
                </a>
            </li>
            
            <!-- Inventory -->
            <li class="<?php echo ($current_folder == 'inventory') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/inventory/index.php">
                    <i class="fas fa-boxes"></i>
                    <span>Inventory</span>
                </a>
            </li>
            
            <!-- Finance -->
            <li class="<?php echo ($current_folder == 'finance') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/finance/index.php">
                    <i class="fas fa-chart-pie"></i>
                    <span>Finance</span>
                </a>
            </li>
            
            <!-- Tasks -->
            <li class="<?php echo ($current_folder == 'tasks') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/tasks/index.php">
                    <i class="fas fa-tasks"></i>
                    <span>Tasks</span>
                </a>
            </li>
            
            <!-- AI Features Section -->
            <li class="nav-section">AI Features</li>
            
            <!-- Disease Detection -->
            <li class="<?php echo ($current_folder == 'ai' && $current_page == 'disease-detection.php') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/ai/disease-detection.php">
                    <i class="fas fa-microscope"></i>
                    <span>Disease Detection</span>
                </a>
            </li>
            
            <!-- Yield Prediction -->
            <li class="<?php echo ($current_folder == 'ai' && $current_page == 'yield-prediction.php') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/ai/yield-prediction.php">
                    <i class="fas fa-chart-line"></i>
                    <span>Yield Prediction</span>
                </a>
            </li>
            
            <!-- Weather Advice -->
            <li class="<?php echo ($current_folder == 'ai' && $current_page == 'weather-advice.php') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/ai/weather-advice.php">
                    <i class="fas fa-cloud-sun-rain"></i>
                    <span>Weather Advice</span>
                </a>
            </li>
            
            <!-- AI Recommendations -->
            <li class="<?php echo ($current_folder == 'ai' && $current_page == 'recommendations.php') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/ai/recommendations.php">
                    <i class="fas fa-robot"></i>
                    <span>AI Recommendations</span>
                </a>
            </li>
            
            <!-- Reports Section -->
            <li class="nav-section">Reports</li>
            
            <!-- Crop Report -->
            <li class="<?php echo ($current_folder == 'reports' && $current_page == 'crop-report.php') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/reports/crop-report.php">
                    <i class="fas fa-file-alt"></i>
                    <span>Crop Report</span>
                </a>
            </li>
            
            <!-- Livestock Report -->
            <li class="<?php echo ($current_folder == 'reports' && $current_page == 'livestock-report.php') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/reports/livestock-report.php">
                    <i class="fas fa-paw"></i>
                    <span>Livestock Report</span>
                </a>
            </li>
            
            <!-- Inventory Report -->
            <li class="<?php echo ($current_folder == 'reports' && $current_page == 'inventory-report.php') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/reports/inventory-report.php">
                    <i class="fas fa-box"></i>
                    <span>Inventory Report</span>
                </a>
            </li>
            
            <!-- Financial Report -->
            <li class="<?php echo ($current_folder == 'reports' && $current_page == 'financial-report.php') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/reports/financial-report.php">
                    <i class="fas fa-file-invoice-dollar"></i>
                    <span>Financial Report</span>
                </a>
            </li>
            
            <!-- ===================================================== -->
            <!-- ADMIN SECTION - Only visible to admin users -->
            <!-- ===================================================== -->
            <?php if ($userRole == 'admin'): ?>
            
            <li class="nav-section">Administration</li>
            
            <!-- Admin Dashboard -->
            <li class="<?php echo ($current_folder == 'dashboard' && $current_page == 'admin.php') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/dashboard/admin.php">
                    <i class="fas fa-crown"></i>
                    <span>Admin Dashboard</span>
                </a>
            </li>
            
            <!-- User Management -->
            <li class="<?php echo ($current_folder == 'admin' && $current_page == 'users.php') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/admin/users.php">
                    <i class="fas fa-users-cog"></i>
                    <span>Manage Users</span>
                </a>
            </li>
            
            <!-- System Logs -->
            <li class="<?php echo ($current_folder == 'admin' && $current_page == 'logs.php') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/admin/logs.php">
                    <i class="fas fa-history"></i>
                    <span>System Logs</span>
                </a>
            </li>
            
            <?php endif; ?>
            <!-- ===================================================== -->
            <!-- END ADMIN SECTION -->
            <!-- ===================================================== -->
            
            <!-- Settings Section -->
            <li class="nav-section">Settings</li>
            
            <!-- Profile -->
            <li class="<?php echo ($current_folder == 'profile') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/profile/index.php">
                    <i class="fas fa-user-cog"></i>
                    <span>Profile</span>
                </a>
            </li>
            
            <!-- Settings -->
            <li class="<?php echo ($current_folder == 'settings') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/settings/index.php">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
            </li>
            
            <!-- Notification Settings -->
            <li class="<?php echo ($current_folder == 'settings' && $current_page == 'notifications.php') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/settings/notifications.php">
                    <i class="fas fa-bell"></i>
                    <span>Notifications</span>
                    <?php
                    // Get unread notification count - safely
                    if (function_exists('getUnreadNotificationCount') && isset($db) && isset($_SESSION['user_id'])) {
                        $unread_count = getUnreadNotificationCount($db, $_SESSION['user_id']);
                        if ($unread_count > 0) {
                            echo '<span class="badge">' . $unread_count . '</span>';
                        }
                    }
                    ?>
                </a>
            </li>
            
            <!-- Logout -->
            <li>
                <a href="<?php echo APP_URL; ?>/auth/logout.php" class="text-danger">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </nav>
</aside>

<style>
/* Role badges in sidebar */
.role-badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 0.7rem;
    font-weight: 600;
    margin-top: 3px;
}

.role-admin {
    background: #ffebee;
    color: #c62828;
}

.role-farmer {
    background: #e8f5e9;
    color: #2e7d32;
}

.role-worker {
    background: #e3f2fd;
    color: #1976d2;
}

/* Badge for notifications */
.badge {
    background: #dc3545;
    color: #fff;
    font-size: 0.7rem;
    padding: 2px 6px;
    border-radius: 10px;
    margin-left: 5px;
}

/* Active state for admin links */
.sidebar-nav li.active a {
    background: rgba(46, 125, 50, 0.2);
    color: #fff;
    border-left-color: var(--primary);
}

/* Hover effect for all links */
.sidebar-nav li a:hover {
    background: rgba(255, 255, 255, 0.1);
    color: #fff;
}

/* Text danger for logout */
.text-danger {
    color: #dc3545 !important;
}

.text-danger:hover {
    background: #dc3545 !important;
    color: #fff !important;
}
</style>