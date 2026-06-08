<?php
/**
 * Add Inventory Item Page
 * FarmTrack - Add new inventory items with automatic financial tracking
 */

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Add Inventory Item";

// Include configuration
require_once '../config/config.php';

// Include functions for auto transactions
require_once '../includes/functions.php';

$error = '';
$success = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid request token";
    } else {
        // Get and sanitize inputs
        $item_name = sanitize($_POST['item_name'] ?? '');
        $category = $_POST['category'] ?? '';
        $quantity = floatval($_POST['quantity'] ?? 0);
        $unit = sanitize($_POST['unit'] ?? '');
        $unit_price = floatval($_POST['unit_price'] ?? 0);
        $supplier = sanitize($_POST['supplier'] ?? '');
        $supplier_contact = sanitize($_POST['supplier_contact'] ?? '');
        $reorder_level = floatval($_POST['reorder_level'] ?? 0);
        $expiry_date = $_POST['expiry_date'] ?? null;
        $location = sanitize($_POST['location'] ?? '');
        $notes = sanitize($_POST['notes'] ?? '');
        $payment_method = $_POST['payment_method'] ?? 'cash'; // NEW: payment method for financial transaction
        $purchase_date = $_POST['purchase_date'] ?? date('Y-m-d'); // NEW: purchase date for financial transaction
        
        // Validate required fields
        if (empty($item_name)) {
            $error = "Item name is required";
        } elseif (empty($category)) {
            $error = "Category is required";
        } elseif ($quantity < 0) {
            $error = "Quantity cannot be negative";
        } elseif (empty($unit)) {
            $error = "Unit is required";
        } else {
            // Handle image upload
            $image_filename = null;
            if (isset($_FILES['item_image']) && $_FILES['item_image']['error'] == 0) {
                $upload_dir = APP_ROOT . '/assets/uploads/inventory/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $ext = pathinfo($_FILES['item_image']['name'], PATHINFO_EXTENSION);
                $image_filename = 'inv_' . time() . '_' . uniqid() . '.' . $ext;
                $upload_path = $upload_dir . $image_filename;
                
                if (!move_uploaded_file($_FILES['item_image']['tmp_name'], $upload_path)) {
                    $image_filename = null;
                }
            }
            
            // Start transaction
            $db->beginTransaction();
            
            try {
                // Insert into database
                $stmt = $db->prepare("
                    INSERT INTO inventory (
                        user_id, item_name, category, quantity, unit, unit_price,
                        supplier, supplier_contact, reorder_level, expiry_date, 
                        location, notes, image, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                
                $stmt->execute([
                    $_SESSION['user_id'],
                    $item_name,
                    $category,
                    $quantity,
                    $unit,
                    $unit_price ?: null,
                    $supplier,
                    $supplier_contact,
                    $reorder_level ?: null,
                    $expiry_date,
                    $location,
                    $notes,
                    $image_filename
                ]);
                
                $item_id = $db->lastInsertId();
                
                // Create initial transaction if quantity > 0
                if ($quantity > 0) {
                    $total_price = $quantity * $unit_price;
                    $stmt = $db->prepare("
                        INSERT INTO inventory_transactions (
                            item_id, transaction_type, quantity, transaction_date, 
                            unit_price, total_price, notes
                        ) VALUES (?, 'purchase', ?, ?, ?, ?, 'Initial stock')
                    ");
                    $stmt->execute([$item_id, $quantity, $purchase_date, $unit_price, $total_price]);
                }
                
                // =====================================================
                // AUTOMATIC FINANCIAL TRANSACTION
                // =====================================================
                if ($unit_price > 0 && $quantity > 0) {
                    $total_cost = $unit_price * $quantity;
                    
                    // Map inventory category to finance category
                    $finance_category = 'inventory_purchase';
                    switch ($category) {
                        case 'seeds':
                            $finance_category = 'seed_purchase';
                            break;
                        case 'fertilizer':
                            $finance_category = 'fertilizer_purchase';
                            break;
                        case 'pesticide':
                            $finance_category = 'pesticide_purchase';
                            break;
                        case 'feed':
                            $finance_category = 'feed_purchase';
                            break;
                        case 'medicine':
                            $finance_category = 'medicine_purchase';
                            break;
                        case 'equipment':
                        case 'tools':
                            $finance_category = 'equipment_purchase';
                            break;
                    }
                    
                    // Create description
                    $description = "Purchased $quantity $unit of $item_name";
                    if (!empty($supplier)) {
                        $description .= " from $supplier";
                    }
                    
                    // Insert financial transaction
                    $stmt = $db->prepare("
                        INSERT INTO financial_transactions (
                            user_id, transaction_type, category, amount, 
                            transaction_date, payment_method, description, 
                            linked_inventory_id, created_at
                        ) VALUES (?, 'expense', ?, ?, ?, ?, ?, ?, NOW())
                    ");
                    
                    $stmt->execute([
                        $_SESSION['user_id'],
                        $finance_category,
                        $total_cost,
                        $purchase_date,
                        $payment_method,
                        $description,
                        $item_id
                    ]);
                    
                    // Send notification about the financial transaction
                    if (function_exists('sendNotification')) {
                        sendNotification(
                            $db,
                            $_SESSION['user_id'],
                            'Inventory Purchase Recorded',
                            "Added $item_name for " . formatCurrency($total_cost),
                            'success',
                            '../finance/index.php'
                        );
                    }
                }
                
                $db->commit();
                
                logActivity($db, $_SESSION['user_id'], 'add', "Added inventory item: $item_name");
                
                // Set success message with financial info if applicable
                if ($unit_price > 0 && $quantity > 0) {
                    $_SESSION['success'] = "Item added successfully! Expense of " . formatCurrency($total_cost) . " recorded in finance.";
                } else {
                    $_SESSION['success'] = "Item added successfully!";
                }
                
                header("Location: index.php");
                exit();
                
            } catch (Exception $e) {
                $db->rollBack();
                $error = "Failed to add item: " . $e->getMessage();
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
        <?php  ?>
        
        <div class="dashboard-content">
            <!-- Page Header - Simplified (no title, just buttons) -->
            <div class="page-header" style="justify-content: flex-end;">
                <div class="header-right">
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Inventory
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
                
            
                
                <form method="POST" action="" class="inventory-form" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="form-section">
                        <h3><i class="fas fa-info-circle"></i> Basic Information</h3>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="item_name">
                                    <i class="fas fa-box"></i> Item Name *
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-box"></i>
                                    <input type="text" 
                                           id="item_name" 
                                           name="item_name" 
                                           value="<?php echo isset($_POST['item_name']) ? htmlspecialchars($_POST['item_name']) : ''; ?>" 
                                           required
                                           placeholder="e.g., Maize Seeds, DAP Fertilizer">
                                </div>
                            </div>
                            
                            <div class="form-group half">
                                <label for="category">
                                    <i class="fas fa-tag"></i> Category *
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-tag"></i>
                                    <select id="category" name="category" required>
                                        <option value="">Select Category</option>
                                        <option value="seeds" <?php echo (isset($_POST['category']) && $_POST['category'] == 'seeds') ? 'selected' : ''; ?>>Seeds</option>
                                        <option value="fertilizer" <?php echo (isset($_POST['category']) && $_POST['category'] == 'fertilizer') ? 'selected' : ''; ?>>Fertilizer</option>
                                        <option value="pesticide" <?php echo (isset($_POST['category']) && $_POST['category'] == 'pesticide') ? 'selected' : ''; ?>>Pesticide</option>
                                        <option value="feed" <?php echo (isset($_POST['category']) && $_POST['category'] == 'feed') ? 'selected' : ''; ?>>Animal Feed</option>
                                        <option value="medicine" <?php echo (isset($_POST['category']) && $_POST['category'] == 'medicine') ? 'selected' : ''; ?>>Medicine</option>
                                        <option value="equipment" <?php echo (isset($_POST['category']) && $_POST['category'] == 'equipment') ? 'selected' : ''; ?>>Equipment</option>
                                        <option value="tools" <?php echo (isset($_POST['category']) && $_POST['category'] == 'tools') ? 'selected' : ''; ?>>Tools</option>
                                        <option value="other" <?php echo (isset($_POST['category']) && $_POST['category'] == 'other') ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3><i class="fas fa-cubes"></i> Stock Information</h3>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="quantity">
                                    <i class="fas fa-hashtag"></i> Quantity *
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-hashtag"></i>
                                    <input type="number" 
                                           id="quantity" 
                                           name="quantity" 
                                           value="<?php echo isset($_POST['quantity']) ? $_POST['quantity'] : '0'; ?>" 
                                           required
                                           step="0.01"
                                           min="0"
                                           placeholder="0.00"
                                           onchange="calculateTotalPrice()"
                                           onkeyup="calculateTotalPrice()">
                                </div>
                            </div>
                            
                            <div class="form-group half">
                                <label for="unit">
                                    <i class="fas fa-ruler"></i> Unit *
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-ruler"></i>
                                    <select id="unit" name="unit" required>
                                        <option value="">Select Unit</option>
                                        <option value="kg" <?php echo (isset($_POST['unit']) && $_POST['unit'] == 'kg') ? 'selected' : ''; ?>>Kilograms (kg)</option>
                                        <option value="g" <?php echo (isset($_POST['unit']) && $_POST['unit'] == 'g') ? 'selected' : ''; ?>>Grams (g)</option>
                                        <option value="l" <?php echo (isset($_POST['unit']) && $_POST['unit'] == 'l') ? 'selected' : ''; ?>>Liters (L)</option>
                                        <option value="ml" <?php echo (isset($_POST['unit']) && $_POST['unit'] == 'ml') ? 'selected' : ''; ?>>Milliliters (ml)</option>
                                        <option value="pcs" <?php echo (isset($_POST['unit']) && $_POST['unit'] == 'pcs') ? 'selected' : ''; ?>>Pieces</option>
                                        <option value="bags" <?php echo (isset($_POST['unit']) && $_POST['unit'] == 'bags') ? 'selected' : ''; ?>>Bags</option>
                                        <option value="boxes" <?php echo (isset($_POST['unit']) && $_POST['unit'] == 'boxes') ? 'selected' : ''; ?>>Boxes</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="unit_price">
                                    <i class="fas fa-money-bill"></i> Unit Price (KSh)
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-money-bill"></i>
                                    <input type="number" 
                                           id="unit_price" 
                                           name="unit_price" 
                                           value="<?php echo isset($_POST['unit_price']) ? $_POST['unit_price'] : ''; ?>" 
                                           step="0.01"
                                           min="0"
                                           placeholder="0.00"
                                           onchange="calculateTotalPrice()"
                                           onkeyup="calculateTotalPrice()">
                                </div>
                                <small class="form-hint">Price per unit</small>
                            </div>
                            
                            <div class="form-group half">
                                <label for="reorder_level">
                                    <i class="fas fa-exclamation-triangle"></i> Reorder Level
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <input type="number" 
                                           id="reorder_level" 
                                           name="reorder_level" 
                                           value="<?php echo isset($_POST['reorder_level']) ? $_POST['reorder_level'] : ''; ?>" 
                                           step="0.01"
                                           min="0"
                                           placeholder="Minimum quantity before alert">
                                </div>
                                <small class="form-hint">You'll be alerted when stock falls below this level</small>
                            </div>
                        </div>
                        
                        <div class="total-price-box" id="total_price_box" style="display: none;">
                            <i class="fas fa-calculator"></i>
                            <span>Total value: <strong id="total_price">KSh 0.00</strong></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="expiry_date">
                                <i class="fas fa-calendar-times"></i> Expiry Date
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-calendar-times"></i>
                                <input type="date" 
                                       id="expiry_date" 
                                       name="expiry_date" 
                                       value="<?php echo isset($_POST['expiry_date']) ? $_POST['expiry_date'] : ''; ?>"
                                       min="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <small class="form-hint">For perishable items only</small>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3><i class="fas fa-truck"></i> Purchase & Payment Information</h3>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="purchase_date">
                                    <i class="fas fa-calendar-alt"></i> Purchase Date
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-calendar-alt"></i>
                                    <input type="date" 
                                           id="purchase_date" 
                                           name="purchase_date" 
                                           value="<?php echo isset($_POST['purchase_date']) ? $_POST['purchase_date'] : date('Y-m-d'); ?>"
                                           max="<?php echo date('Y-m-d'); ?>">
                                </div>
                                <small class="form-hint">Date of purchase (for financial records)</small>
                            </div>
                            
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
                        
                        <!-- Financial Transaction Preview -->
                        <div class="finance-preview" id="finance_preview" style="display: none;">
                            <i class="fas fa-chart-line"></i>
                            <span>This purchase will be automatically recorded as an expense in your <a href="../finance/index.php">Finance section</a>.</span>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3><i class="fas fa-truck"></i> Supplier Information</h3>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="supplier">
                                    <i class="fas fa-building"></i> Supplier Name
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-building"></i>
                                    <input type="text" 
                                           id="supplier" 
                                           name="supplier" 
                                           value="<?php echo isset($_POST['supplier']) ? htmlspecialchars($_POST['supplier']) : ''; ?>" 
                                           placeholder="e.g., Agrovet, Farm Shop">
                                </div>
                            </div>
                            
                            <div class="form-group half">
                                <label for="supplier_contact">
                                    <i class="fas fa-phone"></i> Supplier Contact
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-phone"></i>
                                    <input type="text" 
                                           id="supplier_contact" 
                                           name="supplier_contact" 
                                           value="<?php echo isset($_POST['supplier_contact']) ? htmlspecialchars($_POST['supplier_contact']) : ''; ?>" 
                                           placeholder="Phone or email">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="location">
                                <i class="fas fa-map-marker-alt"></i> Storage Location
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-map-marker-alt"></i>
                                <input type="text" 
                                       id="location" 
                                       name="location" 
                                       value="<?php echo isset($_POST['location']) ? htmlspecialchars($_POST['location']) : ''; ?>" 
                                       placeholder="e.g., Shelf A, Store Room, Barn">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3><i class="fas fa-pencil-alt"></i> Additional Information</h3>
                        
                        <div class="form-group">
                            <label for="notes">
                                <i class="fas fa-sticky-note"></i> Notes
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-sticky-note"></i>
                                <textarea id="notes" 
                                          name="notes" 
                                          rows="3" 
                                          placeholder="Any additional notes..."><?php echo isset($_POST['notes']) ? htmlspecialchars($_POST['notes']) : ''; ?></textarea>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="item_image">
                                <i class="fas fa-camera"></i> Item Image (Optional)
                            </label>
                            <div class="image-upload-area" id="imageUploadArea">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Click or drag to upload item photo</p>
                                <small>Supports: JPG, PNG (Max 2MB)</small>
                                <input type="file" id="item_image" name="item_image" accept="image/*" style="display: none;">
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
                            <span><strong>Item:</strong> <span id="summary_item">Not entered</span></span>
                            <span><strong>Category:</strong> <span id="summary_category">Not selected</span></span>
                            <span><strong>Quantity:</strong> <span id="summary_qty">0</span> <span id="summary_unit"></span></span>
                            <span><strong>Total Cost:</strong> <span id="summary_cost">KSh 0.00</span></span>
                            <span><strong>Payment:</strong> <span id="summary_payment">Cash</span></span>
                        </div>
                        <div class="summary-note" id="summary_note" style="display: none;">
                            <i class="fas fa-info-circle"></i>
                            <span>This expense will be recorded in your financial records.</span>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-large" id="submitBtn">
                            <i class="fas fa-save"></i> Save Item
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
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h3><i class="fas fa-eye"></i> Confirm Addition</h3>
            <button class="close-modal" onclick="closePreview()">&times;</button>
        </div>
        <div class="modal-body">
            <p>You are about to add:</p>
            <div class="preview-details">
                <div class="preview-row">
                    <strong>Item:</strong> <span id="preview_item"></span>
                </div>
                <div class="preview-row">
                    <strong>Category:</strong> <span id="preview_category"></span>
                </div>
                <div class="preview-row">
                    <strong>Quantity:</strong> <span id="preview_qty"></span> <span id="preview_unit"></span>
                </div>
                <div class="preview-row">
                    <strong>Total Cost:</strong> <span id="preview_cost"></span>
                </div>
                <div class="preview-row">
                    <strong>Payment Method:</strong> <span id="preview_payment"></span>
                </div>
            </div>
            <div class="preview-finance" id="preview_finance" style="display: none;">
                <i class="fas fa-chart-line"></i>
                <span>This will be automatically recorded as an expense in Finance.</span>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closePreview()">Cancel</button>
            <button class="btn btn-primary" onclick="confirmSubmit()">
                <i class="fas fa-check"></i> Confirm
            </button>
        </div>
    </div>
</div>

<script>
// =====================================================
// CALCULATION FUNCTIONS
// =====================================================

function calculateTotalPrice() {
    const quantity = parseFloat(document.getElementById('quantity').value) || 0;
    const price = parseFloat(document.getElementById('unit_price').value) || 0;
    const total = quantity * price;
    const totalBox = document.getElementById('total_price_box');
    const totalSpan = document.getElementById('total_price');
    const financePreview = document.getElementById('finance_preview');
    const summaryNote = document.getElementById('summary_note');
    
    if (price > 0 && quantity > 0) {
        totalSpan.textContent = 'KSh ' + total.toFixed(2);
        totalBox.style.display = 'flex';
        financePreview.style.display = 'flex';
        summaryNote.style.display = 'flex';
    } else {
        totalBox.style.display = 'none';
        financePreview.style.display = 'none';
        summaryNote.style.display = 'none';
    }
    
    updateSummary();
}

function updateSummary() {
    const item = document.getElementById('item_name').value || 'Not entered';
    const category = document.getElementById('category');
    const categoryText = category.options[category.selectedIndex]?.text || 'Not selected';
    const quantity = document.getElementById('quantity').value || '0';
    const unit = document.getElementById('unit');
    const unitText = unit.options[unit.selectedIndex]?.text || '';
    const price = parseFloat(document.getElementById('unit_price').value) || 0;
    const qty = parseFloat(quantity) || 0;
    const total = price * qty;
    const payment = document.getElementById('payment_method');
    const paymentText = payment.options[payment.selectedIndex]?.text || 'Cash';
    
    document.getElementById('summary_item').textContent = item;
    document.getElementById('summary_category').textContent = categoryText;
    document.getElementById('summary_qty').textContent = quantity;
    document.getElementById('summary_unit').textContent = unitText;
    document.getElementById('summary_cost').textContent = 'KSh ' + total.toFixed(2);
    document.getElementById('summary_payment').textContent = paymentText;
    
    // Update unit display in preview
    document.getElementById('preview_unit').textContent = unitText;
}

// =====================================================
// PREVIEW AND CONFIRMATION
// =====================================================

function showPreview() {
    const item = document.getElementById('item_name').value;
    const category = document.getElementById('category');
    const categoryText = category.options[category.selectedIndex]?.text || 'Not selected';
    const quantity = document.getElementById('quantity').value || '0';
    const unit = document.getElementById('unit');
    const unitText = unit.options[unit.selectedIndex]?.text || '';
    const price = parseFloat(document.getElementById('unit_price').value) || 0;
    const qty = parseFloat(quantity) || 0;
    const total = price * qty;
    const payment = document.getElementById('payment_method');
    const paymentText = payment.options[payment.selectedIndex]?.text || 'Cash';
    
    if (!item) {
        showNotification('Please enter item name', 'error');
        return false;
    }
    
    if (!category.value) {
        showNotification('Please select category', 'error');
        return false;
    }
    
    if (qty <= 0) {
        showNotification('Quantity must be greater than 0', 'error');
        return false;
    }
    
    document.getElementById('preview_item').textContent = item;
    document.getElementById('preview_category').textContent = categoryText;
    document.getElementById('preview_qty').textContent = quantity;
    document.getElementById('preview_cost').textContent = 'KSh ' + total.toFixed(2);
    document.getElementById('preview_payment').textContent = paymentText;
    
    if (price > 0) {
        document.getElementById('preview_finance').style.display = 'flex';
    } else {
        document.getElementById('preview_finance').style.display = 'none';
    }
    
    document.getElementById('previewModal').style.display = 'flex';
    return true;
}

function closePreview() {
    document.getElementById('previewModal').style.display = 'none';
}

function confirmSubmit() {
    closePreview();
    document.getElementById('submitBtn').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    document.getElementById('submitBtn').disabled = true;
    document.querySelector('form').submit();
}

// =====================================================
// IMAGE UPLOAD
// =====================================================
document.getElementById('imageUploadArea').addEventListener('click', function() {
    document.getElementById('item_image').click();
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

document.getElementById('item_image').addEventListener('change', function(e) {
    if (this.files && this.files[0]) {
        handleImageUpload(this.files[0]);
    }
});

function handleImageUpload(file) {
    if (file.size > 2 * 1024 * 1024) {
        showNotification('File too large! Maximum size is 2MB.', 'error');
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
    document.getElementById('item_image').value = '';
}

// =====================================================
// FORM VALIDATION
// =====================================================
document.querySelector('form').addEventListener('submit', function(e) {
    e.preventDefault(); // Prevent immediate submission
    
    // Show preview instead of direct submission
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
    // Add event listeners for real-time updates
    document.getElementById('item_name').addEventListener('input', updateSummary);
    document.getElementById('category').addEventListener('change', updateSummary);
    document.getElementById('quantity').addEventListener('input', updateSummary);
    document.getElementById('unit').addEventListener('change', updateSummary);
    document.getElementById('unit_price').addEventListener('input', calculateTotalPrice);
    document.getElementById('payment_method').addEventListener('change', updateSummary);
    
    // Initial update
    updateSummary();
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
   INVENTORY ADD PAGE STYLES
===================================================== */

.form-container {
    background: #fff;
    border-radius: 12px;
    padding: 30px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    max-width: 1000px;
    margin: 0 auto;
}

.info-card {
    background: linear-gradient(135deg, #f5f7fa 0%, #e9ecef 100%);
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 25px;
    border-left: 5px solid #2E7D32;
}

.info-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 10px;
}

.info-header i {
    font-size: 1.8rem;
    color: #2E7D32;
}

.info-header h3 {
    margin: 0;
    color: #333;
}

.info-content {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px;
    background: rgba(46,125,50,0.1);
    border-radius: 6px;
    color: #2E7D32;
}

.info-content i {
    font-size: 1.2rem;
}

.info-content a {
    color: #2E7D32;
    font-weight: 600;
    text-decoration: none;
}

.info-content a:hover {
    text-decoration: underline;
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
    margin-bottom: 15px;
}

.form-group.half {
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

.form-hint {
    display: block;
    margin-top: 5px;
    font-size: 0.8rem;
    color: #666;
    font-style: italic;
}

.form-hint i {
    color: #2E7D32;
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
    border-left: 3px solid #2E7D32;
}

.total-price-box i {
    font-size: 1.3rem;
}

.total-price-box strong {
    font-size: 1.2rem;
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
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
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
    border-radius: 8px;
    padding: 30px 20px;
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
    font-size: 2.5rem;
    color: #999;
    margin-bottom: 10px;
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

/* Modal Styles */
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
    max-width: 500px;
    animation: modalSlideIn 0.3s ease;
}

@keyframes modalSlideIn {
    from {
        transform: translateY(-50px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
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
    color: #333;
}

.close-modal {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: #999;
    transition: color 0.3s;
}

.close-modal:hover {
    color: #333;
}

.modal-body {
    padding: 20px;
}

.preview-details {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 15px;
    margin: 15px 0;
}

.preview-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid #e0e0e0;
}

.preview-row:last-child {
    border-bottom: none;
}

.preview-finance {
    margin-top: 15px;
    padding: 12px;
    background: #e3f2fd;
    border-radius: 6px;
    display: flex;
    align-items: center;
    gap: 8px;
    color: #1976d2;
}

.modal-footer {
    padding: 20px;
    border-top: 1px solid #e0e0e0;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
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

.btn-primary:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(46,125,50,0.4);
}

.btn-primary:disabled {
    opacity: 0.7;
    cursor: not-allowed;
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
    animation: slideIn 0.3s ease;
}

.alert-error {
    background: #ffebee;
    color: #c62828;
    border-left: 4px solid #c62828;
}

.alert-success {
    background: #e8f5e9;
    color: #2e7d32;
    border-left: 4px solid #2e7d32;
}

@keyframes slideIn {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}

/* Responsive */
@media (max-width: 768px) {
    .form-row {
        flex-direction: column;
        gap: 0;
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
    
    .modal-footer {
        flex-direction: column;
    }
    
    .modal-footer .btn {
        width: 100%;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
