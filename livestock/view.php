 <?php
/**
 * View Animal Details
 * FarmTrack - Detailed animal information
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Animal Details";

require_once '../config/config.php';

$animal_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$animal_id) {
    $_SESSION['error'] = "Invalid animal ID";
    header("Location: index.php");
    exit();
}

// Get animal details
$stmt = $db->prepare("
    SELECT l.*, 
           (SELECT COUNT(*) FROM health_records WHERE animal_id = l.animal_id) as total_health_records,
           (SELECT MAX(record_date) FROM health_records WHERE animal_id = l.animal_id) as last_checkup,
           (SELECT COUNT(*) FROM tasks WHERE reference_id = l.animal_id AND category = 'livestock' AND status != 'completed') as pending_tasks
    FROM livestock l 
    WHERE l.animal_id = ? AND l.user_id = ?
");
$stmt->execute([$animal_id, $_SESSION['user_id']]);
$animal = $stmt->fetch();

if (!$animal) {
    $_SESSION['error'] = "Animal not found";
    header("Location: index.php");
    exit();
}

// Get health records
$stmt = $db->prepare("
    SELECT * FROM health_records 
    WHERE animal_id = ? 
    ORDER BY record_date DESC 
    LIMIT 10
");
$stmt->execute([$animal_id]);
$healthRecords = $stmt->fetchAll();

// Get weight history (if you add weight tracking table)
$weightHistory = [];

// Get upcoming vaccinations
$stmt = $db->prepare("
    SELECT * FROM tasks 
    WHERE reference_id = ? AND category = 'livestock' 
    AND status != 'completed' 
    ORDER BY due_date ASC 
    LIMIT 5
");
$stmt->execute([$animal_id]);
$upcomingTasks = $stmt->fetchAll();

// Calculate age
$age = '';
if ($animal['birth_date']) {
    $birth = new DateTime($animal['birth_date']);
    $now = new DateTime();
    $diff = $birth->diff($now);
    $age = $diff->y . ' years, ' . $diff->m . ' months, ' . $diff->d . ' days';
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
                    <h1><i class="fas fa-paw"></i> <?php echo ucfirst($animal['animal_type']); ?> - <?php echo htmlspecialchars($animal['tag_number']); ?></h1>
                    <p><?php echo htmlspecialchars($animal['breed'] ?? 'No breed specified'); ?></p>
                </div>
                <div class="header-right">
                    <a href="edit.php?id=<?php echo $animal_id; ?>" class="btn btn-primary">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    <a href="health-records.php?animal=<?php echo $animal_id; ?>" class="btn btn-info">
                        <i class="fas fa-notes-medical"></i> Health Records
                    </a>
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>
            
            <!-- Status Banner -->
            <div class="status-banner health-<?php echo $animal['health_status']; ?>">
                <div class="status-icon">
                    <i class="fas fa-<?php 
                        echo $animal['health_status'] == 'healthy' ? 'heart' : 
                            ($animal['health_status'] == 'sick' ? 'exclamation-triangle' : 
                            ($animal['health_status'] == 'treatment' ? 'notes-medical' : 'skull')); 
                    ?>"></i>
                </div>
                <div class="status-info">
                    <h3>Health Status: <?php echo ucfirst($animal['health_status']); ?></h3>
                    <p>Last checkup: <?php echo $animal['last_checkup'] ? formatDate($animal['last_checkup']) : 'Never'; ?></p>
                </div>
                <div class="status-action">
                    <a href="add-health-record.php?animal=<?php echo $animal_id; ?>" class="btn btn-success">
                        <i class="fas fa-plus-circle"></i> Add Health Record
                    </a>
                </div>
            </div>
            
            <!-- Quick Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $age ?: 'N/A'; ?></h3>
                        <p>Age</p>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $animal['total_health_records']; ?></h3>
                        <p>Health Records</p>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-notes-medical"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $animal['pending_tasks']; ?></h3>
                        <p>Pending Tasks</p>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-tasks"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatCurrency($animal['purchase_price'] ?? 0); ?></h3>
                        <p>Purchase Price</p>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-coins"></i>
                    </div>
                </div>
            </div>
            
            <!-- Two Column Layout -->
            <div class="details-grid">
                <!-- Left Column - Animal Details -->
                <div class="details-card">
                    <h3>Animal Details</h3>
                    
                    <?php if ($animal['image']): ?>
                    <div class="animal-photo">
                        <img src="../assets/uploads/livestock/<?php echo $animal['image']; ?>" alt="Animal Photo">
                    </div>
                    <?php endif; ?>
                    
                    <table class="details-table">
                        <tr>
                            <th>Tag Number:</th>
                            <td><span class="tag-badge"><?php echo htmlspecialchars($animal['tag_number']); ?></span></td>
                        </tr>
                        <tr>
                            <th>Animal Type:</th>
                            <td><?php echo ucfirst($animal['animal_type']); ?></td>
                        </tr>
                        <tr>
                            <th>Breed:</th>
                            <td><?php echo htmlspecialchars($animal['breed'] ?? 'Unknown'); ?></td>
                        </tr>
                        <tr>
                            <th>Gender:</th>
                            <td><?php echo ucfirst($animal['gender']); ?></td>
                        </tr>
                        <tr>
                            <th>Birth Date:</th>
                            <td><?php echo $animal['birth_date'] ? formatDate($animal['birth_date']) : 'Not recorded'; ?></td>
                        </tr>
                        <tr>
                            <th>Purchase Date:</th>
                            <td><?php echo $animal['purchase_date'] ? formatDate($animal['purchase_date']) : 'Not recorded'; ?></td>
                        </tr>
                        <tr>
                            <th>Location:</th>
                            <td><?php echo htmlspecialchars($animal['location'] ?? 'Not assigned'); ?></td>
                        </tr>
                        <tr>
                            <th>Added on:</th>
                            <td><?php echo formatDate($animal['created_at']); ?></td>
                        </tr>
                    </table>
                    
                    <?php if (!empty($animal['notes'])): ?>
                    <div class="notes-section">
                        <h4>Notes</h4>
                        <p><?php echo nl2br(htmlspecialchars($animal['notes'])); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Right Column - Health Records -->
                <div class="details-card">
                    <div class="card-header">
                        <h3>Recent Health Records</h3>
                        <a href="health-records.php?animal=<?php echo $animal_id; ?>" class="view-all">View All</a>
                    </div>
                    
                    <?php if (empty($healthRecords)): ?>
                        <p class="text-muted">No health records found.</p>
                    <?php else: ?>
                        <ul class="health-list">
                            <?php foreach ($healthRecords as $record): ?>
                            <li class="health-item">
                                <div class="health-icon">
                                    <i class="fas fa-<?php 
                                        echo $record['record_type'] == 'vaccination' ? 'syringe' : 
                                            ($record['record_type'] == 'treatment' ? 'pills' : 'stethoscope'); 
                                    ?>"></i>
                                </div>
                                <div class="health-details">
                                    <h6><?php echo ucfirst($record['record_type']); ?></h6>
                                    <p><?php echo htmlspecialchars($record['diagnosis'] ?? 'No diagnosis'); ?></p>
                                    <small><?php echo formatDate($record['record_date']); ?></small>
                                </div>
                                <?php if ($record['cost']): ?>
                                <span class="health-cost"><?php echo formatCurrency($record['cost']); ?></span>
                                <?php endif; ?>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Upcoming Tasks -->
            <div class="tasks-card">
                <div class="card-header">
                    <h3>Upcoming Tasks & Vaccinations</h3>
                    <a href="../tasks/add.php?animal=<?php echo $animal_id; ?>" class="btn btn-sm btn-primary">
                        <i class="fas fa-plus"></i> Add Task
                    </a>
                </div>
                
                <?php if (empty($upcomingTasks)): ?>
                    <p class="text-muted">No upcoming tasks for this animal.</p>
                <?php else: ?>
                    <div class="tasks-grid">
                        <?php foreach ($upcomingTasks as $task): ?>
                        <div class="task-card">
                            <div class="task-header">
                                <h6><?php echo htmlspecialchars($task['task_title']); ?></h6>
                                <span class="priority-badge priority-<?php echo $task['priority']; ?>">
                                    <?php echo ucfirst($task['priority']); ?>
                                </span>
                            </div>
                            <p><?php echo htmlspecialchars($task['task_description']); ?></p>
                            <div class="task-footer">
                                <span class="due-date">
                                    <i class="fas fa-calendar"></i> Due: <?php echo formatDate($task['due_date']); ?>
                                </span>
                                <div class="task-check <?php echo $task['status'] == 'completed' ? 'checked' : ''; ?>"
                                     onclick="toggleTask(<?php echo $task['task_id']; ?>)"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Weight Chart (if you add weight tracking) -->
            <?php if (!empty($weightHistory)): ?>
            <div class="chart-card">
                <h3>Weight History</h3>
                <div class="chart-container">
                    <canvas id="weightChart"></canvas>
                </div>
            </div>
            <?php endif; ?>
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

.status-banner.health-healthy {
    border-left: 5px solid #2e7d32;
}

.status-banner.health-sick {
    border-left: 5px solid #c62828;
}

.status-banner.health-treatment {
    border-left: 5px solid #f57c00;
}

.animal-photo {
    text-align: center;
    margin-bottom: 20px;
}

.animal-photo img {
    max-width: 100%;
    max-height: 200px;
    border-radius: 12px;
    box-shadow: var(--card-shadow);
}

.health-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.health-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px 0;
    border-bottom: 1px solid #f0f0f0;
}

.health-item:last-child {
    border-bottom: none;
}

.health-icon {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    background: #f0f0f0;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary);
}

.health-details {
    flex: 1;
}

.health-details h6 {
    margin-bottom: 3px;
    font-size: 0.95rem;
}

.health-details p {
    margin-bottom: 3px;
    font-size: 0.85rem;
    color: #666;
}

.health-details small {
    font-size: 0.75rem;
    color: #999;
}

.health-cost {
    font-weight: 600;
    color: var(--success);
}

.tasks-card {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    margin-top: 25px;
    box-shadow: var(--card-shadow);
}

.tasks-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.task-card {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 15px;
    border: 1px solid #e0e0e0;
}

.task-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.task-header h6 {
    margin: 0;
}

.priority-badge {
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 0.7rem;
    font-weight: 600;
}

.priority-high {
    background: #ffebee;
    color: #c62828;
}

.priority-medium {
    background: #fff3e0;
    color: #f57c00;
}

.priority-low {
    background: #e8f5e9;
    color: #2e7d32;
}

.task-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 10px;
    font-size: 0.85rem;
}

.due-date {
    color: #666;
}

.task-check {
    width: 20px;
    height: 20px;
    border: 2px solid #ddd;
    border-radius: 4px;
    cursor: pointer;
}

.task-check.checked {
    background: var(--success);
    border-color: var(--success);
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
</style>

<?php include '../includes/footer.php'; ?>
