 <?php
/**
 * Add Crop Page
 * FarmTrack - Add new crop to farm
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Add New Crop";

require_once '../config/config.php';

$error = '';
$success = '';

// Common crop types for suggestions
$commonCrops = [
    'Maize', 'Beans', 'Wheat', 'Rice', 'Potatoes', 'Tomatoes', 
    'Cabbage', 'Kale', 'Onions', 'Carrots', 'Coffee', 'Tea',
    'Bananas', 'Oranges', 'Mangoes', 'Avocados', 'Sugarcane'
];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid request token";
    } else {
        // Get and validate inputs
        $crop_name = sanitize($_POST['crop_name'] ?? '');
        $variety = sanitize($_POST['variety'] ?? '');
        $planting_date = $_POST['planting_date'] ?? '';
        $harvest_date = $_POST['harvest_date'] ?? null;
        $field_size = floatval($_POST['field_size'] ?? 0);
        $field_unit = $_POST['field_unit'] ?? 'acres';
        $expected_yield = floatval($_POST['expected_yield'] ?? 0);
        $notes = sanitize($_POST['notes'] ?? '');
        
        // Validate required fields
        if (empty($crop_name)) {
            $error = "Crop name is required";
        } elseif (empty($planting_date)) {
            $error = "Planting date is required";
        } elseif ($field_size <= 0) {
            $error = "Field size must be greater than 0";
        } else {
            // Insert into database
            $stmt = $db->prepare("
                INSERT INTO crops (user_id, crop_name, variety, planting_date, harvest_date, 
                                  field_size, field_unit, expected_yield, notes, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'planted', NOW())
            ");
            
            if ($stmt->execute([
                $_SESSION['user_id'],
                $crop_name,
                $variety,
                $planting_date,
                $harvest_date,
                $field_size,
                $field_unit,
                $expected_yield,
                $notes
            ])) {
                $crop_id = $db->lastInsertId();
                
                // Log activity
                logActivity($db, $_SESSION['user_id'], 'add', "Added new crop: $crop_name");
                
                // Create initial tasks based on crop type
                createDefaultTasks($db, $_SESSION['user_id'], $crop_id, $crop_name, $planting_date);
                
                $_SESSION['success'] = "Crop added successfully!";
                header("Location: index.php");
                exit();
            } else {
                $error = "Failed to add crop. Please try again.";
            }
        }
    }
}

// Generate CSRF token
$csrf_token = generateCSRFToken();

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-plus-circle"></i> Add New Crop</h1>
                    <p>Record a new crop planting</p>
                </div>
                <div class="header-right">
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Crops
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
                
                <form method="POST" action="" class="crop-form" id="cropForm">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="form-section">
                        <h3>Crop Information</h3>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="crop_name">Crop Name *</label>
                                <input type="text" 
                                       id="crop_name" 
                                       name="crop_name" 
                                       value="<?php echo isset($_POST['crop_name']) ? htmlspecialchars($_POST['crop_name']) : ''; ?>" 
                                       required
                                       list="cropSuggestions"
                                       placeholder="e.g., Maize">
                                <datalist id="cropSuggestions">
                                    <?php foreach ($commonCrops as $crop): ?>
                                        <option value="<?php echo $crop; ?>">
                                    <?php endforeach; ?>
                                </datalist>
                            </div>
                            
                            <div class="form-group half">
                                <label for="variety">Variety</label>
                                <input type="text" 
                                       id="variety" 
                                       name="variety" 
                                       value="<?php echo isset($_POST['variety']) ? htmlspecialchars($_POST['variety']) : ''; ?>" 
                                       placeholder="e.g., H614, KCB">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="planting_date">Planting Date *</label>
                                <input type="date" 
                                       id="planting_date" 
                                       name="planting_date" 
                                       value="<?php echo isset($_POST['planting_date']) ? $_POST['planting_date'] : date('Y-m-d'); ?>" 
                                       required
                                       max="<?php echo date('Y-m-d'); ?>">
                            </div>
                            
                            <div class="form-group half">
                                <label for="harvest_date">Expected Harvest Date</label>
                                <input type="date" 
                                       id="harvest_date" 
                                       name="harvest_date" 
                                       value="<?php echo isset($_POST['harvest_date']) ? $_POST['harvest_date'] : ''; ?>"
                                       min="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>Field Information</h3>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="field_size">Field Size *</label>
                                <input type="number" 
                                       id="field_size" 
                                       name="field_size" 
                                       value="<?php echo isset($_POST['field_size']) ? $_POST['field_size'] : ''; ?>" 
                                       required
                                       step="0.01"
                                       min="0.01"
                                       placeholder="0.00">
                            </div>
                            
                            <div class="form-group half">
                                <label for="field_unit">Unit</label>
                                <select id="field_unit" name="field_unit">
                                    <option value="acres" <?php echo (isset($_POST['field_unit']) && $_POST['field_unit'] == 'acres') ? 'selected' : ''; ?>>Acres</option>
                                    <option value="hectares" <?php echo (isset($_POST['field_unit']) && $_POST['field_unit'] == 'hectares') ? 'selected' : ''; ?>>Hectares</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="expected_yield">Expected Yield (kg)</label>
                            <input type="number" 
                                   id="expected_yield" 
                                   name="expected_yield" 
                                   value="<?php echo isset($_POST['expected_yield']) ? $_POST['expected_yield'] : ''; ?>" 
                                   step="0.01"
                                   min="0"
                                   placeholder="Estimated harvest in kilograms">
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>Additional Information</h3>
                        
                        <div class="form-group">
                            <label for="notes">Notes</label>
                            <textarea id="notes" 
                                      name="notes" 
                                      rows="4" 
                                      placeholder="Any additional notes about this crop..."><?php echo isset($_POST['notes']) ? htmlspecialchars($_POST['notes']) : ''; ?></textarea>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            <i class="fas fa-save"></i> Save Crop
                        </button>
                        <a href="index.php" class="btn btn-outline">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Form validation
document.getElementById('cropForm').addEventListener('submit', function(e) {
    const plantingDate = new Date(document.getElementById('planting_date').value);
    const harvestDate = document.getElementById('harvest_date').value;
    const submitBtn = document.getElementById('submitBtn');
    
    if (harvestDate) {
        const harvest = new Date(harvestDate);
        if (harvest <= plantingDate) {
            e.preventDefault();
            alert('Harvest date must be after planting date');
            return;
        }
    }
    
    // Show loading state
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    submitBtn.disabled = true;
});

// Calculate expected harvest based on crop type (optional enhancement)
document.getElementById('crop_name').addEventListener('change', function() {
    const crop = this.value.toLowerCase();
    const plantingDate = new Date(document.getElementById('planting_date').value);
    let daysToHarvest = 0;
    
    // Rough estimates for common crops
    if (crop.includes('maize')) daysToHarvest = 120;
    else if (crop.includes('beans')) daysToHarvest = 90;
    else if (crop.includes('tomato')) daysToHarvest = 75;
    else if (crop.includes('cabbage')) daysToHarvest = 85;
    else if (crop.includes('potato')) daysToHarvest = 100;
    
    if (daysToHarvest > 0 && plantingDate) {
        const harvestDate = new Date(plantingDate);
        harvestDate.setDate(harvestDate.getDate() + daysToHarvest);
        document.getElementById('harvest_date').value = harvestDate.toISOString().split('T')[0];
    }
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
    font-size: 1.2rem;
}

.form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 15px;
}

.form-group {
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

.form-group input[type="date"] {
    padding: 10px 12px;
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
    border: 1px solid #ffcdd2;
}

@media (max-width: 768px) {
    .form-row {
        flex-direction: column;
        gap: 15px;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .form-actions .btn {
        width: 100%;
    }
}
</style>

<?php
// Helper function to create default tasks
function createDefaultTasks($db, $userId, $cropId, $cropName, $plantingDate) {
    $plantingDate = new DateTime($plantingDate);
    
    // Default tasks for most crops
    $tasks = [
        [
            'title' => "Water $cropName",
            'description' => "Regular watering schedule",
            'days_after' => 3,
            'priority' => 'high'
        ],
        [
            'title' => "Apply fertilizer to $cropName",
            'description' => "First fertilizer application",
            'days_after' => 14,
            'priority' => 'high'
        ],
        [
            'title' => "Check $cropName for pests",
            'description' => "Regular pest monitoring",
            'days_after' => 21,
            'priority' => 'medium'
        ],
        [
            'title' => "Weed control for $cropName",
            'description' => "Remove weeds from field",
            'days_after' => 30,
            'priority' => 'medium'
        ]
    ];
    
    foreach ($tasks as $task) {
        $dueDate = clone $plantingDate;
        $dueDate->modify("+{$task['days_after']} days");
        
        $stmt = $db->prepare("
            INSERT INTO tasks (user_id, assigned_to, task_title, task_description, category, priority, due_date, reference_id)
            VALUES (?, ?, ?, ?, 'crop', ?, ?, ?)
        ");
        $stmt->execute([
            $userId,
            $userId,
            $task['title'],
            $task['description'],
            $task['priority'],
            $dueDate->format('Y-m-d'),
            $cropId
        ]);
    }
}

include '../includes/footer.php';
?>
