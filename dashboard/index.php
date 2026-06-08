<?php
/**
 * Farmer Dashboard
 * FarmTrack - Main Dashboard for Farmers
 */

// Start session
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Dashboard";
$pageDescription = "Farm overview and statistics";

// Include configuration
require_once '../config/config.php';

// Get current user data
$currentUser = getCurrentUser($db);

// =====================================================
// DASHBOARD STATISTICS
// =====================================================

// Crop statistics
$stmt = $db->prepare("SELECT COUNT(*) as total FROM crops WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total_crops = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM crops WHERE user_id = ? AND status IN ('planted', 'growing')");
$stmt->execute([$_SESSION['user_id']]);
$active_crops = $stmt->fetch()['total'];

// Livestock statistics
$stmt = $db->prepare("SELECT COUNT(*) as total FROM livestock WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total_livestock = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM livestock WHERE user_id = ? AND health_status = 'healthy'");
$stmt->execute([$_SESSION['user_id']]);
$healthy_livestock = $stmt->fetch()['total'];

// Inventory statistics
$stmt = $db->prepare("
    SELECT COUNT(*) as total FROM inventory 
    WHERE user_id = ? AND quantity <= reorder_level AND quantity > 0
");
$stmt->execute([$_SESSION['user_id']]);
$low_inventory = $stmt->fetch()['total'];

$stmt = $db->prepare("
    SELECT COUNT(*) as total FROM inventory 
    WHERE user_id = ? AND expiry_date IS NOT NULL 
    AND expiry_date <= DATE_ADD(NOW(), INTERVAL 30 DAY)
    AND expiry_date >= CURDATE()
");
$stmt->execute([$_SESSION['user_id']]);
$expiring_soon = $stmt->fetch()['total'];

// Financial statistics (last 30 days)
$stmt = $db->prepare("
    SELECT 
        COALESCE(SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END), 0) as income,
        COALESCE(SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END), 0) as expenses
    FROM financial_transactions 
    WHERE user_id = ? AND transaction_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
");
$stmt->execute([$_SESSION['user_id']]);
$finance = $stmt->fetch();
$monthly_income = $finance['income'] ?? 0;
$monthly_expenses = $finance['expenses'] ?? 0;
$monthly_profit = $monthly_income - $monthly_expenses;

// =====================================================
// RECENT ACTIVITIES
// =====================================================
$recentActivities = [];
try {
    $stmt = $db->prepare("
        SELECT * FROM activity_logs 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $recentActivities = $stmt->fetchAll();
} catch (PDOException $e) {
    // Table might not exist yet
    $recentActivities = [];
}

// =====================================================
// UPCOMING TASKS
// =====================================================
$upcomingTasks = [];
try {
    $stmt = $db->prepare("
        SELECT * FROM tasks 
        WHERE user_id = ? AND status != 'completed' AND due_date IS NOT NULL
        ORDER BY due_date ASC 
        LIMIT 5
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $upcomingTasks = $stmt->fetchAll();
} catch (PDOException $e) {
    $upcomingTasks = [];
}

// =====================================================
// CHART DATA
// =====================================================

// Crop status distribution
$stmt = $db->prepare("
    SELECT status, COUNT(*) as count 
    FROM crops 
    WHERE user_id = ? 
    GROUP BY status
");
$stmt->execute([$_SESSION['user_id']]);
$cropStatus = $stmt->fetchAll();

// Livestock health distribution
$stmt = $db->prepare("
    SELECT health_status, COUNT(*) as count 
    FROM livestock 
    WHERE user_id = ? 
    GROUP BY health_status
");
$stmt->execute([$_SESSION['user_id']]);
$livestockHealth = $stmt->fetchAll();

// Monthly financial data for chart (last 6 months)
$monthlyData = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $monthName = date('M Y', strtotime("-$i months"));
    
    $stmt = $db->prepare("
        SELECT 
            COALESCE(SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END), 0) as income,
            COALESCE(SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END), 0) as expenses
        FROM financial_transactions 
        WHERE user_id = ? AND DATE_FORMAT(transaction_date, '%Y-%m') = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $month]);
    $data = $stmt->fetch();
    
    $monthlyData[] = [
        'month' => $monthName,
        'income' => $data['income'],
        'expenses' => $data['expenses'],
        'profit' => $data['income'] - $data['expenses']
    ];
}

// =====================================================
// AI INSIGHTS
// =====================================================
$aiInsights = [];

// Check low stock items
if ($low_inventory > 0) {
    $aiInsights[] = [
        'icon' => 'fa-boxes',
        'color' => 'warning',
        'title' => 'Low Stock Alert',
        'value' => $low_inventory,
        'description' => 'items below reorder level',
        'link' => '../inventory/index.php?stock_status=low'
    ];
}

// Check expiring items
if ($expiring_soon > 0) {
    $aiInsights[] = [
        'icon' => 'fa-clock',
        'color' => 'info',
        'title' => 'Expiring Soon',
        'value' => $expiring_soon,
        'description' => 'items expiring in 30 days',
        'link' => '../inventory/index.php?stock_status=expiring'
    ];
}

// Check upcoming tasks
if (count($upcomingTasks) > 0) {
    $aiInsights[] = [
        'icon' => 'fa-tasks',
        'color' => 'primary',
        'title' => 'Tasks Due',
        'value' => count($upcomingTasks),
        'description' => 'pending tasks',
        'link' => '../tasks/index.php'
    ];
}

// Check livestock health
$stmt = $db->prepare("
    SELECT COUNT(*) as count 
    FROM livestock 
    WHERE user_id = ? AND health_status IN ('sick', 'treatment')
");
$stmt->execute([$_SESSION['user_id']]);
$sickAnimals = $stmt->fetch()['count'];

if ($sickAnimals > 0) {
    $aiInsights[] = [
        'icon' => 'fa-heartbeat',
        'color' => 'danger',
        'title' => 'Health Alert',
        'value' => $sickAnimals,
        'description' => 'animals need attention',
        'link' => '../livestock/index.php?health=sick'
    ];
}

// Profitability insight
if ($monthly_profit > 0) {
    $profitMargin = $monthly_income > 0 ? round(($monthly_profit / $monthly_income) * 100, 1) : 0;
    $aiInsights[] = [
        'icon' => 'fa-chart-line',
        'color' => 'success',
        'title' => 'Profit Margin',
        'value' => $profitMargin . '%',
        'description' => 'last 30 days',
        'link' => '../finance/index.php'
    ];
}

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <!-- Welcome Banner -->
            <div class="welcome-banner">
                <div class="welcome-text">
                    <h1>Welcome back, <?php echo htmlspecialchars($currentUser['full_name']); ?>! 👋</h1>
                    <p><?php echo date('l, F j, Y'); ?> | <?php echo htmlspecialchars($currentUser['farm_name'] ?? 'Your Farm'); ?></p>
                </div>
                <div class="welcome-actions">
                    <a href="../crops/add.php" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Add Crop
                    </a>
                    <a href="../livestock/add.php" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Add Animal
                    </a>
                </div>
            </div>
            
            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $total_crops; ?></h3>
                        <p>Total Crops</p>
                        <small class="stat-detail"><?php echo $active_crops; ?> active</small>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-seedling"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $total_livestock; ?></h3>
                        <p>Total Livestock</p>
                        <small class="stat-detail"><?php echo $healthy_livestock; ?> healthy</small>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-paw"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $low_inventory; ?></h3>
                        <p>Low Stock Items</p>
                        <small class="stat-detail">Need reordering</small>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-boxes"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatCurrency($monthly_profit); ?></h3>
                        <p>Monthly Profit</p>
                        <small class="stat-detail <?php echo $monthly_profit >= 0 ? 'text-success' : 'text-danger'; ?>">
                            <?php echo $monthly_profit >= 0 ? '+' : ''; ?><?php echo formatCurrency($monthly_profit); ?>
                        </small>
                    </div>
                    <div class="stat-icon <?php echo $monthly_profit >= 0 ? 'success' : 'danger'; ?>">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
            </div>
            
            <!-- AI Insights Banner -->
            <?php if (!empty($aiInsights)): ?>
            <div class="ai-insights">
                <div class="insights-header">
                    <h3><i class="fas fa-robot"></i> AI-Powered Insights</h3>
                    <a href="../ai/recommendations.php" class="btn btn-outline-light btn-sm">View All</a>
                </div>
                <div class="insights-grid">
                    <?php foreach ($aiInsights as $insight): ?>
                    <a href="<?php echo $insight['link']; ?>" class="insight-card insight-<?php echo $insight['color']; ?>">
                        <div class="insight-icon">
                            <i class="fas <?php echo $insight['icon']; ?>"></i>
                        </div>
                        <div class="insight-content">
                            <h4><?php echo $insight['value']; ?></h4>
                            <p><?php echo $insight['title']; ?></p>
                            <small><?php echo $insight['description']; ?></small>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Charts Row -->
            <div class="charts-row">
                <!-- Financial Chart -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h3><i class="fas fa-chart-line"></i> Income vs Expenses</h3>
                        <span class="chart-period">Last 6 Months</span>
                    </div>
                    <div class="chart-container">
                        <canvas id="financeChart"></canvas>
                    </div>
                </div>
                
                <!-- Crop Status Chart -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h3><i class="fas fa-chart-pie"></i> Crop Status</h3>
                        <span class="chart-period">Current</span>
                    </div>
                    <div class="chart-container">
                        <canvas id="cropChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Activity & Tasks Grid -->
            <div class="activity-grid">
                <!-- Recent Activities -->
                <div class="activity-card">
                    <div class="card-header">
                        <h3><i class="fas fa-history"></i> Recent Activities</h3>
                        <a href="../reports/activity-log.php" class="view-all">View All</a>
                    </div>
                    <?php if (empty($recentActivities)): ?>
                        <div class="empty-state small">
                            <i class="fas fa-info-circle"></i>
                            <p>No recent activities</p>
                        </div>
                    <?php else: ?>
                        <ul class="activity-list">
                            <?php foreach ($recentActivities as $activity): ?>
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
                                    <p><?php echo htmlspecialchars($activity['description']); ?></p>
                                    <span class="activity-time"><?php echo timeAgo($activity['created_at']); ?></span>
                                </div>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
                
                <!-- Upcoming Tasks -->
                <div class="activity-card">
                    <div class="card-header">
                        <h3><i class="fas fa-tasks"></i> Upcoming Tasks</h3>
                        <a href="../tasks/index.php" class="view-all">View All</a>
                    </div>
                    <?php if (empty($upcomingTasks)): ?>
                        <div class="empty-state small">
                            <i class="fas fa-check-circle"></i>
                            <p>No pending tasks</p>
                        </div>
                    <?php else: ?>
                        <ul class="task-list">
                            <?php foreach ($upcomingTasks as $task): ?>
                            <li class="task-item" data-task-id="<?php echo $task['task_id']; ?>">
                                <div class="task-check <?php echo $task['status'] == 'completed' ? 'checked' : ''; ?>" 
                                     onclick="toggleTask(<?php echo $task['task_id']; ?>)"></div>
                                <div class="task-content">
                                    <h6><?php echo htmlspecialchars($task['task_title']); ?></h6>
                                    <p>Due: <?php echo formatDate($task['due_date']); ?></p>
                                </div>
                                <span class="task-priority priority-<?php echo $task['priority']; ?>">
                                    <?php echo ucfirst($task['priority']); ?>
                                </span>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="quick-actions">
                <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                <div class="actions-grid">
                    <a href="../crops/add.php" class="action-btn">
                        <i class="fas fa-seedling"></i>
                        <span>Add Crop</span>
                    </a>
                    <a href="../livestock/add.php" class="action-btn">
                        <i class="fas fa-paw"></i>
                        <span>Add Animal</span>
                    </a>
                    <a href="../inventory/add.php" class="action-btn">
                        <i class="fas fa-box"></i>
                        <span>Add Item</span>
                    </a>
                    <a href="../finance/add-transaction.php" class="action-btn">
                        <i class="fas fa-money-bill"></i>
                        <span>Add Transaction</span>
                    </a>
                    <a href="../tasks/add.php" class="action-btn">
                        <i class="fas fa-check-circle"></i>
                        <span>Add Task</span>
                    </a>
                    <a href="../ai/disease-detection.php" class="action-btn">
                        <i class="fas fa-microscope"></i>
                        <span>Check Disease</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Financial Chart
const financeCtx = document.getElementById('financeChart').getContext('2d');
new Chart(financeCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($monthlyData, 'month')); ?>,
        datasets: [
            {
                label: 'Income',
                data: <?php echo json_encode(array_column($monthlyData, 'income')); ?>,
                borderColor: '#28a745',
                backgroundColor: 'rgba(40, 167, 69, 0.1)',
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#28a745'
            },
            {
                label: 'Expenses',
                data: <?php echo json_encode(array_column($monthlyData, 'expenses')); ?>,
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

// Crop Status Chart
const cropCtx = document.getElementById('cropChart').getContext('2d');
new Chart(cropCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_column($cropStatus, 'status')); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($cropStatus, 'count')); ?>,
            backgroundColor: [
                '#4CAF50',
                '#FFC107',
                '#2196F3',
                '#F44336',
                '#9C27B0'
            ],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        },
        cutout: '70%'
    }
});

// Toggle task completion
function toggleTask(taskId) {
    fetch('../api/toggle-task.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ task_id: taskId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        }
    });
}
</script>

<style>
.welcome-banner {
    background: linear-gradient(135deg, #2E7D32 0%, #4CAF50 100%);
    border-radius: 12px;
    padding: 25px 30px;
    margin-bottom: 30px;
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
}

.welcome-text h1 {
    margin-bottom: 5px;
    font-size: 1.8rem;
}

.welcome-text p {
    margin: 0;
    opacity: 0.9;
}

.welcome-actions {
    display: flex;
    gap: 10px;
}

.btn-sm {
    padding: 8px 16px;
    font-size: 0.9rem;
}

.stat-detail {
    display: block;
    font-size: 0.75rem;
    color: #666;
    margin-top: 3px;
}

.text-success {
    color: #28a745;
}

.text-danger {
    color: #dc3545;
}

.ai-insights {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 30px;
    color: white;
}

.insights-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.insights-header h3 {
    margin: 0;
    display: flex;
    align-items: center;
    gap: 8px;
}

.btn-outline-light {
    border: 1px solid rgba(0, 0, 0, 0.5);
    color: white;
    background: transparent;
    padding: 5px 15px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 0.9rem;
    transition: all 0.3s;
}

.btn-outline-light:hover {
    background: white;
    color: #667eea;
}

.insights-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
}

.insight-card {
    background: rgba(255,255,255,0.1);
    border-radius: 10px;
    padding: 15px;
    display: flex;
    align-items: center;
    gap: 15px;
    text-decoration: none;
    color: white;
    transition: all 0.3s;
}

.insight-card:hover {
    background: rgba(255,255,255,0.2);
    transform: translateY(-2px);
}

.insight-primary .insight-icon { background: rgba(33, 150, 243, 0.3); }
.insight-success .insight-icon { background: rgba(40, 167, 69, 0.3); }
.insight-warning .insight-icon { background: rgba(255, 193, 7, 0.3); }
.insight-danger .insight-icon { background: rgba(220, 53, 69, 0.3); }
.insight-info .insight-icon { background: rgba(23, 162, 184, 0.3); }

.insight-icon {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}

.insight-content {
    flex: 1;
}

.insight-content h4 {
    margin: 0 0 3px;
    font-size: 1.3rem;
}

.insight-content p {
    margin: 0 0 2px;
    font-size: 0.9rem;
    opacity: 0.9;
}

.insight-content small {
    font-size: 0.75rem;
    opacity: 0.7;
}

.charts-row {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 25px;
    margin-bottom: 30px;
}

.chart-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: var(--card-shadow);
}

.chart-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.chart-header h3 {
    margin: 0;
    font-size: 1rem;
    color: #333;
}

.chart-period {
    font-size: 0.8rem;
    color: #999;
}

.chart-container {
    height: 250px;
    position: relative;
}

.activity-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 25px;
    margin-bottom: 30px;
}

.activity-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: var(--card-shadow);
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.card-header h3 {
    margin: 0;
    font-size: 1rem;
    display: flex;
    align-items: center;
    gap: 8px;
}

.view-all {
    color: #2E7D32;
    text-decoration: none;
    font-size: 0.85rem;
}

.view-all:hover {
    text-decoration: underline;
}

.activity-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.activity-item {
    display: flex;
    gap: 12px;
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
    color: #2E7D32;
}

.activity-details {
    flex: 1;
}

.activity-details p {
    margin: 0 0 3px;
    font-size: 0.9rem;
}

.activity-time {
    font-size: 0.75rem;
    color: #999;
}

.task-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.task-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 0;
    border-bottom: 1px solid #f0f0f0;
}

.task-item:last-child {
    border-bottom: none;
}

.task-check {
    width: 20px;
    height: 20px;
    border: 2px solid #ddd;
    border-radius: 4px;
    cursor: pointer;
    transition: all 0.3s;
}

.task-check.checked {
    background: #28a745;
    border-color: #28a745;
    position: relative;
}

.task-check.checked::after {
    content: '\f00c';
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
    color: #fff;
    font-size: 12px;
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
}

.task-content {
    flex: 1;
}

.task-content h6 {
    margin: 0 0 3px;
    font-size: 0.95rem;
}

.task-content p {
    margin: 0;
    font-size: 0.8rem;
    color: #999;
}

.task-priority {
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 0.7rem;
    font-weight: 600;
}

.priority-low {
    background: #e8f5e9;
    color: #2e7d32;
}

.priority-medium {
    background: #fff3e0;
    color: #f57c00;
}

.priority-high {
    background: #ffebee;
    color: #c62828;
}

.priority-urgent {
    background: #dc3545;
    color: #fff;
}

.empty-state.small {
    text-align: center;
    padding: 30px 20px;
    color: #999;
}

.empty-state.small i {
    font-size: 2rem;
    margin-bottom: 10px;
}

.quick-actions {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: var(--card-shadow);
}

.quick-actions h3 {
    margin-bottom: 15px;
    font-size: 1rem;
    display: flex;
    align-items: center;
    gap: 8px;
}

.actions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 10px;
}

.action-btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    padding: 15px;
    background: #f8f9fa;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    color: #333;
    text-decoration: none;
    transition: all 0.3s;
}

.action-btn:hover {
    background: #2E7D32;
    color: #fff;
    transform: translateY(-2px);
}

.action-btn i {
    font-size: 1.2rem;
}

.action-btn span {
    font-size: 0.8rem;
    text-align: center;
}

@media (max-width: 768px) {
    .charts-row,
    .activity-grid {
        grid-template-columns: 1fr;
    }
    
    .welcome-banner {
        flex-direction: column;
        text-align: center;
    }
    
    .insights-grid {
        grid-template-columns: 1fr;
    }
    
    .actions-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 480px) {
    .actions-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>

<?php include '../includes/footer.php'; ?>
