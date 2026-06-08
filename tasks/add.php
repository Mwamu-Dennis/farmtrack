 <?php
/**
 * Add Task Page
 * FarmTrack - Create new task
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Add New Task";

require_once '../config/config.php';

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
        
        if (empty($task_title)) {
            $error = "Task title is required";
        } else {
            $stmt = $db->prepare("
                INSERT INTO tasks (
                    user_id, assigned_to, task_title, task_description, 
                    category, priority, due_date, reference_id, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            if ($stmt->execute([
                $_SESSION['user_id'],
                $assigned_to,
                $task_title,
                $task_description,
                $category,
                $priority,
                $due_date,
                $reference_id
            ])) {
                $task_id = $db->lastInsertId();
                
                logActivity($db, $_SESSION['user_id'], 'add', "Added new task: $task_title");
                
                $_SESSION['success'] = "Task created successfully!";
                header("Location: index.php");
                exit();
            } else {
                $error = "Failed to create task. Please try again.";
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
                    <h1><i class="fas fa-plus-circle"></i> Create New Task</h1>
                    <p>Add a task to your farm schedule</p>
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
                                   value="<?php echo isset($_POST['task_title']) ? htmlspecialchars($_POST['task_title']) : ''; ?>" 
                                   required
                                   placeholder="e.g., Water crops, Check livestock">
                        </div>
                        
                        <div class="form-group">
                            <label for="task_description">Description</label>
                            <textarea id="task_description" 
                                      name="task_description" 
                                      rows="4" 
                                      placeholder="Detailed description of the task..."><?php echo isset($_POST['task_description']) ? htmlspecialchars($_POST['task_description']) : ''; ?></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="category">Category</label>
                                <select id="category" name="category">
                                    <option value="crop">🌱 Crop</option>
                                    <option value="livestock">🐄 Livestock</option>
                                    <option value="maintenance">🔧 Maintenance</option>
                                    <option value="financial">💰 Financial</option>
                                    <option value="other">📌 Other</option>
                                </select>
                            </div>
                            
                            <div class="form-group half">
                                <label for="priority">Priority</label>
                                <select id="priority" name="priority">
                                    <option value="low">🟢 Low</option>
                                    <option value="medium" selected>🟡 Medium</option>
                                    <option value="high">🟠 High</option>
                                    <option value="urgent">🔴 Urgent</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="due_date">Due Date</label>
                                <input type="date" 
                                       id="due_date" 
                                       name="due_date" 
                                       value="<?php echo isset($_POST['due_date']) ? $_POST['due_date'] : ''; ?>"
                                       min="<?php echo date('Y-m-d'); ?>">
                            </div>
                            
                            <div class="form-group half">
                                <label for="assigned_to">Assign To</label>
                                <select id="assigned_to" name="assigned_to">
                                    <option value="<?php echo $_SESSION['user_id']; ?>">Myself</option>
                                    <?php foreach ($workers as $worker): ?>
                                        <?php if ($worker['user_id'] != $_SESSION['user_id']): ?>
                                            <option value="<?php echo $worker['user_id']; ?>">
                                                <?php echo htmlspecialchars($worker['full_name']); ?>
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>Link to Farm Item (Optional)</h3>
                        
                        <div class="form-group">
                            <label for="reference_type">Link to:</label>
                            <select id="reference_type" name="reference_type" onchange="toggleReferenceFields()">
                                <option value="">None</option>
                                <option value="crop">🌱 Crop</option>
                                <option value="livestock">🐄 Livestock</option>
                            </select>
                        </div>
                        
                        <div id="crop_field" class="form-group" style="display: none;">
                            <label for="crop_id">Select Crop</label>
                            <select id="crop_id" name="crop_id">
                                <option value="">Choose a crop</option>
                                <?php foreach ($crops as $crop): ?>
                                    <option value="<?php echo $crop['crop_id']; ?>">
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
                                    <option value="<?php echo $animal['animal_id']; ?>">
                                        <?php echo htmlspecialchars($animal['animal_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Create Task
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

// Pre-fill if coming from crop or livestock page
<?php if (isset($_GET['crop'])): ?>
document.getElementById('reference_type').value = 'crop';
document.getElementById('crop_field').style.display = 'block';
document.getElementById('crop_id').value = <?php echo (int)$_GET['crop']; ?>;
<?php elseif (isset($_GET['animal'])): ?>
document.getElementById('reference_type').value = 'livestock';
document.getElementById('livestock_field').style.display = 'block';
document.getElementById('livestock_id').value = <?php echo (int)$_GET['animal']; ?>;
<?php endif; ?>

// Form submission
document.querySelector('form').addEventListener('submit', function(e) {
    const submitBtn = this.querySelector('button[type="submit"]');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating...';
    submitBtn.disabled = true;
});
</script>

<style>
.form-container {
    background: #fff;
    border-radius: 12px;
    padding: 30px;
    box-shadow: var(--card-shadow);
}

.form-section {
    margin-bottom: 30px;
    padding-bottom: 30px;
    border-bottom: 1px solid #f0f0f0;
}

.form-section:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.form-section h3 {
    margin-bottom: 20px;
    color: #333;
}

.form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 15px;
}

.form-group {
    flex: 1;
    margin-bottom: 20px;
}

.form-group.half {
    flex: 1;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #555;
    font-weight: 500;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
}

.form-actions {
    display: flex;
    gap: 15px;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #f0f0f0;
}

.alert {
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.alert-error {
    background: #ffebee;
    color: #c62828;
    border-left: 4px solid #c62828;
}

@media (max-width: 768px) {
    .form-row {
        flex-direction: column;
        gap: 0;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .form-actions .btn {
        width: 100%;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
