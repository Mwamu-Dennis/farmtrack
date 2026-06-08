<?php
/**
 * Admin Dashboard
 * FarmTrack - System administration and oversight
 */

session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Admin Dashboard";
$pageDescription = "System administration and oversight";

// Include configuration
require_once '../config/config.php';

// Get current user
$currentUser = getCurrentUser($db);

// =====================================================
// SYSTEM STATISTICS
// =====================================================

// User statistics
$stmt = $db->query("
    SELECT 
        COUNT(*) as total_users,
        SUM(CASE WHEN role = 'farmer' THEN 1 ELSE 0 END) as total_farmers,
        SUM(CASE WHEN role = 'worker' THEN 1 ELSE 0 END) as total_workers,
        SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as total_admins,
        SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as new_users_30d
    FROM users
");
$user_stats = $stmt->fetch();

// Farm statistics
$stmt = $db->query("
    SELECT 
        COUNT(DISTINCT farm_name) as total_farms,
        SUM(CASE WHEN farm_location IS NOT NULL AND farm_location != '' THEN 1 ELSE 0 END) as farms_with_location
    FROM users 
    WHERE farm_name IS NOT NULL AND farm_name != ''
");
$farm_stats = $stmt->fetch();

// Crop statistics
$stmt = $db->query("
    SELECT 
        COUNT(*) as total_crops,
        SUM(CASE WHEN status = 'growing' THEN 1 ELSE 0 END) as growing_crops,
        SUM(CASE WHEN status = 'harvested' THEN 1 ELSE 0 END) as harvested_crops,
        SUM(CASE WHEN YEAR(created_at) = YEAR(CURDATE()) THEN 1 ELSE 0 END) as crops_this_year
    FROM crops
");
$crop_stats = $stmt->fetch();

// Livestock statistics
$stmt = $db->query("
    SELECT 
        COUNT(*) as total_livestock,
        SUM(CASE WHEN health_status = 'healthy' THEN 1 ELSE 0 END) as healthy_livestock,
        SUM(CASE WHEN health_status IN ('sick', 'treatment') THEN 1 ELSE 0 END) as sick_livestock
    FROM livestock
");
$livestock_stats = $stmt->fetch();

// Inventory statistics
$stmt = $db->query("
    SELECT 
        COUNT(*) as total_inventory,
        SUM(quantity * unit_price) as total_inventory_value,
        SUM(CASE WHEN quantity <= reorder_level AND quantity > 0 THEN 1 ELSE 0 END) as low_stock_items
    FROM inventory
");
$inventory_stats = $stmt->fetch();

// Financial statistics
$stmt = $db->query("
    SELECT 
        COALESCE(SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END), 0) as total_income,
        COALESCE(SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END), 0) as total_expenses,
        COUNT(*) as total_transactions
    FROM financial_transactions
");
$finance_stats = $stmt->fetch();
$finance_stats['net_profit'] = $finance_stats['total_income'] - $finance_stats['total_expenses'];

// AI statistics
$stmt = $db->query("
    SELECT 
        COUNT(*) as total_detections,
        SUM(CASE WHEN detection_type = 'crop' THEN 1 ELSE 0 END) as crop_detections,
        SUM(CASE WHEN detection_type = 'livestock' THEN 1 ELSE 0 END) as livestock_detections
    FROM disease_detections
");
$ai_stats = $stmt->fetch();

// Task statistics
$stmt = $db->query("
    SELECT 
        COUNT(*) as total_tasks,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_tasks,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_tasks
    FROM tasks
");
$task_stats = $stmt->fetch();

// =====================================================
// RECENT ACTIVITIES
// =====================================================

$stmt = $db->query("
    SELECT a.*, u.full_name, u.email 
    FROM activity_logs a
    LEFT JOIN users u ON a.user_id = u.user_id
    ORDER BY a.created_at DESC 
    LIMIT 10
");
$recent_activities = $stmt->fetchAll();

// =====================================================
// RECENT REGISTRATIONS
// =====================================================

$stmt = $db->query("
    SELECT user_id, full_name, email, farm_name, role, created_at 
    FROM users 
    WHERE role != 'admin'
    ORDER BY created_at DESC 
    LIMIT 10
");
$recent_users = $stmt->fetchAll();

// =====================================================
// SYSTEM HEALTH
// =====================================================

$system_health = [];

// Database size
$stmt = $db->query("
    SELECT 
        ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as size_mb
    FROM information_schema.tables 
    WHERE table_schema = 'farmtrack_db'
");
$db_size = $stmt->fetch();
$system_health['db_size'] = $db_size['size_mb'] ?? 0;

// PHP version
$system_health['php_version'] = phpversion();

// Server software
$system_health['server_software'] = $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown';

// Upload directory writable
$upload_dir = APP_ROOT . '/assets/uploads/';
$system_health['uploads_writable'] = is_writable($upload_dir);

// Free disk space (simplified)
$system_health['disk_free'] = disk_free_space(APP_ROOT) / (1024 * 1024 * 1024); // GB
$system_health['disk_total'] = disk_total_space(APP_ROOT) / (1024 * 1024 * 1024); // GB
$system_health['disk_used_percent'] = round(($system_health['disk_total'] - $system_health['disk_free']) / $system_health['disk_total'] * 100, 1);

// =====================================================
// MONTHLY TRENDS (last 6 months)
// =====================================================

$monthly_users = [];
$monthly_transactions = [];

for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $month_name = date('M Y', strtotime("-$i months"));
    
    // Users registered
    $stmt = $db->prepare("
        SELECT COUNT(*) as count 
        FROM users 
        WHERE DATE_FORMAT(created_at, '%Y-%m') = ?
    ");
    $stmt->execute([$month]);
    $monthly_users[] = [
        'month' => $month_name,
        'count' => $stmt->fetch()['count']
    ];
    
    // Financial transactions
    $stmt = $db->prepare("
        SELECT 
            COALESCE(SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END), 0) as income,
            COALESCE(SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END), 0) as expenses
        FROM financial_transactions 
        WHERE DATE_FORMAT(transaction_date, '%Y-%m') = ?
    ");
    $stmt->execute([$month]);
    $data = $stmt->fetch();
    $monthly_transactions[] = [
        'month' => $month_name,
        'income' => $data['income'],
        'expenses' => $data['expenses']
    ];
}

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-crown"></i> Admin Dashboard</h1>
                    <p>System overview and management</p>
                </div>
                <div class="header-right">
                    <div class="system-time">
                        <i class="fas fa-clock"></i> <?php echo date('l, F j, Y H:i'); ?>
                    </div>
                </div>
            </div>

            <!-- System Status Banner -->
            <div class="system-status-banner">
                <div class="status-item">
                    <span class="status-label">System Status:</span>
                    <span class="status-value success">
                        <i class="fas fa-check-circle"></i> All Systems Operational
                    </span>
                </div>
                <div class="status-item">
                    <span class="status-label">Database:</span>
                    <span class="status-value success">
                        <i class="fas fa-database"></i> Connected
                    </span>
                </div>
                <div class="status-item">
                    <span class="status-label">Storage:</span>
                    <span class="status-value <?php echo $system_health['disk_used_percent'] > 85 ? 'warning' : 'success'; ?>">
                        <i class="fas fa-hdd"></i> <?php echo $system_health['disk_used_percent']; ?>% Used
                    </span>
                </div>
                <div class="status-item">
                    <span class="status-label">PHP Version:</span>
                    <span class="status-value info">
                        <i class="fas fa-code"></i> <?php echo $system_health['php_version']; ?>
                    </span>
                </div>
            </div>

            <!-- Key Metrics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $user_stats['total_users']; ?></h3>
                        <p>Total Users</p>
                        <small class="stat-detail">+<?php echo $user_stats['new_users_30d']; ?> in 30 days</small>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-users"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $farm_stats['total_farms']; ?></h3>
                        <p>Active Farms</p>
                        <small class="stat-detail"><?php echo $farm_stats['farms_with_location']; ?> with location</small>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-tractor"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $crop_stats['total_crops']; ?></h3>
                        <p>Total Crops</p>
                        <small class="stat-detail"><?php echo $crop_stats['growing_crops']; ?> growing</small>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-seedling"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $livestock_stats['total_livestock']; ?></h3>
                        <p>Total Livestock</p>
                        <small class="stat-detail"><?php echo $livestock_stats['healthy_livestock']; ?> healthy</small>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-paw"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatCurrency($inventory_stats['total_inventory_value'] ?? 0); ?></h3>
                        <p>Inventory Value</p>
                        <small class="stat-detail"><?php echo $inventory_stats['total_inventory'] ?? 0; ?> items</small>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-box"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $ai_stats['total_detections'] ?? 0; ?></h3>
                        <p>AI Detections</p>
                        <small class="stat-detail"><?php echo $ai_stats['crop_detections'] ?? 0; ?> crops, <?php echo $ai_stats['livestock_detections'] ?? 0; ?> livestock</small>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-robot"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $task_stats['total_tasks'] ?? 0; ?></h3>
                        <p>Total Tasks</p>
                        <small class="stat-detail"><?php echo $task_stats['pending_tasks'] ?? 0; ?> pending</small>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-tasks"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatCurrency($finance_stats['net_profit']); ?></h3>
                        <p>Net Profit (All Time)</p>
                        <small class="stat-detail"><?php echo $finance_stats['total_transactions']; ?> transactions</small>
                    </div>
                    <div class="stat-icon <?php echo $finance_stats['net_profit'] >= 0 ? 'success' : 'danger'; ?>">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="charts-row">
                <div class="chart-card">
                    <h3><i class="fas fa-user-plus"></i> User Registrations (Last 6 Months)</h3>
                    <div class="chart-container">
                        <canvas id="userChart"></canvas>
                    </div>
                </div>

                <div class="chart-card">
                    <h3><i class="fas fa-chart-line"></i> Financial Trends (Last 6 Months)</h3>
                    <div class="chart-container">
                        <canvas id="financeChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Two Column Layout -->
            <div class="details-grid">
                <!-- Recent Registrations -->
                <div class="details-card">
                    <h3><i class="fas fa-user-plus"></i> Recent Registrations</h3>
                    
                    <?php if (empty($recent_users)): ?>
                        <p class="text-muted">No recent registrations</p>
                    <?php else: ?>
                        <table class="mini-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_users as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td>
                                        <span class="role-badge role-<?php echo $user['role']; ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo timeAgo($user['created_at']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <div class="view-all-link">
                            <a href="users.php" class="btn-link">View All Users <i class="fas fa-arrow-right"></i></a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Recent Activities -->
                <div class="details-card">
                    <h3><i class="fas fa-history"></i> Recent System Activity</h3>
                    
                    <?php if (empty($recent_activities)): ?>
                        <p class="text-muted">No recent activity</p>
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
                                    <p class="activity-description">
                                        <strong><?php echo htmlspecialchars($activity['full_name'] ?? 'System'); ?>:</strong>
                                        <?php echo htmlspecialchars($activity['description']); ?>
                                    </p>
                                    <span class="activity-time"><?php echo timeAgo($activity['created_at']); ?></span>
                                </div>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="view-all-link">
                            <a href="logs.php" class="btn-link">View All Logs <i class="fas fa-arrow-right"></i></a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- System Health Cards -->
            <div class="health-grid">
                <div class="health-card">
                    <h4><i class="fas fa-database"></i> Database</h4>
                    <div class="health-details">
                        <div class="health-item">
                            <span class="health-label">Size:</span>
                            <span class="health-value"><?php echo $system_health['db_size']; ?> MB</span>
                        </div>
                        <div class="health-item">
                            <span class="health-label">Tables:</span>
                            <span class="health-value">15</span>
                        </div>
                        <div class="health-item">
                            <span class="health-label">Status:</span>
                            <span class="health-status success">Connected</span>
                        </div>
                    </div>
                </div>

                <div class="health-card">
                    <h4><i class="fas fa-hdd"></i> Storage</h4>
                    <div class="health-details">
                        <div class="health-item">
                            <span class="health-label">Used:</span>
                            <span class="health-value"><?php echo round($system_health['disk_total'] - $system_health['disk_free'], 1); ?> GB</span>
                        </div>
                        <div class="health-item">
                            <span class="health-label">Free:</span>
                            <span class="health-value"><?php echo round($system_health['disk_free'], 1); ?> GB</span>
                        </div>
                        <div class="health-item">
                            <span class="health-label">Usage:</span>
                            <span class="health-value">
                                <div class="progress-bar small">
                                    <div class="progress-fill" style="width: <?php echo $system_health['disk_used_percent']; ?>%; 
                                        background-color: <?php echo $system_health['disk_used_percent'] > 85 ? '#dc3545' : ($system_health['disk_used_percent'] > 70 ? '#ffc107' : '#28a745'); ?>;">
                                    </div>
                                </div>
                                <?php echo $system_health['disk_used_percent']; ?>%
                            </span>
                        </div>
                    </div>
                </div>

                <div class="health-card">
                    <h4><i class="fas fa-upload"></i> Uploads</h4>
                    <div class="health-details">
                        <div class="health-item">
                            <span class="health-label">Directory:</span>
                            <span class="health-value">/assets/uploads/</span>
                        </div>
                        <div class="health-item">
                            <span class="health-label">Writable:</span>
                            <span class="health-status <?php echo $system_health['uploads_writable'] ? 'success' : 'danger'; ?>">
                                <?php echo $system_health['uploads_writable'] ? 'Yes' : 'No'; ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="health-card">
                    <h4><i class="fas fa-server"></i> Server</h4>
                    <div class="health-details">
                        <div class="health-item">
                            <span class="health-label">Software:</span>
                            <span class="health-value"><?php echo $system_health['server_software']; ?></span>
                        </div>
                        <div class="health-item">
                            <span class="health-label">PHP:</span>
                            <span class="health-value"><?php echo $system_health['php_version']; ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <h3><i class="fas fa-bolt"></i> Admin Actions</h3>
                <div class="actions-grid">
                    <a href="users.php" class="action-btn">
                        <i class="fas fa-users-cog"></i>
                        <span>Manage Users</span>
                    </a>
                    <a href="logs.php" class="action-btn">
                        <i class="fas fa-history"></i>
                        <span>View Logs</span>
                    </a>
                    <a href="ai-models.php" class="action-btn">
                        <i class="fas fa-brain"></i>
                        <span>AI Models</span>
                    </a>
                    <a href="settings.php" class="action-btn">
                        <i class="fas fa-cog"></i>
                        <span>System Settings</span>
                    </a>
                    <a href="backup.php" class="action-btn">
                        <i class="fas fa-database"></i>
                        <span>Backup</span>
                    </a>
                    <a href="../reports/financial-report.php?type=yearly" class="action-btn">
                        <i class="fas fa-file-invoice"></i>
                        <span>System Report</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// User Registration Chart
const userCtx = document.getElementById('userChart').getContext('2d');
new Chart(userCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($monthly_users, 'month')); ?>,
        datasets: [{
            label: 'New Users',
            data: <?php echo json_encode(array_column($monthly_users, 'count')); ?>,
            backgroundColor: '#2E7D32',
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        }
    }
});

// Financial Trends Chart
const financeCtx = document.getElementById('financeChart').getContext('2d');
new Chart(financeCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($monthly_transactions, 'month')); ?>,
        datasets: [
            {
                label: 'Income',
                data: <?php echo json_encode(array_column($monthly_transactions, 'income')); ?>,
                borderColor: '#28a745',
                backgroundColor: 'rgba(40, 167, 69, 0.1)',
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#28a745'
            },
            {
                label: 'Expenses',
                data: <?php echo json_encode(array_column($monthly_transactions, 'expenses')); ?>,
                borderColor: '#dc3545',
                backgroundColor: 'rgba(220, 53, 69, 0.1)',
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#dc3545'
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'KSh ' + value.toLocaleString();
                    }
                }
            }
        }
    }
});
</script>

<style>
.system-status-banner {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 25px;
    box-shadow: var(--card-shadow);
    display: flex;
    flex-wrap: wrap;
    gap: 25px;
    align-items: center;
    border-left: 4px solid #2E7D32;
}

.status-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.95rem;
}

.status-label {
    color: #666;
    font-weight: 500;
}

.status-value {
    font-weight: 600;
}

.status-value.success {
    color: #28a745;
}

.status-value.warning {
    color: #ffc107;
}

.status-value.danger {
    color: #dc3545;
}

.status-value.info {
    color: #17a2b8;
}

.role-badge {
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: 600;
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

.mini-table {
    width: 100%;
    border-collapse: collapse;
}

.mini-table th {
    text-align: left;
    padding: 10px;
    background: #f8f9fa;
    font-size: 0.85rem;
    color: #666;
}

.mini-table td {
    padding: 10px;
    border-bottom: 1px solid #f0f0f0;
}

.view-all-link {
    text-align: right;
    margin-top: 15px;
}

.btn-link {
    color: #2E7D32;
    text-decoration: none;
    font-size: 0.9rem;
}

.btn-link:hover {
    text-decoration: underline;
}

.health-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin: 25px 0;
}

.health-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: var(--card-shadow);
}

.health-card h4 {
    margin-bottom: 15px;
    color: #333;
    display: flex;
    align-items: center;
    gap: 8px;
}

.health-card h4 i {
    color: #2E7D32;
}

.health-details {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.health-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 0.9rem;
}

.health-label {
    color: #666;
}

.health-value {
    font-weight: 500;
    color: #333;
}

.health-status {
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 600;
}

.health-status.success {
    background: #e8f5e9;
    color: #2e7d32;
}

.health-status.danger {
    background: #ffebee;
    color: #c62828;
}

.progress-bar.small {
    width: 80px;
    height: 6px;
    display: inline-block;
    margin-right: 8px;
}

.system-time {
    background: #f8f9fa;
    padding: 8px 15px;
    border-radius: 8px;
    color: #666;
    font-size: 0.9rem;
}

.system-time i {
    color: #2E7D32;
    margin-right: 5px;
}

@media (max-width: 768px) {
    .system-status-banner {
        flex-direction: column;
        gap: 10px;
    }
    
    .health-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
}
</style>

<?php include '../includes/footer.php'; ?>