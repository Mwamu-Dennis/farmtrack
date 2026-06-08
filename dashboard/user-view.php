<?php
/**
 * View User Details
 * FarmTrack - View user information (Dashboard version)
 */

session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "View User";
$pageDescription = "View user details and statistics";

// Include configuration
require_once '../config/config.php';

// Check if user ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "No user ID provided";
    header("Location: users.php");
    exit();
}

$user_id = (int)$_GET['id'];

// Get user details
$stmt = $db->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION['error'] = "User not found";
    header("Location: users.php");
    exit();
}

// Get user statistics
$stats = [];

// Total crops
$stmt = $db->prepare("SELECT COUNT(*) as total FROM crops WHERE user_id = ?");
$stmt->execute([$user_id]);
$stats['total_crops'] = $stmt->fetch()['total'];

// Active crops
$stmt = $db->prepare("SELECT COUNT(*) as total FROM crops WHERE user_id = ? AND status IN ('planted', 'growing')");
$stmt->execute([$user_id]);
$stats['active_crops'] = $stmt->fetch()['total'];

// Total livestock
$stmt = $db->prepare("SELECT COUNT(*) as total FROM livestock WHERE user_id = ?");
$stmt->execute([$user_id]);
$stats['total_livestock'] = $stmt->fetch()['total'];

// Healthy livestock
$stmt = $db->prepare("SELECT COUNT(*) as total FROM livestock WHERE user_id = ? AND health_status = 'healthy'");
$stmt->execute([$user_id]);
$stats['healthy_livestock'] = $stmt->fetch()['total'];

// Total inventory items
$stmt = $db->prepare("SELECT COUNT(*) as total FROM inventory WHERE user_id = ?");
$stmt->execute([$user_id]);
$stats['total_inventory'] = $stmt->fetch()['total'];

// Total transactions
$stmt = $db->prepare("SELECT COUNT(*) as total FROM financial_transactions WHERE user_id = ?");
$stmt->execute([$user_id]);
$stats['total_transactions'] = $stmt->fetch()['total'];

// Total income
$stmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM financial_transactions WHERE user_id = ? AND transaction_type = 'income'");
$stmt->execute([$user_id]);
$stats['total_income'] = $stmt->fetch()['total'];

// Total expenses
$stmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM financial_transactions WHERE user_id = ? AND transaction_type = 'expense'");
$stmt->execute([$user_id]);
$stats['total_expenses'] = $stmt->fetch()['total'];

// Recent activity
$stmt = $db->prepare("
    SELECT * FROM activity_logs 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 10
");
$stmt->execute([$user_id]);
$recent_activities = $stmt->fetchAll();

// Get current user for sidebar
$currentUser = getCurrentUser($db);

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-user"></i> User Details</h1>
                    <p>Viewing user: <?php echo htmlspecialchars($user['full_name']); ?></p>
                </div>
                <div class="header-right">
                    <a href="user-edit.php?id=<?php echo $user_id; ?>" class="btn btn-primary">
                        <i class="fas fa-edit"></i> Edit User
                    </a>
                    <a href="users.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Users
                    </a>
                </div>
            </div>

            <!-- User Profile Card -->
            <div class="profile-card">
                <div class="profile-header">
                    <div class="profile-avatar">
                        <?php if (!empty($user['profile_image'])): ?>
                            <img src="../assets/uploads/profiles/<?php echo $user['profile_image']; ?>" alt="Profile">
                        <?php else: ?>
                            <div class="avatar-placeholder">
                                <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="profile-info">
                        <h2><?php echo htmlspecialchars($user['full_name']); ?></h2>
                        <p class="text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                        <div class="profile-meta">
                            <span class="badge role-<?php echo $user['role']; ?>">
                                <i class="fas fa-<?php 
                                    echo $user['role'] == 'admin' ? 'crown' : 
                                        ($user['role'] == 'farmer' ? 'tractor' : 'user'); 
                                ?>"></i>
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                            <span class="badge badge-info">
                                <i class="fas fa-calendar"></i>
                                Joined: <?php echo formatDate($user['created_at']); ?>
                            </span>
                            <?php
                            // Get last login
                            $loginStmt = $db->prepare("SELECT created_at FROM activity_logs WHERE user_id = ? AND action = 'login' ORDER BY created_at DESC LIMIT 1");
                            $loginStmt->execute([$user_id]);
                            $lastLogin = $loginStmt->fetch();
                            if ($lastLogin):
                            ?>
                            <span class="badge badge-secondary">
                                <i class="fas fa-clock"></i>
                                Last login: <?php echo timeAgo($lastLogin['created_at']); ?>
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $stats['total_crops']; ?></h3>
                        <p>Total Crops</p>
                        <small><?php echo $stats['active_crops']; ?> active</small>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-seedling"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $stats['total_livestock']; ?></h3>
                        <p>Total Livestock</p>
                        <small><?php echo $stats['healthy_livestock']; ?> healthy</small>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-paw"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $stats['total_inventory']; ?></h3>
                        <p>Inventory Items</p>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-box"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $stats['total_transactions']; ?></h3>
                        <p>Transactions</p>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                </div>
            </div>

            <!-- Two Column Layout -->
            <div class="details-grid">
                <!-- Personal Information -->
                <div class="details-card">
                    <h3><i class="fas fa-user"></i> Personal Information</h3>
                    <table class="details-table">
                        <tr>
                            <th>Full Name:</th>
                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                        </tr>
                        <tr>
                            <th>Email:</th>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                        </tr>
                        <tr>
                            <th>Phone:</th>
                            <td><?php echo htmlspecialchars($user['phone'] ?? 'Not provided'); ?></td>
                        </tr>
                        <tr>
                            <th>Role:</th>
                            <td>
                                <span class="role-badge role-<?php echo $user['role']; ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Farm Information -->
                <div class="details-card">
                    <h3><i class="fas fa-tractor"></i> Farm Information</h3>
                    <table class="details-table">
                        <tr>
                            <th>Farm Name:</th>
                            <td><?php echo htmlspecialchars($user['farm_name'] ?? 'Not set'); ?></td>
                        </tr>
                        <tr>
                            <th>Farm Location:</th>
                            <td><?php echo htmlspecialchars($user['farm_location'] ?? 'Not set'); ?></td>
                        </tr>
                        <tr>
                            <th>Member Since:</th>
                            <td><?php echo formatDate($user['created_at']); ?></td>
                        </tr>
                        <tr>
                            <th>Last Updated:</th>
                            <td><?php echo $user['updated_at'] ? timeAgo($user['updated_at']) : 'Never'; ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Financial Summary -->
            <div class="details-card">
                <h3><i class="fas fa-chart-line"></i> Financial Summary</h3>
                <div class="financial-summary">
                    <div class="summary-item">
                        <span class="label">Total Income:</span>
                        <span class="value income"><?php echo formatCurrency($stats['total_income']); ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="label">Total Expenses:</span>
                        <span class="value expense"><?php echo formatCurrency($stats['total_expenses']); ?></span>
                    </div>
                    <div class="summary-item total">
                        <span class="label">Net Profit:</span>
                        <span class="value <?php echo ($stats['total_income'] - $stats['total_expenses']) >= 0 ? 'income' : 'expense'; ?>">
                            <?php echo formatCurrency($stats['total_income'] - $stats['total_expenses']); ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="details-card">
                <h3><i class="fas fa-history"></i> Recent Activity</h3>
                <?php if (empty($recent_activities)): ?>
                    <p class="text-muted">No recent activity found.</p>
                <?php else: ?>
                    <ul class="activity-list">
                        <?php foreach ($recent_activities as $activity): ?>
                        <li class="activity-item">
                            <div class="activity-icon">
                                <i class="fas fa-<?php 
                                    echo $activity['action'] == 'login' ? 'sign-in-alt' : 
                                        ($activity['action'] == 'add' ? 'plus-circle' : 
                                        ($activity['action'] == 'update' ? 'edit' : 
                                        ($activity['action'] == 'delete' ? 'trash' : 'info-circle'))); 
                                ?>"></i>
                            </div>
                            <div class="activity-details">
                                <p class="activity-description"><?php echo htmlspecialchars($activity['description']); ?></p>
                                <span class="activity-time"><?php echo timeAgo($activity['created_at']); ?></span>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.profile-card {
    background: #fff;
    border-radius: 12px;
    padding: 30px;
    margin-bottom: 25px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.profile-header {
    display: flex;
    align-items: center;
    gap: 30px;
    flex-wrap: wrap;
}

.profile-avatar {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    overflow: hidden;
    border: 4px solid #2E7D32;
}

.profile-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.avatar-placeholder {
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, #2E7D32 0%, #1B5E20 100%);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 3rem;
    font-weight: 600;
}

.profile-info {
    flex: 1;
}

.profile-info h2 {
    margin-bottom: 5px;
    color: #333;
}

.profile-meta {
    display: flex;
    gap: 10px;
    margin-top: 10px;
    flex-wrap: wrap;
}

.badge {
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.badge.role-admin {
    background: #ffebee;
    color: #c62828;
}

.badge.role-farmer {
    background: #e8f5e9;
    color: #2e7d32;
}

.badge.role-worker {
    background: #e3f2fd;
    color: #1976d2;
}

.badge.badge-info {
    background: #e3f2fd;
    color: #1976d2;
}

.badge.badge-secondary {
    background: #f5f5f5;
    color: #616161;
}

.details-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 25px;
    margin-bottom: 25px;
}

.details-card {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.details-card h3 {
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #f0f0f0;
    display: flex;
    align-items: center;
    gap: 8px;
    color: #333;
}

.details-card h3 i {
    color: #2E7D32;
}

.details-table {
    width: 100%;
}

.details-table th {
    text-align: left;
    padding: 12px 0;
    color: #666;
    font-weight: 500;
    width: 140px;
}

.details-table td {
    padding: 12px 0;
    color: #333;
}

.role-badge {
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 600;
    display: inline-block;
}

.role-farmer {
    background: #e8f5e9;
    color: #2e7d32;
}

.role-worker {
    background: #e3f2fd;
    color: #1976d2;
}

.role-admin {
    background: #ffebee;
    color: #c62828;
}

.financial-summary {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.summary-item {
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
}

.summary-item.total {
    background: #e8f5e9;
}

.summary-item .label {
    display: block;
    font-size: 0.85rem;
    color: #666;
    margin-bottom: 5px;
}

.summary-item .value {
    display: block;
    font-size: 1.3rem;
    font-weight: 600;
}

.summary-item .value.income {
    color: #28a745;
}

.summary-item .value.expense {
    color: #dc3545;
}

.activity-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.activity-item {
    display: flex;
    gap: 15px;
    padding: 12px 0;
    border-bottom: 1px solid #f0f0f0;
}

.activity-item:last-child {
    border-bottom: none;
}

.activity-icon {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    background: #f8f9fa;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #2E7D32;
}

.activity-details {
    flex: 1;
}

.activity-description {
    margin-bottom: 3px;
    color: #333;
}

.activity-time {
    font-size: 0.8rem;
    color: #999;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 25px;
}

.stat-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.stat-info h3 {
    font-size: 1.8rem;
    margin-bottom: 5px;
    color: #333;
}

.stat-info p {
    margin: 0;
    color: #666;
    font-size: 0.9rem;
}

.stat-info small {
    font-size: 0.75rem;
    color: #999;
}

.stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}

.stat-icon.primary {
    background: #e3f2fd;
    color: #1976d2;
}

.stat-icon.success {
    background: #e8f5e9;
    color: #2e7d32;
}

.stat-icon.warning {
    background: #fff3e0;
    color: #f57c00;
}

.stat-icon.info {
    background: #e0f2f1;
    color: #009688;
}

@media (max-width: 768px) {
    .details-grid {
        grid-template-columns: 1fr;
    }
    
    .financial-summary {
        grid-template-columns: 1fr;
    }
    
    .profile-header {
        flex-direction: column;
        text-align: center;
    }
    
    .profile-meta {
        justify-content: center;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include '../includes/footer.php'; ?>