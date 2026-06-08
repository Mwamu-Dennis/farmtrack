<?php
/**
 * Add Animal Page
 * FarmTrack - Add new livestock with bulk option and automatic financial tracking
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Add New Animal";

require_once '../config/config.php';

// Include functions for auto transactions
require_once '../includes/functions.php';

$error = '';
$success = '';

// Common animal types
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

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid request token";
    } else {
        // Get and validate inputs
        $animal_type = sanitize($_POST['animal_type'] ?? '');
        $breed = sanitize($_POST['breed'] ?? '');
        $tag_number = sanitize($_POST['tag_number'] ?? '');
        $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
        $bulk_option = $_POST['bulk_option'] ?? 'sequential';
        $manual_tags = $_POST['manual_tags'] ?? [];
        $birth_date = $_POST['birth_date'] ?? null;
        $purchase_date = $_POST['purchase_date'] ?? null;
        $purchase_price = floatval($_POST['purchase_price'] ?? 0);
        $gender = $_POST['gender'] ?? '';
        $health_status = $_POST['health_status'] ?? 'healthy';
        $location = sanitize($_POST['location'] ?? '');
        $notes = sanitize($_POST['notes'] ?? '');
        $payment_method = $_POST['payment_method'] ?? 'cash'; // NEW: payment method for financial transaction
        
        // Validate required fields
        if (empty($animal_type)) {
            $error = "Animal type is required";
        } elseif (empty($tag_number) && $bulk_option != 'manual') {
            $error = "Tag/Identification number is required";
        } elseif (empty($gender)) {
            $error = "Gender is required";
        } elseif ($quantity < 1 || $quantity > 100) {
            $error = "Quantity must be between 1 and 100";
        } else {
            // Start transaction for bulk insert
            $db->beginTransaction();
            
            try {
                $inserted_count = 0;
                $first_animal_id = null;
                $errors = [];
                $inserted_tags = [];
                
                for ($i = 1; $i <= $quantity; $i++) {
                    // Determine tag for this animal
                    if ($bulk_option === 'sequential') {
                        $current_tag = $tag_number . str_pad($i, 3, '0', STR_PAD_LEFT);
                    } elseif ($bulk_option === 'manual' && !empty($manual_tags)) {
                        $current_tag = $manual_tags[$i-1] ?? $tag_number . $i;
                        if (empty($current_tag)) {
                            throw new Exception("Tag for animal #$i cannot be empty");
                        }
                    } else {
                        $current_tag = $tag_number;
                        // If using same tag for multiple, only allow if quantity is 1
                        if ($quantity > 1) {
                            throw new Exception("Cannot use same tag for multiple animals. Please use sequential or manual tagging.");
                        }
                    }
                    
                    // Check if tag already exists
                    $stmt = $db->prepare("SELECT animal_id FROM livestock WHERE tag_number = ? AND user_id = ?");
                    $stmt->execute([$current_tag, $_SESSION['user_id']]);
                    if ($stmt->fetch()) {
                        throw new Exception("Tag number $current_tag already exists");
                    }
                    
                    // Handle image upload (only for first animal or if specified)
                    $image_filename = null;
                    if ($i == 1 && isset($_FILES['animal_image']) && $_FILES['animal_image']['error'] == 0) {
                        $upload_dir = APP_ROOT . '/assets/uploads/livestock/';
                        if (!file_exists($upload_dir)) {
                            mkdir($upload_dir, 0777, true);
                        }
                        
                        $ext = pathinfo($_FILES['animal_image']['name'], PATHINFO_EXTENSION);
                        $image_filename = 'animal_' . time() . '_' . uniqid() . '.' . $ext;
                        $upload_path = $upload_dir . $image_filename;
                        
                        if (move_uploaded_file($_FILES['animal_image']['tmp_name'], $upload_path)) {
                            // Image uploaded successfully
                        } else {
                            $image_filename = null;
                        }
                    }
                    
                    // Add bulk note
                    $bulk_note = $quantity > 1 ? " (Part of bulk purchase of $quantity)" : "";
                    
                    // Insert into database
                    $stmt = $db->prepare("
                        INSERT INTO livestock (
                            user_id, animal_type, breed, tag_number, birth_date, 
                            purchase_date, purchase_price, gender, health_status, 
                            location, notes, image, created_at
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                    ");
                    
                    $stmt->execute([
                        $_SESSION['user_id'],
                        $animal_type,
                        $breed,
                        $current_tag,
                        $birth_date,
                        $purchase_date,
                        $purchase_price ?: null,
                        $gender,
                        $health_status,
                        $location,
                        $notes . $bulk_note,
                        $image_filename
                    ]);
                    
                    $animal_id = $db->lastInsertId();
                    if ($i == 1) {
                        $first_animal_id = $animal_id;
                    }
                    
                    $inserted_tags[] = $current_tag;
                    $inserted_count++;
                }
                
                // =====================================================
                // AUTOMATIC FINANCIAL TRANSACTION
                // =====================================================
                if ($purchase_price > 0 && $inserted_count > 0) {
                    $total_cost = $purchase_price * $inserted_count;
                    $animal_type_display = ucfirst($animal_type);
                    
                    // Create description with tags
                    if ($inserted_count == 1) {
                        $description = "Purchase of 1 $animal_type_display - Tag: " . $inserted_tags[0];
                    } else {
                        $first_tag = $inserted_tags[0];
                        $last_tag = $inserted_tags[$inserted_count - 1];
                        $description = "Purchase of $inserted_count $animal_type_display" . "s - Tags: $first_tag to $last_tag";
                    }
                    
                    // Insert financial transaction
                    $stmt = $db->prepare("
                        INSERT INTO financial_transactions (
                            user_id, transaction_type, category, amount, 
                            transaction_date, payment_method, description, 
                            linked_livestock_id, created_at
                        ) VALUES (?, 'expense', 'livestock_purchase', ?, ?, ?, ?, ?, NOW())
                    ");
                    
                    $stmt->execute([
                        $_SESSION['user_id'],
                        $total_cost,
                        $purchase_date ?? date('Y-m-d'),
                        $payment_method,
                        $description,
                        $first_animal_id
                    ]);
                    
                    // Send notification about the financial transaction
                    if (function_exists('sendNotification')) {
                        sendNotification(
                            $db,
                            $_SESSION['user_id'],
                            'Livestock Purchase Recorded',
                            "Added $inserted_count $animal_type_display for " . formatCurrency($total_cost),
                            'success',
                            '../finance/index.php'
                        );
                    }
                }
                
                $db->commit();
                
                // Log activity
                logActivity($db, $_SESSION['user_id'], 'add', "Added $inserted_count $animal_type animals (bulk)");
                
                $_SESSION['success'] = "$inserted_count animals added successfully!" . 
                                       ($purchase_price > 0 ? " Expense of " . formatCurrency($total_cost) . " recorded in finance." : "");
                header("Location: index.php");
                exit();
                
            } catch (Exception $e) {
                $db->rollBack();
                $error = "Failed to add animals: " . $e->getMessage();
            }
        }
    }
}

// Generate CSRF token
$csrf_token = generateCSRFToken();

// Generate a suggested tag number based on animal type
$suggested_tag = isset($_GET['type']) ? strtoupper(substr($_GET['type'], 0, 2)) : 'FT';

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header" style="justify-content: flex-end;">
                <div class="header-right">
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Livestock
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
                
              
                
                <form method="POST" action="" class="livestock-form" id="animalForm" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <!-- Basic Information Section -->
                    <div class="form-section">
                        <h3><i class="fas fa-info-circle"></i> Basic Information</h3>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="animal_type">
                                    <i class="fas fa-paw"></i> Animal Type *
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-paw"></i>
                                    <select id="animal_type" name="animal_type" required onchange="updateTypeFields()">
                                        <option value="">Select Type</option>
                                        <?php foreach ($animalTypes as $value => $label): ?>
                                            <option value="<?php echo $value; ?>" 
                                                <?php echo (isset($_POST['animal_type']) && $_POST['animal_type'] == $value) ? 'selected' : ''; ?>>
                                                <?php echo $label; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-group half">
                                <label for="breed">
                                    <i class="fas fa-dna"></i> Breed
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-dna"></i>
                                    <input type="text" 
                                           id="breed" 
                                           name="breed" 
                                           value="<?php echo isset($_POST['breed']) ? htmlspecialchars($_POST['breed']) : ''; ?>" 
                                           placeholder="e.g., Friesian, Saanen"
                                           list="breedSuggestions">
                                    <datalist id="breedSuggestions"></datalist>
                                </div>
                            </div>
                        </div>
                        
                        <!-- QUANTITY FIELD -->
                        <div class="form-row highlight-row">
                            <div class="form-group half">
                                <label for="quantity">
                                    <i class="fas fa-hashtag"></i> Number of Animals *
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-hashtag"></i>
                                    <input type="number" 
                                           id="quantity" 
                                           name="quantity" 
                                           min="1" 
                                           max="100" 
                                           value="<?php echo isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1; ?>" 
                                           required
                                           class="quantity-input"
                                           onchange="updateTagFields()">
                                </div>
                                <small class="form-hint">
                                    <i class="fas fa-info-circle"></i> 
                                    Enter how many animals of this type you're adding (max 100)
                                </small>
                            </div>
                            
                            <div class="form-group half">
                                <label for="bulk_option">
                                    <i class="fas fa-tags"></i> Tagging Option
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-tags"></i>
                                    <select id="bulk_option" name="bulk_option" onchange="updateTagFields()">
                                        <option value="sequential" <?php echo (isset($_POST['bulk_option']) && $_POST['bulk_option'] == 'sequential') ? 'selected' : ''; ?>>
                                            Generate Sequential Tags (Recommended)
                                        </option>
                                        <option value="manual" <?php echo (isset($_POST['bulk_option']) && $_POST['bulk_option'] == 'manual') ? 'selected' : ''; ?>>
                                            Enter Tags Manually
                                        </option>
                                    </select>
                                </div>
                                <small class="form-hint">
                                    Choose how you want to tag multiple animals
                                </small>
                            </div>
                        </div>
                        
                        <!-- Tag Preview (for sequential) -->
                        <div id="tag_preview_container" class="tag-preview-box" style="display: none;">
                            <i class="fas fa-eye"></i>
                            <span id="tag_preview_text"></span>
                        </div>
                        
                        <!-- Tag Information (for single or sequential) -->
                        <div id="single_tag_section" class="form-row">
                            <div class="form-group">
                                <label for="tag_number">
                                    <i class="fas fa-tag"></i> Base Tag / Prefix *
                                </label>
                                <div class="input-with-suggestion">
                                    <div class="input-wrapper" style="flex: 1;">
                                        <i class="fas fa-tag"></i>
                                        <input type="text" 
                                               id="tag_number" 
                                               name="tag_number" 
                                               value="<?php echo isset($_POST['tag_number']) ? htmlspecialchars($_POST['tag_number']) : $suggested_tag; ?>" 
                                               placeholder="e.g., SH, COW, FT">
                                    </div>
                                    <button type="button" class="btn-suggestion" onclick="generateTag()" title="Generate random tag">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                </div>
                                <small class="form-hint" id="tag_hint">
                                    For sequential: Prefix + Number (e.g., SH001, SH002)
                                </small>
                            </div>
                        </div>
                        
                        <!-- Manual Tags Container (initially hidden) -->
                        <div id="manual_tags_container" style="display: none;">
                            <div class="form-section" style="background: #f8f9fa; margin-top: 15px;">
                                <h4><i class="fas fa-pencil-alt"></i> Enter Individual Tags</h4>
                                <p class="form-hint">Enter a unique tag for each animal</p>
                                <div id="manual_tag_fields"></div>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="gender">
                                    <i class="fas fa-venus-mars"></i> Gender *
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-venus-mars"></i>
                                    <select id="gender" name="gender" required>
                                        <option value="">Select Gender</option>
                                        <option value="male" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'male') ? 'selected' : ''; ?>>Male</option>
                                        <option value="female" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'female') ? 'selected' : ''; ?>>Female</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-group half">
                                <label for="health_status">
                                    <i class="fas fa-heartbeat"></i> Health Status
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-heartbeat"></i>
                                    <select id="health_status" name="health_status">
                                        <option value="healthy" <?php echo (isset($_POST['health_status']) && $_POST['health_status'] == 'healthy') ? 'selected' : ''; ?>>Healthy</option>
                                        <option value="sick" <?php echo (isset($_POST['health_status']) && $_POST['health_status'] == 'sick') ? 'selected' : ''; ?>>Sick</option>
                                        <option value="treatment" <?php echo (isset($_POST['health_status']) && $_POST['health_status'] == 'treatment') ? 'selected' : ''; ?>>Under Treatment</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Age & Purchase Information -->
                    <div class="form-section">
                        <h3><i class="fas fa-calendar-alt"></i> Age & Purchase Information</h3>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="birth_date">
                                    <i class="fas fa-baby"></i> Birth Date
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-calendar"></i>
                                    <input type="date" 
                                           id="birth_date" 
                                           name="birth_date" 
                                           value="<?php echo isset($_POST['birth_date']) ? $_POST['birth_date'] : ''; ?>"
                                           max="<?php echo date('Y-m-d'); ?>"
                                           onchange="calculateAge()">
                                </div>
                            </div>
                            
                            <div class="form-group half">
                                <label for="age_display">
                                    <i class="fas fa-clock"></i> Calculated Age
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-clock"></i>
                                    <input type="text" 
                                           id="age_display" 
                                           class="readonly-field" 
                                           readonly 
                                           placeholder="Will calculate from birth date">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="purchase_date">
                                    <i class="fas fa-shopping-cart"></i> Purchase Date
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-calendar"></i>
                                    <input type="date" 
                                           id="purchase_date" 
                                           name="purchase_date" 
                                           value="<?php echo isset($_POST['purchase_date']) ? $_POST['purchase_date'] : ''; ?>"
                                           max="<?php echo date('Y-m-d'); ?>">
                                </div>
                            </div>
                            
                            <div class="form-group half">
                                <label for="purchase_price">
                                    <i class="fas fa-money-bill"></i> Purchase Price (KSh)
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-money-bill"></i>
                                    <input type="number" 
                                           id="purchase_price" 
                                           name="purchase_price" 
                                           value="<?php echo isset($_POST['purchase_price']) ? $_POST['purchase_price'] : ''; ?>" 
                                           step="0.01"
                                           min="0"
                                           placeholder="0.00"
                                           onchange="calculateTotalPrice()"
                                           onkeyup="calculateTotalPrice()">
                                </div>
                                <small class="form-hint">Price per animal (total will be multiplied by quantity)</small>
                            </div>
                        </div>
                        
                        <!-- NEW: Payment Method Field -->
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="payment_method">
                                    <i class="fas fa-credit-card"></i> Payment Method
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-credit-card"></i>
                                    <select id="payment_method" name="payment_method">
                                        <option value="cash" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'cash') ? 'selected' : ''; ?>>Cash</option>
                                        <option value="bank" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'bank') ? 'selected' : ''; ?>>Bank Transfer</option>
                                        <option value="mobile" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'mobile') ? 'selected' : ''; ?>>Mobile Money</option>
                                        <option value="cheque" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'cheque') ? 'selected' : ''; ?>>Cheque</option>
                                        <option value="credit" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'credit') ? 'selected' : ''; ?>>Credit</option>
                                    </select>
                                </div>
                                <small class="form-hint">This will be recorded in your financial transactions</small>
                            </div>
                        </div>
                        
                        <div class="total-price-box" id="total_price_box" style="display: none;">
                            <i class="fas fa-calculator"></i>
                            <span>Total cost for <span id="total_quantity">1</span> animals: <strong id="total_price">KSh 0.00</strong></span>
                        </div>
                        
                        <!-- Financial Transaction Preview -->
                        <div class="finance-preview" id="finance_preview" style="display: none;">
                            <i class="fas fa-chart-line"></i>
                            <span>This purchase will be automatically recorded as an expense in your <a href="../finance/index.php">Finance section</a>.</span>
                        </div>
                    </div>
                    
                    <!-- Location & Notes -->
                    <div class="form-section">
                        <h3><i class="fas fa-map-marker-alt"></i> Location & Notes</h3>
                        
                        <div class="form-group">
                            <label for="location">
                                <i class="fas fa-map-pin"></i> Location/Pen
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-map-pin"></i>
                                <input type="text" 
                                       id="location" 
                                       name="location" 
                                       value="<?php echo isset($_POST['location']) ? htmlspecialchars($_POST['location']) : ''; ?>" 
                                       placeholder="e.g., Barn A, Pasture 2, Pen 5">
                            </div>
                            <small class="form-hint">Where will these animals be kept?</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="notes">
                                <i class="fas fa-sticky-note"></i> Notes
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-sticky-note"></i>
                                <textarea id="notes" 
                                          name="notes" 
                                          rows="4" 
                                          placeholder="Any additional information about these animals..."><?php echo isset($_POST['notes']) ? htmlspecialchars($_POST['notes']) : ''; ?></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Photo Upload -->
                    <div class="form-section">
                        <h3><i class="fas fa-camera"></i> Photo (Optional)</h3>
                        <p class="form-hint">Photo will be used for the first animal only (if adding multiple)</p>
                        
                        <div class="form-group">
                            <div class="image-upload-area" id="imageUploadArea">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Click or drag to upload animal photo</p>
                                <small>Supports: JPG, PNG, GIF (Max 2MB)</small>
                                <input type="file" id="animal_image" name="animal_image" accept="image/*" style="display: none;">
                            </div>
                            <div id="imagePreview" style="display: none;">
                                <img src="" alt="Preview">
                                <button type="button" class="remove-image" onclick="removeImage()">&times;</button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Summary Box -->
                    <div class="summary-box" id="summary_box">
                        <h4><i class="fas fa-clipboard-list"></i> Addition Summary</h4>
                        <div class="summary-details">
                            <span><strong>Type:</strong> <span id="summary_type">Not selected</span></span>
                            <span><strong>Quantity:</strong> <span id="summary_qty">1</span></span>
                            <span><strong>Tagging:</strong> <span id="summary_tagging">Sequential</span></span>
                            <span><strong>Total Cost:</strong> <span id="summary_cost">KSh 0.00</span></span>
                            <span><strong>Payment:</strong> <span id="summary_payment">Cash</span></span>
                        </div>
                        <div class="summary-note" id="summary_note" style="display: none;">
                            <i class="fas fa-info-circle"></i>
                            <span>This expense will be recorded in your financial records.</span>
                        </div>
                    </div>
                    
                    <!-- Form Actions -->
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-large" id="submitBtn">
                            <i class="fas fa-save"></i> <span id="submitText">Add Animal</span>
                        </button>
                        <a href="index.php" class="btn btn-outline btn-large">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Preview Modal for Confirmation -->
<div class="modal" id="previewModal">
    <div class="modal-content" style="max-width: 600px;">
        <div class="modal-header">
            <h3><i class="fas fa-eye"></i> Preview Addition</h3>
            <button class="close-modal" onclick="closePreview()">&times;</button>
        </div>
        <div class="modal-body">
            <p>You are about to add <strong id="preview_count">1</strong> animal(s):</p>
            <div class="preview-list" id="preview_list"></div>
            <div class="preview-total">
                <strong>Total cost:</strong> <span id="preview_total">KSh 0.00</span>
            </div>
            <div class="preview-finance" id="preview_finance" style="display: none;">
                <i class="fas fa-chart-line"></i>
                <span>This will be automatically recorded as an expense in Finance.</span>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closePreview()">Cancel</button>
            <button class="btn btn-primary" onclick="confirmSubmit()">
                <i class="fas fa-check"></i> Confirm Addition
            </button>
        </div>
    </div>
</div>

<script>
// =====================================================
// BULK ADDITION FUNCTIONS
// =====================================================

// Breed suggestions based on animal type
const breedData = {
    'cattle': ['Friesian', 'Ayrshire', 'Jersey', 'Guernsey', 'Brown Swiss', 'Angus', 'Hereford', 'Boran', 'Zebu'],
    'goat': ['Saanen', 'Toggenburg', 'Alpine', 'Nubian', 'Boer', 'Gall', 'Small East African'],
    'sheep': ['Dorper', 'Red Maasai', 'Blackhead Persian', 'Merino', 'Suffolk'],
    'pig': ['Large White', 'Landrace', 'Duroc', 'Hampshire', 'Berkshire'],
    'chicken': ['Broiler', 'Layer', 'Kienyeji', 'Rhode Island Red', 'Leghorn'],
    'rabbit': ['New Zealand White', 'California White', 'Flemish Giant', 'Rex'],
    'horse': ['Thoroughbred', 'Arabian', 'Quarter Horse', 'Clydesdale'],
    'donkey': ['Somali', 'Masai', 'Nubian']
};

function updateTypeFields() {
    const type = document.getElementById('animal_type').value;
    const breedInput = document.getElementById('breed');
    const datalist = document.getElementById('breedSuggestions');
    
    // Update breed suggestions
    datalist.innerHTML = '';
    if (breedData[type]) {
        breedData[type].forEach(breed => {
            const option = document.createElement('option');
            option.value = breed;
            datalist.appendChild(option);
        });
    }
    
    // Update suggested tag prefix
    if (type) {
        const prefix = type.substring(0, 2).toUpperCase();
        document.getElementById('tag_number').value = prefix;
    }
    
    // Update summary
    updateSummary();
}

function updateTagFields() {
    const quantity = parseInt(document.getElementById('quantity').value) || 1;
    const option = document.getElementById('bulk_option').value;
    const tagPreviewContainer = document.getElementById('tag_preview_container');
    const singleTagSection = document.getElementById('single_tag_section');
    const manualContainer = document.getElementById('manual_tags_container');
    const submitText = document.getElementById('submitText');
    const tagHint = document.getElementById('tag_hint');
    
    // Update submit button text
    submitText.textContent = quantity > 1 ? `Add ${quantity} Animals` : 'Add Animal';
    
    // Show/hide appropriate sections
    if (option === 'sequential') {
        singleTagSection.style.display = 'flex';
        manualContainer.style.display = 'none';
        tagHint.innerHTML = 'For sequential: Prefix + Number (e.g., SH001, SH002, SH003)';
        
        // Show tag preview
        if (quantity > 1) {
            const prefix = document.getElementById('tag_number').value || 'TAG';
            let preview = '';
            for (let i = 1; i <= Math.min(quantity, 5); i++) {
                preview += prefix + padZero(i, 3) + ', ';
            }
            if (quantity > 5) {
                preview += '...';
            }
            document.getElementById('tag_preview_text').innerHTML = 
                `<strong>Tags will be:</strong> ${preview}`;
            tagPreviewContainer.style.display = 'flex';
        } else {
            tagPreviewContainer.style.display = 'none';
        }
    } 
    else if (option === 'manual') {
        singleTagSection.style.display = 'none';
        manualContainer.style.display = 'block';
        tagPreviewContainer.style.display = 'none';
        tagHint.innerHTML = 'Enter unique tag for each animal below';
        
        // Generate manual tag fields
        generateManualTagFields(quantity);
    }
    
    // Update summary
    updateSummary();
    calculateTotalPrice();
}

function generateManualTagFields(quantity) {
    const container = document.getElementById('manual_tag_fields');
    let html = '';
    
    for (let i = 1; i <= quantity; i++) {
        html += `
            <div class="form-row manual-tag-row">
                <div class="form-group">
                    <label for="tag_${i}">Animal #${i} Tag *</label>
                    <div class="input-wrapper">
                        <i class="fas fa-tag"></i>
                        <input type="text" 
                               name="manual_tags[]" 
                               id="tag_${i}" 
                               placeholder="Enter tag for animal ${i}"
                               value=""
                               required
                               class="manual-tag-input">
                    </div>
                </div>
            </div>
        `;
    }
    
    container.innerHTML = html;
}

function padZero(num, size) {
    let s = num + '';
    while (s.length < size) s = '0' + s;
    return s;
}

function generateTag() {
    const type = document.getElementById('animal_type').value;
    const prefix = type ? type.substring(0, 2).toUpperCase() : 'FT';
    const random = Math.floor(Math.random() * 10000).toString().padStart(4, '0');
    document.getElementById('tag_number').value = prefix + random;
    updateTagFields();
}

function calculateAge() {
    const birthDate = document.getElementById('birth_date').value;
    if (!birthDate) {
        document.getElementById('age_display').value = '';
        return;
    }
    
    const birth = new Date(birthDate);
    const now = new Date();
    const diff = new Date(now - birth);
    
    const years = diff.getUTCFullYear() - 1970;
    const months = diff.getUTCMonth();
    const days = diff.getUTCDate() - 1;
    
    if (years > 0) {
        document.getElementById('age_display').value = years + ' year' + (years > 1 ? 's' : '');
    } else if (months > 0) {
        document.getElementById('age_display').value = months + ' month' + (months > 1 ? 's' : '');
    } else {
        document.getElementById('age_display').value = days + ' day' + (days > 1 ? 's' : '');
    }
}

function calculateTotalPrice() {
    const quantity = parseInt(document.getElementById('quantity').value) || 1;
    const price = parseFloat(document.getElementById('purchase_price').value) || 0;
    const total = quantity * price;
    const totalBox = document.getElementById('total_price_box');
    const totalSpan = document.getElementById('total_price');
    const totalQtySpan = document.getElementById('total_quantity');
    const financePreview = document.getElementById('finance_preview');
    const summaryNote = document.getElementById('summary_note');
    
    if (price > 0 && quantity > 0) {
        totalSpan.textContent = 'KSh ' + total.toFixed(2);
        totalQtySpan.textContent = quantity;
        totalBox.style.display = 'flex';
        financePreview.style.display = 'flex';
        summaryNote.style.display = 'flex';
    } else {
        totalBox.style.display = 'none';
        financePreview.style.display = 'none';
        summaryNote.style.display = 'none';
    }
    
    // Update summary cost
    document.getElementById('summary_cost').textContent = 'KSh ' + total.toFixed(2);
}

function updateSummary() {
    const type = document.getElementById('animal_type');
    const typeText = type.options[type.selectedIndex]?.text || 'Not selected';
    const quantity = document.getElementById('quantity').value;
    const option = document.getElementById('bulk_option');
    const optionText = option.options[option.selectedIndex]?.text || 'Sequential';
    const payment = document.getElementById('payment_method');
    const paymentText = payment.options[payment.selectedIndex]?.text || 'Cash';
    
    document.getElementById('summary_type').textContent = typeText;
    document.getElementById('summary_qty').textContent = quantity;
    document.getElementById('summary_tagging').textContent = optionText.split(' ')[0];
    document.getElementById('summary_payment').textContent = paymentText;
    
    calculateTotalPrice();
}

// =====================================================
// PREVIEW AND CONFIRMATION
// =====================================================

function showPreview() {
    const quantity = parseInt(document.getElementById('quantity').value) || 1;
    const type = document.getElementById('animal_type');
    const typeText = type.options[type.selectedIndex]?.text || 'Unknown';
    const option = document.getElementById('bulk_option').value;
    const price = parseFloat(document.getElementById('purchase_price').value) || 0;
    const total = quantity * price;
    
    document.getElementById('preview_count').textContent = quantity;
    document.getElementById('preview_total').textContent = 'KSh ' + total.toFixed(2);
    
    if (price > 0) {
        document.getElementById('preview_finance').style.display = 'flex';
    } else {
        document.getElementById('preview_finance').style.display = 'none';
    }
    
    let previewHTML = '<table class="preview-table">';
    previewHTML += '<tr><th>#</th><th>Tag</th><th>Type</th><th>Gender</th></tr>';
    
    if (option === 'sequential') {
        const prefix = document.getElementById('tag_number').value || 'TAG';
        const gender = document.getElementById('gender').value || 'Not set';
        const genderDisplay = gender === 'male' ? '♂ Male' : (gender === 'female' ? '♀ Female' : 'Not set');
        
        for (let i = 1; i <= Math.min(quantity, 10); i++) {
            const tag = prefix + padZero(i, 3);
            previewHTML += `
                <tr>
                    <td>${i}</td>
                    <td><strong>${tag}</strong></td>
                    <td>${typeText}</td>
                    <td>${genderDisplay}</td>
                </tr>
            `;
        }
        if (quantity > 10) {
            previewHTML += `<tr><td colspan="4" style="text-align: center;">... and ${quantity - 10} more</td></tr>`;
        }
    } 
    else if (option === 'manual') {
        for (let i = 1; i <= Math.min(quantity, 10); i++) {
            const tagInput = document.getElementById(`tag_${i}`);
            const tag = tagInput ? tagInput.value : 'Not entered';
            const gender = document.getElementById('gender').value || 'Not set';
            const genderDisplay = gender === 'male' ? '♂ Male' : (gender === 'female' ? '♀ Female' : 'Not set');
            
            previewHTML += `
                <tr>
                    <td>${i}</td>
                    <td><strong>${tag || '???'}</strong></td>
                    <td>${typeText}</td>
                    <td>${genderDisplay}</td>
                </tr>
            `;
        }
    }
    
    previewHTML += '</table>';
    document.getElementById('preview_list').innerHTML = previewHTML;
    
    // Show modal
    document.getElementById('previewModal').style.display = 'flex';
}

function closePreview() {
    document.getElementById('previewModal').style.display = 'none';
}

function confirmSubmit() {
    closePreview();
    document.getElementById('animalForm').submit();
}

// =====================================================
// IMAGE UPLOAD
// =====================================================
document.getElementById('imageUploadArea').addEventListener('click', function() {
    document.getElementById('animal_image').click();
});

document.getElementById('imageUploadArea').addEventListener('dragover', function(e) {
    e.preventDefault();
    this.style.borderColor = '#2E7D32';
    this.style.background = '#f0f7f0';
});

document.getElementById('imageUploadArea').addEventListener('dragleave', function(e) {
    this.style.borderColor = '#e0e0e0';
    this.style.background = '#f8f9fa';
});

document.getElementById('imageUploadArea').addEventListener('drop', function(e) {
    e.preventDefault();
    this.style.borderColor = '#e0e0e0';
    this.style.background = '#f8f9fa';
    
    const file = e.dataTransfer.files[0];
    if (file && file.type.startsWith('image/')) {
        handleImageUpload(file);
    }
});

document.getElementById('animal_image').addEventListener('change', function(e) {
    if (this.files && this.files[0]) {
        handleImageUpload(this.files[0]);
    }
});

function handleImageUpload(file) {
    if (file.size > 2 * 1024 * 1024) {
        alert('File too large! Maximum size is 2MB.');
        return;
    }
    
    const reader = new FileReader();
    reader.onload = function(e) {
        document.getElementById('imageUploadArea').style.display = 'none';
        document.getElementById('imagePreview').style.display = 'block';
        document.getElementById('imagePreview').querySelector('img').src = e.target.result;
    };
    reader.readAsDataURL(file);
}

function removeImage() {
    document.getElementById('imageUploadArea').style.display = 'block';
    document.getElementById('imagePreview').style.display = 'none';
    document.getElementById('animal_image').value = '';
}

// =====================================================
// FORM VALIDATION
// =====================================================
document.getElementById('animalForm').addEventListener('submit', function(e) {
    e.preventDefault(); // Prevent immediate submission
    
    const quantity = parseInt(document.getElementById('quantity').value) || 1;
    const option = document.getElementById('bulk_option').value;
    const type = document.getElementById('animal_type').value;
    const gender = document.getElementById('gender').value;
    
    // Basic validation
    if (!type) {
        showNotification('Please select animal type', 'error');
        return;
    }
    
    if (!gender) {
        showNotification('Please select gender', 'error');
        return;
    }
    
    if (option === 'manual') {
        // Check manual tags
        for (let i = 1; i <= quantity; i++) {
            const tagInput = document.getElementById(`tag_${i}`);
            if (!tagInput || !tagInput.value) {
                showNotification(`Please enter tag for animal #${i}`, 'error');
                return;
            }
        }
    } else {
        const prefix = document.getElementById('tag_number').value;
        if (!prefix) {
            showNotification('Please enter tag prefix', 'error');
            return;
        }
    }
    
    // Show preview for confirmation
    showPreview();
});

function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
        <span>${message}</span>
    `;
    
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${type === 'error' ? '#ffebee' : '#e3f2fd'};
        color: ${type === 'error' ? '#c62828' : '#1976d2'};
        padding: 15px 20px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 9999;
        animation: slideIn 0.3s ease;
        border-left: 4px solid ${type === 'error' ? '#c62828' : '#1976d2'};
    `;
    
    document.body.appendChild(notification);
    setTimeout(() => notification.remove(), 4000);
}

// =====================================================
// INITIALIZATION
// =====================================================
document.addEventListener('DOMContentLoaded', function() {
    updateTypeFields();
    updateTagFields();
    
    // Add event listeners for real-time updates
    document.getElementById('quantity').addEventListener('input', function() {
        updateTagFields();
        updateSummary();
    });
    
    document.getElementById('purchase_price').addEventListener('input', calculateTotalPrice);
    document.getElementById('tag_number').addEventListener('input', updateTagFields);
    document.getElementById('payment_method').addEventListener('change', updateSummary);
});

// Close modal when clicking outside
window.addEventListener('click', function(e) {
    const modal = document.getElementById('previewModal');
    if (e.target === modal) {
        closePreview();
    }
});
</script>

<style>
/* =====================================================
   BULK ADDITION STYLES
===================================================== */

.form-container {
    background: #fff;
    border-radius: 12px;
    padding: 30px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}

.bulk-card {
    background: linear-gradient(135deg, #f5f7fa 0%, #e9ecef 100%);
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 25px;
    border-left: 5px solid #2E7D32;
    position: relative;
}

.bulk-header {
    display: flex;
    align-items: center;
    gap: 12px;
}

.bulk-header i {
    font-size: 2rem;
    color: #2E7D32;
}

.bulk-header h3 {
    margin: 0;
    color: #333;
    flex: 1;
}

.bulk-badge {
    background: #2E7D32;
    color: #fff;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
}

.bulk-info {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 10px;
    padding: 10px;
    background: rgba(46,125,50,0.1);
    border-radius: 6px;
    color: #2E7D32;
}

.bulk-info i {
    font-size: 1.2rem;
}

.highlight-row {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 15px;
    border: 1px solid #e0e0e0;
}

.quantity-input {
    font-size: 1.2rem;
    font-weight: 600;
    color: #2E7D32;
}

.form-hint {
    display: block;
    margin-top: 5px;
    font-size: 0.85rem;
    color: #666;
    font-style: italic;
}

.form-hint i {
    color: #2E7D32;
}

.input-with-suggestion {
    display: flex;
    gap: 10px;
}

.btn-suggestion {
    width: 45px;
    height: 45px;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    background: #f8f9fa;
    color: #666;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
}

.btn-suggestion:hover {
    background: #2E7D32;
    color: #fff;
    border-color: #2E7D32;
}

.tag-preview-box {
    background: #e3f2fd;
    border-radius: 6px;
    padding: 12px 15px;
    margin: 10px 0 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #1976d2;
    border-left: 3px solid #1976d2;
}

.tag-preview-box i {
    font-size: 1.2rem;
}

#manual_tags_container {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 20px;
    margin: 15px 0;
    max-height: 300px;
    overflow-y: auto;
}

.manual-tag-row {
    margin-bottom: 10px;
    padding-bottom: 10px;
    border-bottom: 1px dashed #e0e0e0;
}

.manual-tag-row:last-child {
    border-bottom: none;
}

.manual-tag-input {
    background: #fff;
}

.total-price-box {
    background: #e8f5e9;
    border-radius: 8px;
    padding: 15px;
    margin: 15px 0;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #2E7D32;
    font-size: 1.1rem;
}

.total-price-box i {
    font-size: 1.3rem;
}

.finance-preview {
    background: #e3f2fd;
    border-radius: 8px;
    padding: 12px 15px;
    margin: 10px 0;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #1976d2;
    border-left: 3px solid #1976d2;
}

.finance-preview a {
    color: #1976d2;
    font-weight: 600;
    text-decoration: none;
}

.finance-preview a:hover {
    text-decoration: underline;
}

.summary-box {
    background: #fff3e0;
    border-radius: 8px;
    padding: 20px;
    margin: 25px 0;
    border-left: 4px solid #ff9800;
}

.summary-box h4 {
    margin: 0 0 15px 0;
    color: #f57c00;
    display: flex;
    align-items: center;
    gap: 8px;
}

.summary-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
}

.summary-details span {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.summary-details strong {
    color: #333;
}

.summary-note {
    margin-top: 15px;
    padding: 10px;
    background: #e8f5e9;
    border-radius: 6px;
    display: flex;
    align-items: center;
    gap: 8px;
    color: #2E7D32;
    font-size: 0.9rem;
}

.image-upload-area {
    border: 2px dashed #e0e0e0;
    border-radius: 12px;
    padding: 40px 20px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s;
    background: #f8f9fa;
}

.image-upload-area:hover {
    border-color: #2E7D32;
    background: #f0f7f0;
}

.image-upload-area i {
    font-size: 3rem;
    color: #999;
    margin-bottom: 15px;
}

.image-upload-area p {
    margin: 0 0 5px;
    color: #333;
    font-weight: 500;
}

.image-upload-area small {
    color: #999;
}

#imagePreview {
    position: relative;
    display: inline-block;
    max-width: 200px;
}

#imagePreview img {
    width: 100%;
    border-radius: 8px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
}

.remove-image {
    position: absolute;
    top: 5px;
    right: 5px;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: rgba(255,255,255,0.9);
    border: none;
    color: #dc3545;
    font-size: 1.2rem;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 5px rgba(0,0,0,0.2);
}

.remove-image:hover {
    background: #dc3545;
    color: #fff;
}

/* Preview Modal Styles */
.preview-table {
    width: 100%;
    border-collapse: collapse;
    margin: 15px 0;
}

.preview-table th {
    background: #f8f9fa;
    padding: 10px;
    text-align: left;
    font-size: 0.9rem;
    color: #666;
}

.preview-table td {
    padding: 8px 10px;
    border-bottom: 1px solid #e0e0e0;
}

.preview-total {
    margin-top: 15px;
    padding: 15px;
    background: #e8f5e9;
    border-radius: 8px;
    text-align: right;
    font-size: 1.2rem;
}

.preview-finance {
    margin-top: 10px;
    padding: 10px;
    background: #e3f2fd;
    border-radius: 6px;
    display: flex;
    align-items: center;
    gap: 8px;
    color: #1976d2;
}

/* Modal */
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
    max-width: 600px;
    max-height: 80vh;
    overflow-y: auto;
}

.modal-header {
    padding: 20px;
    border-bottom: 1px solid #e0e0e0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #f8f9fa;
}

.modal-header h3 {
    margin: 0;
    display: flex;
    align-items: center;
    gap: 8px;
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

/* Form Sections */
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
    display: flex;
    align-items: center;
    gap: 8px;
}

.form-section h3 i {
    color: #2E7D32;
}

.form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 20px;
}

.form-group {
    flex: 1;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #555;
    font-weight: 500;
    font-size: 0.95rem;
}

.form-group label i {
    color: #2E7D32;
    margin-right: 5px;
}

.input-wrapper {
    position: relative;
}

.input-wrapper i {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #999;
    transition: color 0.3s;
    z-index: 1;
}

.input-wrapper input,
.input-wrapper select,
.input-wrapper textarea {
    width: 100%;
    padding: 12px 15px 12px 40px;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s;
    font-family: 'Inter', sans-serif;
}

.input-wrapper textarea {
    padding: 12px 15px;
    min-height: 80px;
    resize: vertical;
}

.input-wrapper input:focus,
.input-wrapper select:focus,
.input-wrapper textarea:focus {
    outline: none;
    border-color: #2E7D32;
    box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
}

.input-wrapper input:focus + i,
.input-wrapper select:focus + i,
.input-wrapper textarea:focus + i {
    color: #2E7D32;
}

.readonly-field {
    background: #f8f9fa;
    cursor: not-allowed;
}

/* Form Actions */
.form-actions {
    display: flex;
    gap: 15px;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 2px solid #f0f0f0;
}

.btn {
    padding: 14px 28px;
    border: none;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    text-decoration: none;
}

.btn-primary {
    background: linear-gradient(135deg, #2E7D32 0%, #1B5E20 100%);
    color: #fff;
    box-shadow: 0 4px 15px rgba(46,125,50,0.3);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(46,125,50,0.4);
}

.btn-outline {
    background: transparent;
    border: 2px solid #2E7D32;
    color: #2E7D32;
}

.btn-outline:hover {
    background: #2E7D32;
    color: #fff;
}

.btn-large {
    padding: 16px 32px;
    font-size: 1.1rem;
}

/* Alerts */
.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.alert-error {
    background: #ffebee;
    color: #c62828;
    border-left: 4px solid #c62828;
}

@keyframes slideIn {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}

/* Responsive */
@media (max-width: 768px) {
    .form-row {
        flex-direction: column;
        gap: 15px;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
    }
    
    .summary-details {
        grid-template-columns: 1fr;
    }
    
    .bulk-header {
        flex-wrap: wrap;
    }
    
    .input-with-suggestion {
        flex-direction: column;
    }
    
    .btn-suggestion {
        width: 100%;
    }
}
</style>

<?php include '../includes/footer.php'; ?>