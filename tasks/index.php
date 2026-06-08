<?php
/**
 * Tasks Management Page
 * FarmTrack - View and manage all farm tasks
 */

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Task Management";
$pageDescription = "Manage your farm tasks and schedules";

// Include configuration
require_once '../config/config.php';

// Get current user
$currentUser = getCurrentUser($db);

// Get filter parameters
$status = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$category = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$priority = isset($_GET['priority']) ? sanitize($_GET['priority']) : '';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// Build query conditions - WITH TABLE ALIASES to avoid ambiguity
$conditions = ["t.user_id = :user_id"];
$params = [':user_id' => $_SESSION['user_id']];

if (!empty($status)) {
    $conditions[] = "t.status = :status";
    $params[':status'] = $status;
}

if (!empty($category)) {
    $conditions[] = "t.category = :category";
    $params[':category'] = $category;
}

if (!empty($priority)) {
    $conditions[] = "t.priority = :priority";
    $params[':priority'] = $priority;
}

if (!empty($search)) {
    $conditions[] = "(t.task_title LIKE :search OR t.task_description LIKE :search)";
    $params[':search'] = "%$search%";
}

$where_clause = implode(" AND ", $conditions);

// =====================================================
// TASK STATISTICS
// =====================================================

// Total tasks
$stmt = $db->prepare("SELECT COUNT(*) as total FROM tasks WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total_tasks = $stmt->fetch()['total'];

// Pending tasks
$stmt = $db->prepare("SELECT COUNT(*) as total FROM tasks WHERE user_id = ? AND status = 'pending'");
$stmt->execute([$_SESSION['user_id']]);
$pending_tasks = $stmt->fetch()['total'];

// In progress tasks
$stmt = $db->prepare("SELECT COUNT(*) as total FROM tasks WHERE user_id = ? AND status = 'in_progress'");
$stmt->execute([$_SESSION['user_id']]);
$in_progress_tasks = $stmt->fetch()['total'];

// Completed tasks
$stmt = $db->prepare("SELECT COUNT(*) as total FROM tasks WHERE user_id = ? AND status = 'completed'");
$stmt->execute([$_SESSION['user_id']]);
$completed_tasks = $stmt->fetch()['total'];

// Overdue tasks
$stmt = $db->prepare("
    SELECT COUNT(*) as total FROM tasks 
    WHERE user_id = ? AND status IN ('pending', 'in_progress') 
    AND due_date < CURDATE()
");
$stmt->execute([$_SESSION['user_id']]);
$overdue_tasks = $stmt->fetch()['total'];

// High priority tasks
$stmt = $db->prepare("
    SELECT COUNT(*) as total FROM tasks 
    WHERE user_id = ? AND priority IN ('high', 'urgent') 
    AND status != 'completed'
");
$stmt->execute([$_SESSION['user_id']]);
$high_priority_tasks = $stmt->fetch()['total'];

// =====================================================
// GET TASKS WITH PAGINATION
// =====================================================

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Get total count for pagination
$countQuery = "SELECT COUNT(*) as total FROM tasks t WHERE $where_clause";
$stmt = $db->prepare($countQuery);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$total_records = $stmt->fetch()['total'];
$total_pages = ceil($total_records / $perPage);

// Get tasks - FIXED QUERY with proper table aliases
$query = "
    SELECT t.*, 
           u.full_name as assigned_to_name
    FROM tasks t
    LEFT JOIN users u ON t.assigned_to = u.user_id
    WHERE $where_clause
    ORDER BY 
        CASE 
            WHEN t.status = 'pending' THEN 1
            WHEN t.status = 'in_progress' THEN 2
            WHEN t.status = 'completed' THEN 3
            ELSE 4
        END,
        t.due_date ASC,
        t.created_at DESC
    LIMIT :offset, :perPage
";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
$stmt->execute();
$tasks = $stmt->fetchAll();

// Get workers for assignment dropdown (for the filter or future use)
$stmt = $db->prepare("
    SELECT user_id, full_name FROM users 
    WHERE user_id = ? OR role IN ('worker', 'farmer') 
    ORDER BY full_name
");
$stmt->execute([$_SESSION['user_id']]);
$workers = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-tasks"></i> Task Management</h1>
                    <p>Organize and track your farm tasks</p>
                </div>
                <div class="header-right">
                    <a href="add.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Create New Task
                    </a>
                </div>
            </div>

            <!-- Alert Summary -->
            <?php if ($overdue_tasks > 0 || $high_priority_tasks > 0): ?>
            <div class="alert-summary">
                <?php if ($overdue_tasks > 0): ?>
                <div class="alert-item alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo $overdue_tasks; ?> overdue task<?php echo $overdue_tasks > 1 ? 's' : ''; ?></span>
                </div>
                <?php endif; ?>
                
                <?php if ($high_priority_tasks > 0): ?>
                <div class="alert-item alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span><?php echo $high_priority_tasks; ?> high priority task<?php echo $high_priority_tasks > 1 ? 's' : ''; ?> pending</span>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $total_tasks; ?></h3>
                        <p>Total Tasks</p>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $pending_tasks; ?></h3>
                        <p>Pending</p>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $in_progress_tasks; ?></h3>
                        <p>In Progress</p>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-spinner"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $completed_tasks; ?></h3>
                        <p>Completed</p>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filters-section">
                <form method="GET" action="" class="filters-form">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" placeholder="Search tasks..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <select name="status">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="in_progress" <?php echo $status == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                            <option value="completed" <?php echo $status == 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo $status == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <select name="priority">
                            <option value="">All Priority</option>
                            <option value="low" <?php echo $priority == 'low' ? 'selected' : ''; ?>>Low</option>
                            <option value="medium" <?php echo $priority == 'medium' ? 'selected' : ''; ?>>Medium</option>
                            <option value="high" <?php echo $priority == 'high' ? 'selected' : ''; ?>>High</option>
                            <option value="urgent" <?php echo $priority == 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <select name="category">
                            <option value="">All Categories</option>
                            <option value="crop" <?php echo $category == 'crop' ? 'selected' : ''; ?>>Crop</option>
                            <option value="livestock" <?php echo $category == 'livestock' ? 'selected' : ''; ?>>Livestock</option>
                            <option value="maintenance" <?php echo $category == 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                            <option value="financial" <?php echo $category == 'financial' ? 'selected' : ''; ?>>Financial</option>
                            <option value="other" <?php echo $category == 'other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="index.php" class="btn btn-outline">Clear</a>
                </form>
            </div>

            <!-- Tasks Board -->
            <?php if (empty($tasks)): ?>
                <div class="empty-state">
                    <i class="fas fa-clipboard-list"></i>
                    <h3>No Tasks Found</h3>
                    <p>Create your first task to start organizing your farm work.</p>
                    <a href="add.php" class="btn btn-primary">Create New Task</a>
                </div>
            <?php else: ?>
                <div class="tasks-board">
                    <?php foreach ($tasks as $task): 
                        $is_overdue = ($task['status'] != 'completed' && !empty($task['due_date']) && strtotime($task['due_date']) < time());
                        $due_class = $is_overdue ? 'overdue' : '';
                    ?>
                    <div class="task-card priority-<?php echo $task['priority']; ?>" data-task-id="<?php echo $task['task_id']; ?>">
                        <div class="task-header">
                            <div class="task-category">
                                <span class="category-badge category-<?php echo $task['category']; ?>">
                                    <i class="fas fa-<?php 
                                        echo $task['category'] == 'crop' ? 'seedling' : 
                                            ($task['category'] == 'livestock' ? 'paw' : 
                                            ($task['category'] == 'maintenance' ? 'wrench' : 
                                            ($task['category'] == 'financial' ? 'money-bill' : 'circle'))); 
                                    ?>"></i>
                                    <?php echo ucfirst($task['category']); ?>
                                </span>
                                <span class="priority-badge priority-<?php echo $task['priority']; ?>">
                                    <?php echo ucfirst($task['priority']); ?>
                                </span>
                            </div>
                            <div class="task-actions">
                                <button class="btn-icon" onclick="editTask(<?php echo $task['task_id']; ?>)" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-icon" onclick="deleteTask(<?php echo $task['task_id']; ?>)" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        
                        <h3 class="task-title"><?php echo htmlspecialchars($task['task_title']); ?></h3>
                        
                        <?php if (!empty($task['task_description'])): ?>
                            <p class="task-description"><?php echo htmlspecialchars(substr($task['task_description'], 0, 100)) . (strlen($task['task_description']) > 100 ? '...' : ''); ?></p>
                        <?php endif; ?>
                        
                        <div class="task-meta">
                            <div class="meta-item <?php echo $due_class; ?>">
                                <i class="fas fa-calendar"></i>
                                <span>
                                    Due: <?php echo !empty($task['due_date']) ? formatDate($task['due_date']) : 'No date'; ?>
                                    <?php if ($is_overdue): ?>
                                        <span class="overdue-label">(Overdue)</span>
                                    <?php endif; ?>
                                </span>
                            </div>
                            
                            <?php if (!empty($task['assigned_to_name'])): ?>
                            <div class="meta-item">
                                <i class="fas fa-user"></i>
                                <span>Assigned to: <?php echo htmlspecialchars($task['assigned_to_name']); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="task-footer">
                            <div class="task-status">
                                <select class="status-select" onchange="updateStatus(<?php echo $task['task_id']; ?>, this.value)">
                                    <option value="pending" <?php echo $task['status'] == 'pending' ? 'selected' : ''; ?>>⏳ Pending</option>
                                    <option value="in_progress" <?php echo $task['status'] == 'in_progress' ? 'selected' : ''; ?>>🔄 In Progress</option>
                                    <option value="completed" <?php echo $task['status'] == 'completed' ? 'selected' : ''; ?>>✅ Completed</option>
                                    <option value="cancelled" <?php echo $task['status'] == 'cancelled' ? 'selected' : ''; ?>>❌ Cancelled</option>
                                </select>
                            </div>
                            
                            <?php if ($task['status'] == 'completed' && !empty($task['completed_date'])): ?>
                                <span class="completed-date">
                                    Completed: <?php echo formatDate($task['completed_date']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page-1; ?>&status=<?php echo $status; ?>&category=<?php echo $category; ?>&priority=<?php echo $priority; ?>&search=<?php echo urlencode($search); ?>" class="page-link">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>&status=<?php echo $status; ?>&category=<?php echo $category; ?>&priority=<?php echo $priority; ?>&search=<?php echo urlencode($search); ?>" 
                           class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page+1; ?>&status=<?php echo $status; ?>&category=<?php echo $category; ?>&priority=<?php echo $priority; ?>&search=<?php echo urlencode($search); ?>" class="page-link">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal" id="deleteModal">
    <div class="modal-content" style="max-width: 400px;">
        <div class="modal-header">
            <h3>Confirm Delete</h3>
            <button class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to delete this task? This action cannot be undone.</p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeDeleteModal()">Cancel</button>
            <button class="btn btn-danger" id="confirmDelete">Delete</button>
        </div>
    </div>
</div>

<script>
let taskToDelete = null;

function editTask(taskId) {
    window.location.href = 'edit.php?id=' + taskId;
}

function deleteTask(taskId) {
    taskToDelete = taskId;
    document.getElementById('deleteModal').style.display = 'flex';
}

function closeDeleteModal() {
    document.getElementById('deleteModal').style.display = 'none';
    taskToDelete = null;
}

document.getElementById('confirmDelete').addEventListener('click', function() {
    if (taskToDelete) {
        window.location.href = 'delete.php?id=' + taskToDelete;
    }
});

function updateStatus(taskId, status) {
    fetch('../api/update-task-status.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ 
            task_id: taskId, 
            status: status 
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Task status updated', 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            showNotification('Failed to update status', 'error');
        }
    })
    .catch(error => {
        showNotification('Error updating status', 'error');
    });
}

function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
        <span>${message}</span>
    `;
    
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: white;
        padding: 1rem 1.5rem;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        display: flex;
        align-items: center;
        gap: 10px;
        z-index: 9999;
        animation: slideIn 0.3s ease;
        border-left: 4px solid ${type === 'success' ? '#28a745' : '#dc3545'};
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease forwards';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// Close modal when clicking outside
window.addEventListener('click', function(e) {
    const modal = document.getElementById('deleteModal');
    if (e.target === modal) {
        closeDeleteModal();
    }
});
</script>

<style>
.alert-summary {
    display: flex;
    gap: 15px;
    margin-bottom: 25px;
    flex-wrap: wrap;
}

.alert-item {
    padding: 12px 20px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    gap: 10px;
    flex: 1;
    min-width: 200px;
}

.alert-item.alert-danger {
    background: #ffebee;
    color: #c62828;
    border-left: 4px solid #c62828;
}

.alert-item.alert-warning {
    background: #fff3e0;
    color: #f57c00;
    border-left: 4px solid #f57c00;
}

.tasks-board {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 20px;
    margin-top: 25px;
}

.task-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: var(--card-shadow);
    border-left: 4px solid;
    transition: transform 0.3s, box-shadow 0.3s;
}

.task-card:hover {
    transform: translateY(-3px);
    box-shadow: var(--shadow-lg);
}

.task-card.priority-low {
    border-left-color: #28a745;
}

.task-card.priority-medium {
    border-left-color: #ffc107;
}

.task-card.priority-high {
    border-left-color: #fd7e14;
}

.task-card.priority-urgent {
    border-left-color: #dc3545;
}

.task-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.task-category {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.category-badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.category-crop {
    background: #e8f5e9;
    color: #2e7d32;
}

.category-livestock {
    background: #fff3e0;
    color: #f57c00;
}

.category-maintenance {
    background: #e3f2fd;
    color: #1565c0;
}

.category-financial {
    background: #e8eaf6;
    color: #283593;
}

.category-other {
    background: #f3e5f5;
    color: #7b1fa2;
}

.priority-badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.75rem;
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

.task-title {
    font-size: 1.1rem;
    margin-bottom: 10px;
    color: #333;
}

.task-description {
    color: #666;
    font-size: 0.9rem;
    margin-bottom: 15px;
    line-height: 1.5;
}

.task-meta {
    margin-bottom: 15px;
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.85rem;
    color: #666;
    margin-bottom: 5px;
}

.meta-item.overdue {
    color: #dc3545;
    font-weight: 500;
}

.meta-item i {
    width: 16px;
    color: #999;
}

.overdue-label {
    color: #dc3545;
    font-size: 0.75rem;
    font-weight: 600;
    margin-left: 5px;
}

.task-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 15px;
    border-top: 1px solid #f0f0f0;
}

.status-select {
    padding: 6px 10px;
    border: 1px solid #e0e0e0;
    border-radius: 6px;
    font-size: 0.85rem;
    cursor: pointer;
    background-color: white;
}

.status-select:focus {
    outline: none;
    border-color: var(--primary);
}

.completed-date {
    font-size: 0.75rem;
    color: #28a745;
}

.task-actions {
    display: flex;
    gap: 5px;
}

.btn-icon {
    width: 30px;
    height: 30px;
    border-radius: 6px;
    background: #f0f0f0;
    border: none;
    color: #666;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
}

.btn-icon:hover {
    background: var(--primary);
    color: #fff;
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    background: #fff;
    border-radius: 12px;
    box-shadow: var(--card-shadow);
}

.empty-state i {
    font-size: 4rem;
    color: #ddd;
    margin-bottom: 20px;
}

.empty-state h3 {
    margin-bottom: 10px;
    color: #333;
}

.empty-state p {
    color: #666;
    margin-bottom: 20px;
}

/* Modal styles */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    align-items: center;
    justify-content: center;
    z-index: 2000;
}

.modal-content {
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
    width: 90%;
    max-width: 400px;
}

.modal-header {
    padding: 20px;
    border-bottom: 1px solid #e0e0e0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h3 {
    margin: 0;
}

.close-modal {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: #999;
}

.modal-body {
    padding: 20px;
}

.modal-footer {
    padding: 20px;
    border-top: 1px solid #e0e0e0;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

.btn-danger {
    background: #dc3545;
    color: #fff;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    cursor: pointer;
}

.btn-danger:hover {
    background: #c82333;
}

.pagination {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin-top: 30px;
}

.page-link {
    padding: 8px 14px;
    border-radius: 6px;
    background: #f0f0f0;
    color: #666;
    text-decoration: none;
    transition: all 0.3s;
}

.page-link:hover,
.page-link.active {
    background: var(--primary);
    color: #fff;
}

@keyframes slideIn {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}

@keyframes slideOut {
    from { transform: translateX(0); opacity: 1; }
    to { transform: translateX(100%); opacity: 0; }
}

@media (max-width: 768px) {
    .tasks-board {
        grid-template-columns: 1fr;
    }
    
    .task-footer {
        flex-direction: column;
        gap: 10px;
        align-items: flex-start;
    }
    
    .status-select {
        width: 100%;
    }
    
    .filters-form {
        flex-direction: column;
    }
    
    .filter-group {
        width: 100%;
    }
}
</style>

<?php 