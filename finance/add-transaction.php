 <?php
/**
 * Add Financial Transaction
 * FarmTrack - Record income or expense
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Add Transaction";

require_once '../config/config.php';

$error = '';

// Get linked items for dropdowns
// Crops
$stmt = $db->prepare("SELECT crop_id, crop_name FROM crops WHERE user_id = ? ORDER BY crop_name");
$stmt->execute([$_SESSION['user_id']]);
$crops = $stmt->fetchAll();

// Livestock
$stmt = $db->prepare("SELECT animal_id, CONCAT(animal_type, ' - ', tag_number) as animal_name FROM livestock WHERE user_id = ? ORDER BY animal_type");
$stmt->execute([$_SESSION['user_id']]);
$livestock = $stmt->fetchAll();

// Inventory
$stmt = $db->prepare("SELECT item_id, item_name FROM inventory WHERE user_id = ? ORDER BY item_name");
$stmt->execute([$_SESSION['user_id']]);
$inventory = $stmt->fetchAll();

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid request token";
    } else {
        $transaction_type = $_POST['transaction_type'] ?? '';
        $category = sanitize($_POST['category'] ?? '');
        $amount = floatval($_POST['amount'] ?? 0);
        $transaction_date = $_POST['transaction_date'] ?? date('Y-m-d');
        $payment_method = $_POST['payment_method'] ?? 'cash';
        $reference = sanitize($_POST['reference'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $linked_crop_id = !empty($_POST['linked_crop']) ? (int)$_POST['linked_crop'] : null;
        $linked_livestock_id = !empty($_POST['linked_livestock']) ? (int)$_POST['linked_livestock'] : null;
        $linked_inventory_id = !empty($_POST['linked_inventory']) ? (int)$_POST['linked_inventory'] : null;
        
        // Validate required fields
        if (empty($transaction_type)) {
            $error = "Transaction type is required";
        } elseif (empty($category)) {
            $error = "Category is required";
        } elseif ($amount <= 0) {
            $error = "Amount must be greater than 0";
        } else {
            // Handle receipt upload
            $receipt_filename = null;
            if (isset($_FILES['receipt']) && $_FILES['receipt']['error'] == 0) {
                $upload_dir = APP_ROOT . '/assets/uploads/receipts/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $ext = pathinfo($_FILES['receipt']['name'], PATHINFO_EXTENSION);
                $receipt_filename = 'receipt_' . time() . '_' . uniqid() . '.' . $ext;
                $upload_path = $upload_dir . $receipt_filename;
                
                if (!move_uploaded_file($_FILES['receipt']['tmp_name'], $upload_path)) {
                    $receipt_filename = null;
                }
            }
            
            // Insert into database
            $stmt = $db->prepare("
                INSERT INTO financial_transactions (
                    user_id, transaction_type, category, amount, transaction_date,
                    payment_method, reference, description, receipt_image,
                    linked_crop_id, linked_livestock_id, linked_inventory_id
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            if ($stmt->execute([
                $_SESSION['user_id'],
                $transaction_type,
                $category,
                $amount,
                $transaction_date,
                $payment_method,
                $reference,
                $description,
                $receipt_filename,
                $linked_crop_id,
                $linked_livestock_id,
                $linked_inventory_id
            ])) {
                logActivity($db, $_SESSION['user_id'], 'add', "Added $transaction_type: $category - " . formatCurrency($amount));
                $_SESSION['success'] = "Transaction recorded successfully!";
                header("Location: index.php");
                exit();
            } else {
                $error = "Failed to record transaction. Please try again.";
            }
        }
    }
}

// Income categories
$income_categories = [
    'crop_sales' => 'Crop Sales',
    'livestock_sales' => 'Livestock Sales',
    'milk_sales' => 'Milk Sales',
    'egg_sales' => 'Egg Sales',
    'other_sales' => 'Other Sales',
    'grants' => 'Grants & Subsidies',
    'other_income' => 'Other Income'
];

// Expense categories
$expense_categories = [
    'seeds' => 'Seeds',
    'fertilizer' => 'Fertilizer',
    'pesticides' => 'Pesticides',
    'feed' => 'Animal Feed',
    'veterinary' => 'Veterinary',
    'equipment' => 'Equipment',
    'tools' => 'Tools',
    'labor' => 'Labor',
    'transport' => 'Transport',
    'utilities' => 'Utilities',
    'rent' => 'Rent/Lease',
    'maintenance' => 'Maintenance',
    'insurance' => 'Insurance',
    'other_expense' => 'Other Expense'
];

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
                    <h1><i class="fas fa-plus-circle"></i> Add Transaction</h1>
                    <p>Record income or expense</p>
                </div>
                <div class="header-right">
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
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
                
                <form method="POST" action="" class="transaction-form" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="form-section">
                        <h3>Transaction Details</h3>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="transaction_type">Transaction Type *</label>
                                <select id="transaction_type" name="transaction_type" required onchange="updateCategories()">
                                    <option value="">Select Type</option>
                                    <option value="income">Income</option>
                                    <option value="expense">Expense</option>
                                </select>
                            </div>
                            
                            <div class="form-group half">
                                <label for="category">Category *</label>
                                <select id="category" name="category" required>
                                    <option value="">Select Category</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="amount">Amount (KSh) *</label>
                                <input type="number" 
                                       id="amount" 
                                       name="amount" 
                                       required
                                       step="0.01"
                                       min="0.01"
                                       placeholder="0.00">
                            </div>
                            
                            <div class="form-group half">
                                <label for="transaction_date">Transaction Date *</label>
                                <input type="date" 
                                       id="transaction_date" 
                                       name="transaction_date" 
                                       value="<?php echo date('Y-m-d'); ?>" 
                                       required
                                       max="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="payment_method">Payment Method</label>
                                <select id="payment_method" name="payment_method">
                                    <option value="cash">Cash</option>
                                    <option value="bank">Bank Transfer</option>
                                    <option value="mobile">Mobile Money</option>
                                    <option value="cheque">Cheque</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            
                            <div class="form-group half">
                                <label for="reference">Reference Number</label>
                                <input type="text" 
                                       id="reference" 
                                       name="reference" 
                                       placeholder="e.g., Invoice #, Receipt #">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" 
                                      name="description" 
                                      rows="3" 
                                      placeholder="Brief description of the transaction..."></textarea>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>Link to Farm Activity (Optional)</h3>
                        <p class="section-note">Link this transaction to a specific crop, animal, or inventory item</p>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="linked_crop">Link to Crop</label>
                                <select id="linked_crop" name="linked_crop">
                                    <option value="">None</option>
                                    <?php foreach ($crops as $crop): ?>
                                        <option value="<?php echo $crop['crop_id']; ?>">
                                            <?php echo htmlspecialchars($crop['crop_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group half">
                                <label for="linked_livestock">Link to Animal</label>
                                <select id="linked_livestock" name="linked_livestock">
                                    <option value="">None</option>
                                    <?php foreach ($livestock as $animal): ?>
                                        <option value="<?php echo $animal['animal_id']; ?>">
                                            <?php echo htmlspecialchars($animal['animal_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="linked_inventory">Link to Inventory Item</label>
                            <select id="linked_inventory" name="linked_inventory">
                                <option value="">None</option>
                                <?php foreach ($inventory as $item): ?>
                                    <option value="<?php echo $item['item_id']; ?>">
                                        <?php echo htmlspecialchars($item['item_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>Receipt/Attachment (Optional)</h3>
                        
                        <div class="form-group">
                            <div class="file-upload-area" id="fileUploadArea">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Click to upload receipt or supporting document</p>
                                <small>PDF, JPG, PNG (Max 5MB)</small>
                                <input type="file" id="receipt" name="receipt" accept=".pdf,.jpg,.jpeg,.png" style="display: none;">
                            </div>
                            <div id="filePreview" style="display: none;">
                                <i class="fas fa-file"></i>
                                <span id="fileName"></span>
                                <button type="button" class="remove-file" onclick="removeFile()">&times;</button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            <i class="fas fa-save"></i> Save Transaction
                        </button>
                        <a href="index.php" class="btn btn-outline">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Category data
const incomeCategories = <?php echo json_encode($income_categories); ?>;
const expenseCategories = <?php echo json_encode($expense_categories); ?>;

function updateCategories() {
    const type = document.getElementById('transaction_type').value;
    const categorySelect = document.getElementById('category');
    
    categorySelect.innerHTML = '<option value="">Select Category</option>';
    
    if (type === 'income') {
        for (const [value, label] of Object.entries(incomeCategories)) {
            categorySelect.innerHTML += `<option value="${value}">${label}</option>`;
        }
    } else if (type === 'expense') {
        for (const [value, label] of Object.entries(expenseCategories)) {
            categorySelect.innerHTML += `<option value="${value}">${label}</option>`;
        }
    }
}

// File upload handling
document.getElementById('fileUploadArea').addEventListener('click', function() {
    document.getElementById('receipt').click();
});

document.getElementById('receipt').addEventListener('change', function(e) {
    if (this.files && this.files[0]) {
        const file = this.files[0];
        document.getElementById('fileUploadArea').style.display = 'none';
        document.getElementById('filePreview').style.display = 'flex';
        document.getElementById('fileName').textContent = file.name;
    }
});

function removeFile() {
    document.getElementById('fileUploadArea').style.display = 'block';
    document.getElementById('filePreview').style.display = 'none';
    document.getElementById('receipt').value = '';
}

// Form submission
document.querySelector('form').addEventListener('submit', function(e) {
    const submitBtn = document.getElementById('submitBtn');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    submitBtn.disabled = true;
});
</script>

<style>
.file-upload-area {
    border: 2px dashed #e0e0e0;
    border-radius: 12px;
    padding: 30px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s;
}

.file-upload-area:hover {
    border-color: var(--primary);
    background: #f8f9fa;
}

.file-upload-area i {
    font-size: 3rem;
    color: #999;
    margin-bottom: 10px;
}

.file-upload-area p {
    margin: 0 0 5px;
    color: #333;
    font-weight: 500;
}

.file-upload-area small {
    color: #999;
    font-size: 0.8rem;
}

#filePreview {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
}

#filePreview i {
    font-size: 1.5rem;
    color: var(--primary);
}

#fileName {
    flex: 1;
    color: #333;
}

.remove-file {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #ffebee;
    border: none;
    color: #dc3545;
    font-size: 1.2rem;
    cursor: pointer;
}

.remove-file:hover {
    background: #dc3545;
    color: #fff;
}

.section-note {
    font-size: 0.9rem;
    color: #666;
    margin-bottom: 15px;
}
</style>

<?php include '../includes/footer.php'; ?>
