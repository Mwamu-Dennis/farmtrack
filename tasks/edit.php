 <?php
/**
 * Edit Task Page
 * FarmTrack - Edit existing task
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Edit Task";

require_once '../config/config.php';

$task_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$task_id) {
    $_SESSION['error'] = "Invalid task ID";
    header("Location: index.php");
    exit();
}

// Get task details
$stmt = $db->prepare("SELECT * FROM tasks WHERE task_id = ? AND user_id = ?");
$stmt->execute([$task_id, $_SESSION['user_id']]);
$task = $stmt->fetch();

if (!$task) {
    $_SESSION['error'] = "Task not found";
    header("Location: index.php");
    exit();
}

// Get workers for assignment dropdown
$stmt = $db->prepare("
    SELECT user_id, full_name FROM users 
    WHERE user_id = ? OR role IN ('worker', 'farmer') 
    ORDER BY full_name
");
$stmt->execute([$_SESSION['user_id']]);
$workers = $stmt->fetchAll();

// Get crops for linking
$stmt = $db->prepare("SELECT crop_id, crop_name FROM crops WHERE user_id = ? ORDER BY crop_name");
$stmt->execute([$_SESSION['user_id']]);
$crops = $stmt->fetchAll();

// Get livestock for linking
$stmt = $db->prepare("
    SELECT animal_id, CONCAT(animal_type, ' - ', tag_number) as animal_name 
    FROM livestock WHERE user_id = ? ORDER BY animal_type
");
$stmt->execute([$_SESSION['user_id']]);
$livestock = $stmt->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid request token";
    } else {
        $task_title = sanitize($_POST['task_title'] ?? '');
        $task_description = sanitize($_POST['task_description'] ?? '');
        $category = $_POST['category'] ?? 'other';
        $priority = $_POST['priority'] ?? 'medium';
        $status = $_POST['status'] ?? 'pending';
        $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
        $assigned_to = !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : $_SESSION['user_id'];
        $reference_type = $_POST['reference_type'] ?? '';
        $reference_id = null;
        
        // Set reference ID based on type
        if ($reference_type == 'crop' && !empty($_POST['crop_id'])) {
            $reference_id = (int)$_POST['crop_id'];
        } elseif ($reference_type == 'livestock' && !empty($_POST['livestock_id'])) {
            $reference_id = (int)$_POST['livestock_id'];
        }
        
        // Set completed date if status changed to completed
        $completed_date = null;
        if ($status == 'completed' && $task['status'] != 'completed') {
            $completed_date = date('Y-m-d H:i:s');
        } elseif ($status != 'completed') {
            $completed_date = null;
        }
        
        if (empty($task_title)) {
            $error = "Task title is required";
        } else {
            $stmt = $db->prepare("
                UPDATE tasks SET
                    task_title = ?,
                    task_description = ?,
                    category = ?,
                    priority = ?,
                    status = ?,
                    due_date = ?,
                    assigned_to = ?,
                    reference_id = ?,
                    completed_date = ?
                WHERE task_id = ? AND user_id = ?
            ");
            
            if ($stmt->execute([
                $task_title,
                $task_description,
                $category,
                $priority,
                $status,
                $due_date,
                $assigned_to,
                $reference_id,
                $completed_date,
                $task_id,
                $_SESSION['user_id']
            ])) {
                logActivity($db, $_SESSION['user_id'], 'update', "Updated task: $task_title");
                
                $_SESSION['success'] = "Task updated successfully!";
                header("Location: index.php");
                exit();
            } else {
                $error = "Failed to update task. Please try again.";
            }
        }
    }
}

$csrf_token = generateCSRFToken();

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-edit"></i> Edit Task</h1>
                    <p><?php echo htmlspecialchars($task['task_title']); ?></p>
                </div>
                <div class="header-right">
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Tasks
                    </a>
                </div>
            </div>
            
            <div class="form-container">
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="task-form">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="form-section">
                        <h3>Task Details</h3>
                        
                        <div class="form-group">
                            <label for="task_title">Task Title *</label>
                            <input type="text" 
                                   id="task_title" 
                                   name="task_title" 
                                   value="<?php echo htmlspecialchars($task['task_title']); ?>" 
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label for="task_description">Description</label>
                            <textarea id="task_description" 
                                      name="task_description" 
                                      rows="4"><?php echo htmlspecialchars($task['task_description']); ?></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="category">Category</label>
                                <select id="category" name="category">
                                    <option value="crop" <?php echo $task['category'] == 'crop' ? 'selected' : ''; ?>>🌱 Crop</option>
                                    <option value="livestock" <?php echo $task['category'] == 'livestock' ? 'selected' : ''; ?>>🐄 Livestock</option>
                                    <option value="maintenance" <?php echo $task['category'] == 'maintenance' ? 'selected' : ''; ?>>🔧 Maintenance</option>
                                    <option value="financial" <?php echo $task['category'] == 'financial' ? 'selected' : ''; ?>>💰 Financial</option>
                                    <option value="other" <?php echo $task['category'] == 'other' ? 'selected' : ''; ?>>📌 Other</option>
                                </select>
                            </div>
                            
                            <div class="form-group half">
                                <label for="priority">Priority</label>
                                <select id="priority" name="priority">
                                    <option value="low" <?php echo $task['priority'] == 'low' ? 'selected' : ''; ?>>🟢 Low</option>
                                    <option value="medium" <?php echo $task['priority'] == 'medium' ? 'selected' : ''; ?>>🟡 Medium</option>
                                    <option value="high" <?php echo $task['priority'] == 'high' ? 'selected' : ''; ?>>🟠 High</option>
                                    <option value="urgent" <?php echo $task['priority'] == 'urgent' ? 'selected' : ''; ?>>🔴 Urgent</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="status">Status</label>
                                <select id="status" name="status">
                                    <option value="pending" <?php echo $task['status'] == 'pending' ? 'selected' : ''; ?>>⏳ Pending</option>
                                    <option value="in_progress" <?php echo $task['status'] == 'in_progress' ? 'selected' : ''; ?>>🔄 In Progress</option>
                                    <option value="completed" <?php echo $task['status'] == 'completed' ? 'selected' : ''; ?>>✅ Completed</option>
                                    <option value="cancelled" <?php echo $task['status'] == 'cancelled' ? 'selected' : ''; ?>>❌ Cancelled</option>
                                </select>
                            </div>
                            
                            <div class="form-group half">
                                <label for="due_date">Due Date</label>
                                <input type="date" 
                                       id="due_date" 
                                       name="due_date" 
                                       value="<?php echo $task['due_date']; ?>"
                                       min="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="assigned_to">Assign To</label>
                            <select id="assigned_to" name="assigned_to">
                                <option value="<?php echo $_SESSION['user_id']; ?>" <?php echo $task['assigned_to'] == $_SESSION['user_id'] ? 'selected' : ''; ?>>Myself</option>
                                <?php foreach ($workers as $worker): ?>
                                    <?php if ($worker['user_id'] != $_SESSION['user_id']): ?>
                                        <option value="<?php echo $worker['user_id']; ?>" <?php echo $task['assigned_to'] == $worker['user_id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($worker['full_name']); ?>
                                        </option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>Link to Farm Item</h3>
                        
                        <div class="form-group">
                            <label for="reference_type">Link to:</label>
                            <select id="reference_type" name="reference_type" onchange="toggleReferenceFields()">
                                <option value="">None</option>
                                <option value="crop" <?php echo $task['reference_id'] && in_array($task['reference_id'], array_column($crops, 'crop_id')) ? 'selected' : ''; ?>>🌱 Crop</option>
                                <option value="livestock" <?php echo $task['reference_id'] && in_array($task['reference_id'], array_column($livestock, 'animal_id')) ? 'selected' : ''; ?>>🐄 Livestock</option>
                            </select>
                        </div>
                        
                        <div id="crop_field" class="form-group" style="display: none;">
                            <label for="crop_id">Select Crop</label>
                            <select id="crop_id" name="crop_id">
                                <option value="">Choose a crop</option>
                                <?php foreach ($crops as $crop): ?>
                                    <option value="<?php echo $crop['crop_id']; ?>" <?php echo $task['reference_id'] == $crop['crop_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($crop['crop_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div id="livestock_field" class="form-group" style="display: none;">
                            <label for="livestock_id">Select Animal</label>
                            <select id="livestock_id" name="livestock_id">
                                <option value="">Choose an animal</option>
                                <?php foreach ($livestock as $animal): ?>
                                    <option value="<?php echo $animal['animal_id']; ?>" <?php echo $task['reference_id'] == $animal['animal_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($animal['animal_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Task
                        </button>
                        <a href="index.php" class="btn btn-outline">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function toggleReferenceFields() {
    const type = document.getElementById('reference_type').value;
    
    document.getElementById('crop_field').style.display = 'none';
    document.getElementById('livestock_field').style.display = 'none';
    
    if (type === 'crop') {
        document.getElementById('crop_field').style.display = 'block';
    } else if (type === 'livestock') {
        document.getElementById('livestock_field').style.display = 'block';
    }
}

// Initialize on page load
toggleReferenceFields();

// Form submission
document.querySelector('form').addEventListener('submit', function(e) {
    const submitBtn = this.querySelector('button[type="submit"]');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
    submitBtn.disabled = true;
});
</script>

<?php include '../includes/footer.php'; ?>
