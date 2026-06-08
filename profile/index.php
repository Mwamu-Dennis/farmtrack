 <?php
/**
 * Profile Page
 * FarmTrack - View user profile
 */

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "My Profile";

// Include configuration
require_once '../config/config.php';

// Get current user data
$currentUser = getCurrentUser($db);

// Get user statistics
$stats = [];

// Total crops
$stmt = $db->prepare("SELECT COUNT(*) as total FROM crops WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$stats['total_crops'] = $stmt->fetch()['total'];

// Total livestock
$stmt = $db->prepare("SELECT COUNT(*) as total FROM livestock WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$stats['total_livestock'] = $stmt->fetch()['total'];

// Total inventory items
$stmt = $db->prepare("SELECT COUNT(*) as total FROM inventory WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$stats['total_inventory'] = $stmt->fetch()['total'];

// Total transactions
$stmt = $db->prepare("SELECT COUNT(*) as total FROM financial_transactions WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$stats['total_transactions'] = $stmt->fetch()['total'];

// Member since
$member_since = date('F Y', strtotime($currentUser['created_at']));

// Get recent activity
$stmt = $db->prepare("
    SELECT * FROM activity_logs 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id']]);
$recent_activity = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-user-circle"></i> My Profile</h1>
                    <p>View and manage your account information</p>
                </div>
                <div class="header-right">
                    <a href="edit.php" class="btn btn-primary">
                        <i class="fas fa-edit"></i> Edit Profile
                    </a>
                    <a href="change-password.php" class="btn btn-outline">
                        <i class="fas fa-key"></i> Change Password
                    </a>
                </div>
            </div>

            <!-- Profile Overview -->
            <div class="profile-overview">
                <div class="profile-avatar-section">
                    <div class="profile-avatar">
                        <?php if (!empty($currentUser['profile_image'])): ?>
                            <img src="../assets/uploads/profiles/<?php echo $currentUser['profile_image']; ?>" alt="Profile Picture">
                        <?php else: ?>
                            <div class="avatar-placeholder">
                                <?php 
                                $initials = '';
                                $name_parts = explode(' ', $currentUser['full_name']);
                                foreach ($name_parts as $part) {
                                    $initials .= strtoupper(substr($part, 0, 1));
                                }
                                echo $initials ?: 'U';
                                ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <h2><?php echo htmlspecialchars($currentUser['full_name']); ?></h2>
                    <p class="profile-role"><?php echo ucfirst($currentUser['role']); ?></p>
                    <p class="profile-member">Member since <?php echo $member_since; ?></p>
                </div>

                <div class="profile-stats">
                    <div class="stat-card">
                        <div class="stat-info">
                            <h3><?php echo $stats['total_crops']; ?></h3>
                            <p>Crops</p>
                        </div>
                        <div class="stat-icon primary">
                            <i class="fas fa-seedling"></i>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-info">
                            <h3><?php echo $stats['total_livestock']; ?></h3>
                            <p>Animals</p>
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
            </div>

            <!-- Profile Details Grid -->
            <div class="profile-grid">
                <!-- Personal Information -->
                <div class="profile-card">
                    <h3><i class="fas fa-user"></i> Personal Information</h3>
                    <table class="profile-table">
                        <tr>
                            <th>Full Name:</th>
                            <td><?php echo htmlspecialchars($currentUser['full_name']); ?></td>
                        </tr>
                        <tr>
                            <th>Email Address:</th>
                            <td><?php echo htmlspecialchars($currentUser['email']); ?></td>
                        </tr>
                        <tr>
                            <th>Phone Number:</th>
                            <td><?php echo htmlspecialchars($currentUser['phone'] ?? 'Not provided'); ?></td>
                        </tr>
                        <tr>
                            <th>Role:</th>
                            <td><span class="role-badge role-<?php echo $currentUser['role']; ?>"><?php echo ucfirst($currentUser['role']); ?></span></td>
                        </tr>
                    </table>
                </div>

                <!-- Farm Information -->
                <div class="profile-card">
                    <h3><i class="fas fa-tractor"></i> Farm Information</h3>
                    <table class="profile-table">
                        <tr>
                            <th>Farm Name:</th>
                            <td><?php echo htmlspecialchars($currentUser['farm_name'] ?? 'Not set'); ?></td>
                        </tr>
                        <tr>
                            <th>Farm Location:</th>
                            <td><?php echo htmlspecialchars($currentUser['farm_location'] ?? 'Not set'); ?></td>
                        </tr>
                        <tr>
                            <th>Account Created:</th>
                            <td><?php echo formatDate($currentUser['created_at'], 'F j, Y'); ?></td>
                        </tr>
                        <tr>
                            <th>Last Updated:</th>
                            <td><?php echo $currentUser['updated_at'] ? timeAgo($currentUser['updated_at']) : 'Never'; ?></td>
                        </tr>
                    </table>
                </div>

                <!-- Account Statistics -->
                <div class="profile-card">
                    <h3><i class="fas fa-chart-bar"></i> Account Statistics</h3>
                    <ul class="stats-list">
                        <li>
                            <span class="stat-label">Total Crops Planted:</span>
                            <span class="stat-value"><?php echo $stats['total_crops']; ?></span>
                        </li>
                        <li>
                            <span class="stat-label">Livestock Owned:</span>
                            <span class="stat-value"><?php echo $stats['total_livestock']; ?></span>
                        </li>
                        <li>
                            <span class="stat-label">Inventory Items:</span>
                            <span class="stat-value"><?php echo $stats['total_inventory']; ?></span>
                        </li>
                        <li>
                            <span class="stat-label">Financial Transactions:</span>
                            <span class="stat-value"><?php echo $stats['total_transactions']; ?></span>
                        </li>
                    </ul>
                </div>

                <!-- Recent Activity -->
                <div class="profile-card">
                    <h3><i class="fas fa-history"></i> Recent Activity</h3>
                    <?php if (empty($recent_activity)): ?>
                        <p class="text-muted">No recent activity to display.</p>
                    <?php else: ?>
                        <ul class="activity-list">
                            <?php foreach ($recent_activity as $activity): ?>
                            <li class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-<?php 
                                        echo $activity['action'] == 'login' ? 'sign-in-alt' : 
                                            ($activity['action'] == 'add' ? 'plus-circle' : 
                                            ($activity['action'] == 'update' ? 'edit' : 'info-circle')); 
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

            <!-- Account Actions -->
            <div class="profile-actions">
                <h3><i class="fas fa-cog"></i> Account Settings</h3>
                <div class="actions-grid">
                    <a href="edit.php" class="action-card">
                        <i class="fas fa-user-edit"></i>
                        <h4>Edit Profile</h4>
                        <p>Update your personal information and farm details</p>
                    </a>
                    <a href="change-password.php" class="action-card">
                        <i class="fas fa-key"></i>
                        <h4>Change Password</h4>
                        <p>Update your password for security</p>
                    </a>
                    <a href="../settings/notifications.php" class="action-card">
                        <i class="fas fa-bell"></i>
                        <h4>Notification Settings</h4>
                        <p>Manage your alert preferences</p>
                    </a>
                    
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function exportData() {
    alert('Data export feature coming soon!');
}
</script>

<style>
.profile-overview {
    background: #fff;
    border-radius: 12px;
    padding: 30px;
    margin-bottom: 30px;
    box-shadow: var(--card-shadow);
}

.profile-avatar-section {
    text-align: center;
    margin-bottom: 30px;
}

.profile-avatar {
    width: 120px;
    height: 120px;
    margin: 0 auto 20px;
    position: relative;
}

.profile-avatar img {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid var(--primary-light);
}

.avatar-placeholder {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    background: var(--gradient-primary);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 3rem;
    font-weight: 600;
    border: 4px solid var(--primary-light);
}

.profile-avatar-section h2 {
    margin-bottom: 5px;
}

.profile-role {
    color: var(--primary);
    font-weight: 500;
    margin-bottom: 5px;
}

.profile-member {
    color: #666;
    font-size: 0.9rem;
}

.profile-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
}

.profile-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 25px;
    margin-bottom: 30px;
}

.profile-card {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    box-shadow: var(--card-shadow);
}

.profile-card h3 {
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #f0f0f0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.profile-card h3 i {
    color: var(--primary);
}

.profile-table {
    width: 100%;
}

.profile-table tr {
    border-bottom: 1px solid #f0f0f0;
}

.profile-table tr:last-child {
    border-bottom: none;
}

.profile-table th {
    text-align: left;
    padding: 12px 0;
    color: #666;
    font-weight: 500;
    width: 40%;
}

.profile-table td {
    padding: 12px 0;
}

.role-badge {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 500;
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
    color: #1565c0;
}

.stats-list {
    list-style: none;
    padding: 0;
}

.stats-list li {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px solid #f0f0f0;
}

.stats-list li:last-child {
    border-bottom: none;
}

.stat-label {
    color: #666;
}

.stat-value {
    font-weight: 600;
    color: #333;
}

.activity-list {
    list-style: none;
    padding: 0;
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
    width: 36px;
    height: 36px;
    border-radius: 8px;
    background: #f8f9fa;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary);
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

.profile-actions {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    box-shadow: var(--card-shadow);
}

.profile-actions h3 {
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.actions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.action-card {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 20px;
    text-align: center;
    text-decoration: none;
    color: inherit;
    transition: all 0.3s;
    border: 1px solid #e0e0e0;
}

.action-card:hover {
    transform: translateY(-3px);
    box-shadow: var(--card-shadow);
    border-color: var(--primary);
}

.action-card i {
    font-size: 2rem;
    color: var(--primary);
    margin-bottom: 15px;
}

.action-card h4 {
    margin-bottom: 10px;
}

.action-card p {
    margin: 0;
    font-size: 0.85rem;
    color: #666;
}

@media (max-width: 768px) {
    .profile-stats {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .profile-grid {
        grid-template-columns: 1fr;
    }
    
    .actions-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
