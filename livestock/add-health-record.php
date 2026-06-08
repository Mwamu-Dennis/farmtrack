 <?php
/**
 * Add Health Record
 * FarmTrack - Add new health record for animal
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Add Health Record";

require_once '../config/config.php';

$animal_id = isset($_GET['animal']) ? (int)$_GET['animal'] : 0;

if (!$animal_id) {
    $_SESSION['error'] = "Invalid animal ID";
    header("Location: index.php");
    exit();
}

// Get animal details
$stmt = $db->prepare("SELECT * FROM livestock WHERE animal_id = ? AND user_id = ?");
$stmt->execute([$animal_id, $_SESSION['user_id']]);
$animal = $stmt->fetch();

if (!$animal) {
    $_SESSION['error'] = "Animal not found";
    header("Location: index.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid request token";
    } else {
        $record_date = $_POST['record_date'] ?? date('Y-m-d');
        $record_type = $_POST['record_type'] ?? 'checkup';
        $diagnosis = sanitize($_POST['diagnosis'] ?? '');
        $treatment = sanitize($_POST['treatment'] ?? '');
        $veterinarian = sanitize($_POST['veterinarian'] ?? '');
        $cost = floatval($_POST['cost'] ?? 0);
        $next_visit = $_POST['next_visit'] ?? null;
        $notes = sanitize($_POST['notes'] ?? '');
        
        if (empty($diagnosis)) {
            $error = "Please enter a diagnosis";
        } else {
            $stmt = $db->prepare("
                INSERT INTO health_records (
                    animal_id, record_date, record_type, diagnosis, treatment, 
                    veterinarian, cost, next_visit, notes, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            if ($stmt->execute([
                $animal_id, $record_date, $record_type, $diagnosis, $treatment,
                $veterinarian, $cost ?: null, $next_visit, $notes
            ])) {
                // Update animal health status if needed
                if ($record_type == 'treatment' && $animal['health_status'] == 'healthy') {
                    $stmt = $db->prepare("UPDATE livestock SET health_status = 'treatment' WHERE animal_id = ?");
                    $stmt->execute([$animal_id]);
                }
                
                logActivity($db, $_SESSION['user_id'], 'add', "Added health record for animal: {$animal['tag_number']}");
                $_SESSION['success'] = "Health record added successfully";
                header("Location: health-records.php?animal=$animal_id");
                exit();
            } else {
                $error = "Failed to add health record";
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
                    <h1><i class="fas fa-plus-circle"></i> Add Health Record</h1>
                    <p><?php echo ucfirst($animal['animal_type']); ?> - <?php echo htmlspecialchars($animal['tag_number']); ?></p>
                </div>
                <div class="header-right">
                    <a href="health-records.php?animal=<?php echo $animal_id; ?>" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Records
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
                
                <form method="POST" action="" class="health-form">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="form-row">
                        <div class="form-group half">
                            <label for="record_date">Record Date *</label>
                            <input type="date" 
                                   id="record_date" 
                                   name="record_date" 
                                   value="<?php echo date('Y-m-d'); ?>" 
                                   required
                                   max="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="form-group half">
                            <label for="record_type">Record Type *</label>
                            <select id="record_type" name="record_type" required>
                                <option value="checkup">Checkup</option>
                                <option value="vaccination">Vaccination</option>
                                <option value="treatment">Treatment</option>
                                <option value="surgery">Surgery</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="diagnosis">Diagnosis *</label>
                        <input type="text" 
                               id="diagnosis" 
                               name="diagnosis" 
                               required
                               placeholder="e.g., Foot and mouth disease, Mastitis">
                    </div>
                    
                    <div class="form-group">
                        <label for="treatment">Treatment Given</label>
                        <textarea id="treatment" 
                                  name="treatment" 
                                  rows="3" 
                                  placeholder="Describe the treatment given..."></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group half">
                            <label for="veterinarian">Veterinarian</label>
                            <input type="text" 
                                   id="veterinarian" 
                                   name="veterinarian" 
                                   placeholder="Name of vet">
                        </div>
                        
                        <div class="form-group half">
                            <label for="cost">Cost (KSh)</label>
                            <input type="number" 
                                   id="cost" 
                                   name="cost" 
                                   step="0.01"
                                   min="0"
                                   placeholder="0.00">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="next_visit">Next Visit Date</label>
                        <input type="date" 
                               id="next_visit" 
                               name="next_visit"
                               min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Additional Notes</label>
                        <textarea id="notes" 
                                  name="notes" 
                                  rows="3" 
                                  placeholder="Any additional information..."></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Record
                        </button>
                        <a href="health-records.php?animal=<?php echo $animal_id; ?>" class="btn btn-outline">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
