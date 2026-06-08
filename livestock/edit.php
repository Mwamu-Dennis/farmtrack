 <?php
/**
 * Edit Animal Page
 * FarmTrack - Edit existing animal
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Edit Animal";

require_once '../config/config.php';

$animal_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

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

$animalTypes = [
    'cattle' => 'Cattle',
    'goat' => 'Goat',
    'sheep' => 'Sheep',
    'pig' => 'Pig',
    'chicken' => 'Chicken',
    'duck' => 'Duck',
    'rabbit' => 'Rabbit',
    'horse' => 'Horse',
    'donkey' => 'Donkey'
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid request token";
    } else {
        $animal_type = sanitize($_POST['animal_type'] ?? '');
        $breed = sanitize($_POST['breed'] ?? '');
        $tag_number = sanitize($_POST['tag_number'] ?? '');
        $birth_date = $_POST['birth_date'] ?? null;
        $purchase_date = $_POST['purchase_date'] ?? null;
        $purchase_price = floatval($_POST['purchase_price'] ?? 0);
        $gender = $_POST['gender'] ?? '';
        $health_status = $_POST['health_status'] ?? 'healthy';
        $location = sanitize($_POST['location'] ?? '');
        $notes = sanitize($_POST['notes'] ?? '');
        
        if (empty($animal_type)) {
            $error = "Animal type is required";
        } elseif (empty($tag_number)) {
            $error = "Tag number is required";
        } elseif (empty($gender)) {
            $error = "Gender is required";
        } else {
            // Check if tag exists for other animals
            $stmt = $db->prepare("SELECT animal_id FROM livestock WHERE tag_number = ? AND user_id = ? AND animal_id != ?");
            $stmt->execute([$tag_number, $_SESSION['user_id'], $animal_id]);
            if ($stmt->fetch()) {
                $error = "Tag number already exists for another animal";
            } else {
                $stmt = $db->prepare("
                    UPDATE livestock SET 
                        animal_type = ?, breed = ?, tag_number = ?, birth_date = ?,
                        purchase_date = ?, purchase_price = ?, gender = ?, 
                        health_status = ?, location = ?, notes = ?
                    WHERE animal_id = ? AND user_id = ?
                ");
                
                if ($stmt->execute([
                    $animal_type, $breed, $tag_number, $birth_date,
                    $purchase_date, $purchase_price ?: null, $gender,
                    $health_status, $location, $notes,
                    $animal_id, $_SESSION['user_id']
                ])) {
                    logActivity($db, $_SESSION['user_id'], 'edit', "Updated animal: $tag_number");
                    $_SESSION['success'] = "Animal updated successfully";
                    header("Location: view.php?id=$animal_id");
                    exit();
                } else {
                    $error = "Failed to update animal";
                }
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
                    <h1><i class="fas fa-edit"></i> Edit Animal</h1>
                    <p><?php echo htmlspecialchars($animal['tag_number']); ?></p>
                </div>
                <div class="header-right">
                    <a href="view.php?id=<?php echo $animal_id; ?>" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Animal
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
                
                <form method="POST" action="" class="livestock-form">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="form-row">
                        <div class="form-group half">
                            <label for="animal_type">Animal Type *</label>
                            <select id="animal_type" name="animal_type" required>
                                <?php foreach ($animalTypes as $value => $label): ?>
                                    <option value="<?php echo $value; ?>" 
                                        <?php echo $animal['animal_type'] == $value ? 'selected' : ''; ?>>
                                        <?php echo $label; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group half">
                            <label for="breed">Breed</label>
                            <input type="text" 
                                   id="breed" 
                                   name="breed" 
                                   value="<?php echo $animal['breed']; ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group half">
                            <label for="tag_number">Tag Number *</label>
                            <input type="text" 
                                   id="tag_number" 
                                   name="tag_number" 
                                   value="<?php echo $animal['tag_number']; ?>" 
                                   required>
                        </div>
                        
                        <div class="form-group half">
                            <label for="gender">Gender *</label>
                            <select id="gender" name="gender" required>
                                <option value="male" <?php echo $animal['gender'] == 'male' ? 'selected' : ''; ?>>Male</option>
                                <option value="female" <?php echo $animal['gender'] == 'female' ? 'selected' : ''; ?>>Female</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group half">
                            <label for="birth_date">Birth Date</label>
                            <input type="date" 
                                   id="birth_date" 
                                   name="birth_date" 
                                   value="<?php echo $animal['birth_date']; ?>"
                                   max="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="form-group half">
                            <label for="purchase_date">Purchase Date</label>
                            <input type="date" 
                                   id="purchase_date" 
                                   name="purchase_date" 
                                   value="<?php echo $animal['purchase_date']; ?>"
                                   max="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group half">
                            <label for="purchase_price">Purchase Price (KSh)</label>
                            <input type="number" 
                                   id="purchase_price" 
                                   name="purchase_price" 
                                   value="<?php echo $animal['purchase_price']; ?>" 
                                   step="0.01"
                                   min="0">
                        </div>
                        
                        <div class="form-group half">
                            <label for="health_status">Health Status</label>
                            <select id="health_status" name="health_status">
                                <option value="healthy" <?php echo $animal['health_status'] == 'healthy' ? 'selected' : ''; ?>>Healthy</option>
                                <option value="sick" <?php echo $animal['health_status'] == 'sick' ? 'selected' : ''; ?>>Sick</option>
                                <option value="treatment" <?php echo $animal['health_status'] == 'treatment' ? 'selected' : ''; ?>>Under Treatment</option>
                                <option value="dead" <?php echo $animal['health_status'] == 'dead' ? 'selected' : ''; ?>>Dead</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="location">Location/Pen</label>
                        <input type="text" 
                               id="location" 
                               name="location" 
                               value="<?php echo $animal['location']; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes" rows="4"><?php echo $animal['notes']; ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Animal
                        </button>
                        <a href="view.php?id=<?php echo $animal_id; ?>" class="btn btn-outline">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
