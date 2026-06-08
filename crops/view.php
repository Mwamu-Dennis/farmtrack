 <?php
/**
 * View Crop Details
 * FarmTrack - Detailed crop information
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Crop Details";

require_once '../config/config.php';

$crop_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$crop_id) {
    $_SESSION['error'] = "Invalid crop ID";
    header("Location: index.php");
    exit();
}

// Get crop details
$stmt = $db->prepare("
    SELECT c.*, 
           (SELECT COUNT(*) FROM tasks WHERE reference_id = c.crop_id AND category = 'crop') as total_tasks,
           (SELECT COUNT(*) FROM tasks WHERE reference_id = c.crop_id AND category = 'crop' AND status = 'completed') as completed_tasks
    FROM crops c 
    WHERE c.crop_id = ? AND c.user_id = ?
");
$stmt->execute([$crop_id, $_SESSION['user_id']]);
$crop = $stmt->fetch();

if (!$crop) {
    $_SESSION['error'] = "Crop not found";
    header("Location: index.php");
    exit();
}

// Get growth timeline/history
$stmt = $db->prepare("
    SELECT * FROM activity_logs 
    WHERE description LIKE ? 
    ORDER BY created_at DESC 
    LIMIT 10
");
$stmt->execute(["%crop%$crop_id%"]);
$history = $stmt->fetchAll();

// Get related tasks
$stmt = $db->prepare("
    SELECT * FROM tasks 
    WHERE reference_id = ? AND category = 'crop' 
    ORDER BY due_date ASC
");
$stmt->execute([$crop_id]);
$tasks = $stmt->fetchAll();

// Get AI prediction for this crop (simulated)
$aiPrediction = [
    'yield_estimate' => $crop['expected_yield'] * (0.85 + (rand(0, 20) / 100)),
    'harvest_readiness' => rand(70, 95),
    'disease_risk' => rand(10, 40),
    'recommendations' => [
        'Apply fertilizer in next 7 days',
        'Monitor for aphids',
        'Irrigation needed in 3 days'
    ]
];

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-seedling"></i> <?php echo htmlspecialchars($crop['crop_name']); ?></h1>
                    <p><?php echo htmlspecialchars($crop['variety'] ?? 'No variety specified'); ?></p>
                </div>
                <div class="header-right">
                    <a href="edit.php?id=<?php echo $crop_id; ?>" class="btn btn-primary">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>
            
            <!-- Status Banner -->
            <div class="status-banner status-<?php echo $crop['status']; ?>">
                <div class="status-icon">
                    <i class="fas fa-<?php 
                        echo $crop['status'] == 'planted' ? 'seedling' : 
                            ($crop['status'] == 'growing' ? 'leaf' : 
                            ($crop['status'] == 'harvested' ? 'tractor' : 'exclamation-triangle')); 
                    ?>"></i>
                </div>
                <div class="status-info">
                    <h3>Crop Status: <?php echo ucfirst($crop['status']); ?></h3>
                    <p>Planted on <?php echo formatDate($crop['planting_date']); ?></p>
                </div>
                <?php if ($crop['status'] != 'harvested' && $crop['status'] != 'failed'): ?>
                <div class="status-action">
                    <a href="harvest.php?id=<?php echo $crop_id; ?>" class="btn btn-success">
                        <i class="fas fa-tractor"></i> Record Harvest
                    </a>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Quick Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $crop['field_size'] . ' ' . $crop['field_unit']; ?></h3>
                        <p>Field Size</p>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-ruler-combined"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatNumber($crop['expected_yield'] ?? 0); ?> kg</h3>
                        <p>Expected Yield</p>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $crop['actual_yield'] ? formatNumber($crop['actual_yield']) . ' kg' : 'Pending'; ?></h3>
                        <p>Actual Yield</p>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-weight"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $crop['completed_tasks']; ?>/<?php echo $crop['total_tasks']; ?></h3>
                        <p>Tasks Completed</p>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
            </div>
            
            <!-- AI Insights -->
            <div class="ai-insights-card">
                <h3><i class="fas fa-robot"></i> AI Insights</h3>
                <div class="insights-grid">
                    <div class="insight-item">
                        <span class="insight-label">Predicted Yield</span>
                        <span class="insight-value"><?php echo formatNumber($aiPrediction['yield_estimate']); ?> kg</span>
                        <div class="progress-bar">
                            <div class="progress" style="width: <?php echo ($aiPrediction['yield_estimate'] / $crop['expected_yield']) * 100; ?>%"></div>
                        </div>
                    </div>
                    
                    <div class="insight-item">
                        <span class="insight-label">Harvest Readiness</span>
                        <span class="insight-value"><?php echo $aiPrediction['harvest_readiness']; ?>%</span>
                        <div class="progress-bar">
                            <div class="progress" style="width: <?php echo $aiPrediction['harvest_readiness']; ?>%"></div>
                        </div>
                    </div>
                    
                    <div class="insight-item">
                        <span class="insight-label">Disease Risk</span>
                        <span class="insight-value"><?php echo $aiPrediction['disease_risk']; ?>%</span>
                        <div class="progress-bar">
                            <div class="progress <?php echo $aiPrediction['disease_risk'] > 50 ? 'danger' : 'warning'; ?>" 
                                 style="width: <?php echo $aiPrediction['disease_risk']; ?>%"></div>
                        </div>
                    </div>
                </div>
                
                <div class="recommendations">
                    <h4>Recommendations</h4>
                    <ul>
                        <?php foreach ($aiPrediction['recommendations'] as $rec): ?>
                            <li><i class="fas fa-check-circle"></i> <?php echo $rec; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            
            <!-- Two Column Layout -->
            <div class="details-grid">
                <!-- Left Column - Crop Details -->
                <div class="details-card">
                    <h3>Crop Details</h3>
                    <table class="details-table">
                        <tr>
                            <th>Planting Date:</th>
                            <td><?php echo formatDate($crop['planting_date']); ?></td>
                        </tr>
                        <?php if ($crop['harvest_date']): ?>
                        <tr>
                            <th>Harvest Date:</th>
                            <td><?php echo formatDate($crop['harvest_date']); ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <th>Field Size:</th>
                            <td><?php echo $crop['field_size'] . ' ' . $crop['field_unit']; ?></td>
                        </tr>
                        <tr>
                            <th>Expected Yield:</th>
                            <td><?php echo formatNumber($crop['expected_yield'] ?? 0); ?> kg</td>
                        </tr>
                        <?php if ($crop['actual_yield']): ?>
                        <tr>
                            <th>Actual Yield:</th>
                            <td><?php echo formatNumber($crop['actual_yield']); ?> kg</td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <th>Growing Days:</th>
                            <td>
                                <?php 
                                $start = new DateTime($crop['planting_date']);
                                $end = $crop['harvest_date'] ? new DateTime($crop['harvest_date']) : new DateTime();
                                $days = $start->diff($end)->days;
                                echo $days . ' days';
                                ?>
                            </td>
                        </tr>
                    </table>
                    
                    <?php if (!empty($crop['notes'])): ?>
                    <div class="notes-section">
                        <h4>Notes</h4>
                        <p><?php echo nl2br(htmlspecialchars($crop['notes'])); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Right Column - Tasks -->
                <div class="details-card">
                    <div class="card-header">
                        <h3>Related Tasks</h3>
                        <a href="../tasks/add.php?crop=<?php echo $crop_id; ?>" class="btn btn-sm btn-primary">
                            <i class="fas fa-plus"></i> Add Task
                        </a>
                    </div>
                    
                    <?php if (empty($tasks)): ?>
                        <p class="text-muted">No tasks associated with this crop.</p>
                    <?php else: ?>
                        <ul class="task-list">
                            <?php foreach ($tasks as $task): ?>
                            <li class="task-item <?php echo $task['status'] == 'completed' ? 'completed' : ''; ?>">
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
            
            <!-- Growth Timeline -->
            <div class="timeline-card">
                <h3>Growth Timeline</h3>
                <div class="timeline">
                    <?php 
                    $planting = new DateTime($crop['planting_date']);
                    $today = new DateTime();
                    $totalDays = $crop['harvest_date'] ? (new DateTime($crop['harvest_date']))->diff($planting)->days : $today->diff($planting)->days;
                    
                    // Create milestones
                    $milestones = [
                        ['day' => 0, 'title' => 'Planted', 'icon' => 'seedling', 'completed' => true],
                        ['day' => 7, 'title' => 'Germination', 'icon' => 'leaf', 'completed' => $totalDays >= 7],
                        ['day' => 30, 'title' => 'Vegetative Growth', 'icon' => 'tree', 'completed' => $totalDays >= 30],
                        ['day' => 60, 'title' => 'Flowering', 'icon' => 'flower', 'completed' => $totalDays >= 60],
                        ['day' => 90, 'title' => 'Fruit Formation', 'icon' => 'apple-alt', 'completed' => $totalDays >= 90],
                        ['day' => 120, 'title' => 'Harvest Ready', 'icon' => 'tractor', 'completed' => $totalDays >= 120 || $crop['status'] == 'harvested']
                    ];
                    
                    if ($crop['harvest_date']) {
                        $milestones[] = ['day' => $totalDays, 'title' => 'Harvested', 'icon' => 'check-circle', 'completed' => true];
                    }
                    ?>
                    
                    <?php foreach ($milestones as $milestone): ?>
                        <?php if ($milestone['day'] <= $totalDays || $milestone['completed']): ?>
                        <div class="timeline-item <?php echo $milestone['completed'] ? 'completed' : 'pending'; ?>">
                            <div class="timeline-icon">
                                <i class="fas fa-<?php echo $milestone['icon']; ?>"></i>
                            </div>
                            <div class="timeline-content">
                                <h4><?php echo $milestone['title']; ?></h4>
                                <p>Day <?php echo $milestone['day']; ?></p>
                            </div>
                        </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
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
.status-banner {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 25px;
    box-shadow: var(--card-shadow);
    display: flex;
    align-items: center;
    gap: 20px;
}

.status-banner.status-planted {
    border-left: 5px solid #1976d2;
}

.status-banner.status-growing {
    border-left: 5px solid #2e7d32;
}

.status-banner.status-harvested {
    border-left: 5px solid #f57c00;
}

.status-banner.status-failed {
    border-left: 5px solid #c62828;
}

.status-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: #f0f0f0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.8rem;
    color: var(--primary);
}

.status-info {
    flex: 1;
}

.status-info h3 {
    margin-bottom: 5px;
}

.status-info p {
    margin: 0;
    color: #666;
}

.ai-insights-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 25px;
    color: #fff;
}

.ai-insights-card h3 {
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.insights-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.insight-item {
    background: rgba(255,255,255,0.1);
    border-radius: 8px;
    padding: 15px;
}

.insight-label {
    display: block;
    font-size: 0.9rem;
    opacity: 0.9;
    margin-bottom: 5px;
}

.insight-value {
    display: block;
    font-size: 1.5rem;
    font-weight: 700;
    margin-bottom: 10px;
}

.progress-bar {
    height: 6px;
    background: rgba(255,255,255,0.2);
    border-radius: 3px;
    overflow: hidden;
}

.progress {
    height: 100%;
    background: #4CAF50;
    border-radius: 3px;
}

.progress.danger {
    background: #f44336;
}

.progress.warning {
    background: #ff9800;
}

.recommendations {
    background: rgba(255,255,255,0.1);
    border-radius: 8px;
    padding: 20px;
}

.recommendations h4 {
    margin-bottom: 15px;
    font-size: 1rem;
}

.recommendations ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.recommendations li {
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.recommendations li i {
    color: #4CAF50;
}

.details-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 25px;
    margin-bottom: 25px;
}

.details-card {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    box-shadow: var(--card-shadow);
}

.details-card h3 {
    margin-bottom: 20px;
}

.details-table {
    width: 100%;
}

.details-table th {
    text-align: left;
    padding: 10px 0;
    color: #666;
    font-weight: 500;
    width: 40%;
}

.details-table td {
    padding: 10px 0;
}

.notes-section {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #f0f0f0;
}

.notes-section h4 {
    margin-bottom: 10px;
    font-size: 1rem;
    color: #666;
}

.notes-section p {
    margin: 0;
    line-height: 1.6;
}

.timeline-card {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    box-shadow: var(--card-shadow);
}

.timeline {
    position: relative;
    padding: 20px 0;
}

.timeline::before {
    content: '';
    position: absolute;
    left: 29px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #f0f0f0;
}

.timeline-item {
    position: relative;
    padding-left: 70px;
    margin-bottom: 30px;
}

.timeline-item:last-child {
    margin-bottom: 0;
}

.timeline-icon {
    position: absolute;
    left: 0;
    top: 0;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: #f0f0f0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: #999;
}

.timeline-item.completed .timeline-icon {
    background: #e8f5e9;
    color: #2e7d32;
}

.timeline-content {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 15px;
}

.timeline-content h4 {
    margin-bottom: 5px;
}

.timeline-content p {
    margin: 0;
    color: #666;
    font-size: 0.9rem;
}

@media (max-width: 768px) {
    .details-grid {
        grid-template-columns: 1fr;
    }
    
    .status-banner {
        flex-direction: column;
        text-align: center;
    }
    
    .insights-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
