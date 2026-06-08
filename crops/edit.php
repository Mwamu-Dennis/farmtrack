 <?php
/**
 * Edit Crop Page
 * FarmTrack - Edit existing crop
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Edit Crop";

require_once '../config/config.php';

$crop_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$crop_id) {
    $_SESSION['error'] = "Invalid crop ID";
    header("Location: index.php");
    exit();
}

// Get crop details
$stmt = $db->prepare("SELECT * FROM crops WHERE crop_id = ? AND user_id = ?");
$stmt->execute([$crop_id, $_SESSION['user_id']]);
$crop = $stmt->fetch();

if (!$crop) {
    $_SESSION['error'] = "Crop not found";
    header("Location: index.php");
    exit();
}

$error = '';
$success = '';

$commonCrops = [
    'Maize', 'Beans', 'Wheat', 'Rice', 'Potatoes', 'Tomatoes', 
    'Cabbage', 'Kale', 'Onions', 'Carrots', 'Coffee', 'Tea',
    'Bananas', 'Oranges', 'Mangoes', 'Avocados', 'Sugarcane'
];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid request token";
    } else {
        $crop_name = sanitize($_POST['crop_name'] ?? '');
        $variety = sanitize($_POST['variety'] ?? '');
        $planting_date = $_POST['planting_date'] ?? '';
        $harvest_date = $_POST['harvest_date'] ?? null;
        $field_size = floatval($_POST['field_size'] ?? 0);
        $field_unit = $_POST['field_unit'] ?? 'acres';
        $expected_yield = floatval($_POST['expected_yield'] ?? 0);
        $status = $_POST['status'] ?? 'planted';
        $notes = sanitize($_POST['notes'] ?? '');
        
        if (empty($crop_name)) {
            $error = "Crop name is required";
        } elseif (empty($planting_date)) {
            $error = "Planting date is required";
        } elseif ($field_size <= 0) {
            $error = "Field size must be greater than 0";
        } else {
            $stmt = $db->prepare("
                UPDATE crops SET 
                    crop_name = ?, variety = ?, planting_date = ?, harvest_date = ?,
                    field_size = ?, field_unit = ?, expected_yield = ?, status = ?, notes = ?
                WHERE crop_id = ? AND user_id = ?
            ");
            
            if ($stmt->execute([
                $crop_name, $variety, $planting_date, $harvest_date,
                $field_size, $field_unit, $expected_yield, $status, $notes,
                $crop_id, $_SESSION['user_id']
            ])) {
                logActivity($db, $_SESSION['user_id'], 'update', "Updated crop: $crop_name");
                $_SESSION['success'] = "Crop updated successfully!";
                header("Location: view.php?id=$crop_id");
                exit();
            } else {
                $error = "Failed to update crop. Please try again.";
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
                    <h1><i class="fas fa-edit"></i> Edit Crop</h1>
                    <p><?php echo htmlspecialchars($crop['crop_name']); ?></p>
                </div>
                <div class="header-right">
                    <a href="view.php?id=<?php echo $crop_id; ?>" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Crop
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
                
                <form method="POST" action="" class="crop-form">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="form-section">
                        <h3>Crop Information</h3>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="crop_name">Crop Name *</label>
                                <input type="text" 
                                       id="crop_name" 
                                       name="crop_name" 
                                       value="<?php echo $crop['crop_name']; ?>" 
                                       required
                                       list="cropSuggestions">
                                <datalist id="cropSuggestions">
                                    <?php foreach ($commonCrops as $c): ?>
                                        <option value="<?php echo $c; ?>">
                                    <?php endforeach; ?>
                                </datalist>
                            </div>
                            
                            <div class="form-group half">
                                <label for="variety">Variety</label>
                                <input type="text" 
                                       id="variety" 
                                       name="variety" 
                                       value="<?php echo $crop['variety']; ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="planting_date">Planting Date *</label>
                                <input type="date" 
                                       id="planting_date" 
                                       name="planting_date" 
                                       value="<?php echo $crop['planting_date']; ?>" 
                                       required>
                            </div>
                            
                            <div class="form-group half">
                                <label for="harvest_date">Harvest Date</label>
                                <input type="date" 
                                       id="harvest_date" 
                                       name="harvest_date" 
                                       value="<?php echo $crop['harvest_date']; ?>">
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
                                       value="<?php echo $crop['field_size']; ?>" 
                                       required
                                       step="0.01"
                                       min="0.01">
                            </div>
                            
                            <div class="form-group half">
                                <label for="field_unit">Unit</label>
                                <select id="field_unit" name="field_unit">
                                    <option value="acres" <?php echo $crop['field_unit'] == 'acres' ? 'selected' : ''; ?>>Acres</option>
                                    <option value="hectares" <?php echo $crop['field_unit'] == 'hectares' ? 'selected' : ''; ?>>Hectares</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="expected_yield">Expected Yield (kg)</label>
                                <input type="number" 
                                       id="expected_yield" 
                                       name="expected_yield" 
                                       value="<?php echo $crop['expected_yield']; ?>" 
                                       step="0.01"
                                       min="0">
                            </div>
                            
                            <div class="form-group half">
                                <label for="status">Status</label>
                                <select id="status" name="status">
                                    <option value="planted" <?php echo $crop['status'] == 'planted' ? 'selected' : ''; ?>>Planted</option>
                                    <option value="growing" <?php echo $crop['status'] == 'growing' ? 'selected' : ''; ?>>Growing</option>
                                    <option value="harvested" <?php echo $crop['status'] == 'harvested' ? 'selected' : ''; ?>>Harvested</option>
                                    <option value="failed" <?php echo $crop['status'] == 'failed' ? 'selected' : ''; ?>>Failed</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>Additional Information</h3>
                        
                        <div class="form-group">
                            <label for="notes">Notes</label>
                            <textarea id="notes" name="notes" rows="4"><?php echo $crop['notes']; ?></textarea>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Crop
                        </button>
                        <a href="view.php?id=<?php echo $crop_id; ?>" class="btn btn-outline">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
