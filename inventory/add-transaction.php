 <?php
/**
 * Add Inventory Transaction
 * FarmTrack - Record stock movements
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Add Transaction";

require_once '../config/config.php';

$item_id = isset($_GET['item']) ? (int)$_GET['item'] : 0;

if (!$item_id) {
    $_SESSION['error'] = "Invalid item ID";
    header("Location: index.php");
    exit();
}

// Get item details
$stmt = $db->prepare("SELECT * FROM inventory WHERE item_id = ? AND user_id = ?");
$stmt->execute([$item_id, $_SESSION['user_id']]);
$item = $stmt->fetch();

if (!$item) {
    $_SESSION['error'] = "Item not found";
    header("Location: index.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid request token";
    } else {
        $transaction_type = $_POST['transaction_type'] ?? '';
        $quantity = floatval($_POST['quantity'] ?? 0);
        $transaction_date = $_POST['transaction_date'] ?? date('Y-m-d');
        $unit_price = floatval($_POST['unit_price'] ?? 0);
        $reference = sanitize($_POST['reference'] ?? '');
        $notes = sanitize($_POST['notes'] ?? '');
        
        if (empty($transaction_type)) {
            $error = "Transaction type is required";
        } elseif ($quantity <= 0) {
            $error = "Quantity must be greater than 0";
        } elseif ($transaction_type != 'purchase' && $quantity > $item['quantity']) {
            $error = "Insufficient stock. Available: " . formatNumber($item['quantity']) . " " . $item['unit'];
        } else {
            // Calculate total price
            $total_price = $quantity * $unit_price;
            
            // Start transaction
            $db->beginTransaction();
            
            try {
                // Insert transaction record
                $stmt = $db->prepare("
                    INSERT INTO inventory_transactions (
                        item_id, transaction_type, quantity, transaction_date, 
                        unit_price, total_price, reference, notes, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                
                $stmt->execute([
                    $item_id,
                    $transaction_type,
                    $quantity,
                    $transaction_date,
                    $unit_price ?: null,
                    $total_price ?: null,
                    $reference,
                    $notes
                ]);
                
                // Update inventory quantity
                if ($transaction_type == 'purchase' || $transaction_type == 'return') {
                    $new_quantity = $item['quantity'] + $quantity;
                } else {
                    $new_quantity = $item['quantity'] - $quantity;
                }
                
                $stmt = $db->prepare("UPDATE inventory SET quantity = ? WHERE item_id = ?");
                $stmt->execute([$new_quantity, $item_id]);
                
                $db->commit();
                
                logActivity($db, $_SESSION['user_id'], 'add', "Added inventory transaction for {$item['item_name']}");
                $_SESSION['success'] = "Transaction recorded successfully";
                header("Location: view.php?id=$item_id");
                exit();
                
            } catch (Exception $e) {
                $db->rollBack();
                $error = "Failed to record transaction. Please try again.";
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
                    <h1><i class="fas fa-exchange-alt"></i> Add Transaction</h1>
                    <p><?php echo htmlspecialchars($item['item_name']); ?> - Current stock: <?php echo formatNumber($item['quantity']); ?> <?php echo $item['unit']; ?></p>
                </div>
                <div class="header-right">
                    <a href="view.php?id=<?php echo $item_id; ?>" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Item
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
                
                <form method="POST" action="" class="transaction-form" id="transactionForm">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="form-section">
                        <h3>Transaction Details</h3>
                        
                        <div class="form-group">
                            <label for="transaction_type">Transaction Type *</label>
                            <select id="transaction_type" name="transaction_type" required onchange="updateForm()">
                                <option value="">Select Type</option>
                                <option value="purchase">Purchase (Add Stock)</option>
                                <option value="usage">Usage (Used on Farm)</option>
                                <option value="sale">Sale (Sold)</option>
                                <option value="loss">Loss (Damaged/Expired)</option>
                                <option value="return">Return (To Supplier)</option>
                            </select>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="quantity">Quantity *</label>
                                <div class="quantity-input">
                                    <input type="number" 
                                           id="quantity" 
                                           name="quantity" 
                                           required
                                           step="0.01"
                                           min="0.01"
                                           placeholder="0.00"
                                           onchange="calculateTotal()"
                                           onkeyup="calculateTotal()">
                                    <span class="unit-label"><?php echo $item['unit']; ?></span>
                                </div>
                                <small class="stock-hint" id="stockHint"></small>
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
                                <label for="unit_price">Unit Price (KSh)</label>
                                <input type="number" 
                                       id="unit_price" 
                                       name="unit_price" 
                                       step="0.01"
                                       min="0"
                                       value="<?php echo $item['unit_price']; ?>"
                                       placeholder="0.00"
                                       onchange="calculateTotal()"
                                       onkeyup="calculateTotal()">
                            </div>
                            
                            <div class="form-group half">
                                <label for="total_price">Total Price</label>
                                <input type="text" 
                                       id="total_price" 
                                       class="readonly-field" 
                                       readonly
                                       placeholder="Will calculate automatically">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="reference">Reference Number</label>
                            <input type="text" 
                                   id="reference" 
                                   name="reference" 
                                   placeholder="e.g., Invoice #, Receipt #">
                        </div>
                        
                        <div class="form-group">
                            <label for="notes">Notes</label>
                            <textarea id="notes" 
                                      name="notes" 
                                      rows="3" 
                                      placeholder="Additional notes about this transaction..."></textarea>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            <i class="fas fa-save"></i> Record Transaction
                        </button>
                        <a href="view.php?id=<?php echo $item_id; ?>" class="btn btn-outline">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function updateForm() {
    const type = document.getElementById('transaction_type').value;
    const stockHint = document.getElementById('stockHint');
    const currentStock = <?php echo $item['quantity']; ?>;
    const unit = '<?php echo $item['unit']; ?>';
    
    if (type === 'purchase' || type === 'return') {
        stockHint.innerHTML = 'Adding to stock. No limit.';
        stockHint.style.color = '#28a745';
    } else {
        stockHint.innerHTML = `Maximum available: ${currentStock} ${unit}`;
        stockHint.style.color = '#dc3545';
        
        // Set max attribute for quantity input
        document.getElementById('quantity').max = currentStock;
    }
}

function calculateTotal() {
    const quantity = parseFloat(document.getElementById('quantity').value) || 0;
    const unitPrice = parseFloat(document.getElementById('unit_price').value) || 0;
    const total = quantity * unitPrice;
    
    if (total > 0) {
        document.getElementById('total_price').value = 'KSh ' + total.toFixed(2);
    } else {
        document.getElementById('total_price').value = '';
    }
}

// Form validation
document.getElementById('transactionForm').addEventListener('submit', function(e) {
    const type = document.getElementById('transaction_type').value;
    const quantity = parseFloat(document.getElementById('quantity').value);
    const currentStock = <?php echo $item['quantity']; ?>;
    const submitBtn = document.getElementById('submitBtn');
    
    if (type !== 'purchase' && type !== 'return' && quantity > currentStock) {
        e.preventDefault();
        alert(`Insufficient stock! Only ${currentStock} <?php echo $item['unit']; ?> available.`);
        return;
    }
    
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Recording...';
    submitBtn.disabled = true;
});

// Initialize on page load
updateForm();
</script>

<style>
.quantity-input {
    display: flex;
    align-items: center;
    gap: 10px;
}

.quantity-input input {
    flex: 1;
}

.unit-label {
    padding: 0 10px;
    background: #f0f0f0;
    border-radius: 4px;
    line-height: 45px;
    font-weight: 500;
    color: #666;
}

.stock-hint {
    display: block;
    margin-top: 5px;
    font-size: 0.85rem;
}

.readonly-field {
    background: #f8f9fa;
    cursor: not-allowed;
}
</style>

<?php include '../includes/footer.php'; ?>
