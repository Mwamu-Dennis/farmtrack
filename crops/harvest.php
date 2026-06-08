 <?php
/**
 * Record Harvest Page
 * FarmTrack - Record crop harvest
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Record Harvest";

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

if ($crop['status'] == 'harvested') {
    $_SESSION['error'] = "This crop has already been harvested";
    header("Location: view.php?id=$crop_id");
    exit();
}

$error = '';
$success = '';

// Process harvest form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid request token";
    } else {
        $harvest_date = $_POST['harvest_date'] ?? date('Y-m-d');
        $actual_yield = floatval($_POST['actual_yield'] ?? 0);
        $quality = $_POST['quality'] ?? 'good';
        $price_per_kg = floatval($_POST['price_per_kg'] ?? 0);
        $buyer = sanitize($_POST['buyer'] ?? '');
        $notes = sanitize($_POST['notes'] ?? '');
        
        if ($actual_yield <= 0) {
            $error = "Please enter the actual yield";
        } else {
            // Start transaction
            $db->beginTransaction();
            
            try {
                // Update crop
                $stmt = $db->prepare("
                    UPDATE crops SET 
                        status = 'harvested',
                        harvest_date = ?,
                        actual_yield = ?
                    WHERE crop_id = ? AND user_id = ?
                ");
                $stmt->execute([$harvest_date, $actual_yield, $crop_id, $_SESSION['user_id']]);
                
                // Add financial transaction if sold
                if ($price_per_kg > 0 && $buyer) {
                    $total_amount = $actual_yield * $price_per_kg;
                    $stmt = $db->prepare("
                        INSERT INTO financial_transactions 
                        (user_id, transaction_type, category, amount, transaction_date, description, reference)
                        VALUES (?, 'income', 'crop_sales', ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $_SESSION['user_id'],
                        $total_amount,
                        $harvest_date,
                        "Harvest sale: {$crop['crop_name']} - $actual_yield kg @ KSh $price_per_kg/kg",
                        "Crop ID: $crop_id"
                    ]);
                }
                
                // Add to inventory
                if ($actual_yield > 0) {
                    $stmt = $db->prepare("
                        INSERT INTO inventory_transactions 
                        (item_id, transaction_type, quantity, transaction_date, notes)
                        VALUES (?, 'purchase', ?, ?, ?)
                    ");
                    // You might want to link to an existing inventory item or create one
                }
                
                // Complete tasks related to harvest
                $stmt = $db->prepare("
                    UPDATE tasks 
                    SET status = 'completed', completed_date = NOW()
                    WHERE reference_id = ? AND category = 'crop' AND task_title LIKE '%harvest%'
                ");
                $stmt->execute([$crop_id]);
                
                $db->commit();
                
                logActivity($db, $_SESSION['user_id'], 'harvest', "Harvested {$crop['crop_name']}: $actual_yield kg");
                $_SESSION['success'] = "Harvest recorded successfully!";
                header("Location: view.php?id=$crop_id");
                exit();
                
            } catch (Exception $e) {
                $db->rollBack();
                $error = "Failed to record harvest. Please try again.";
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
                    <h1><i class="fas fa-tractor"></i> Record Harvest</h1>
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
                
                <!-- Harvest Summary -->
                <div class="harvest-summary">
                    <h3>Harvest Summary</h3>
                    <div class="summary-grid">
                        <div class="summary-item">
                            <span class="label">Crop:</span>
                            <span class="value"><?php echo $crop['crop_name'] . ($crop['variety'] ? " ({$crop['variety']})" : ''); ?></span>
                        </div>
                        <div class="summary-item">
                            <span class="label">Field Size:</span>
                            <span class="value"><?php echo $crop['field_size'] . ' ' . $crop['field_unit']; ?></span>
                        </div>
                        <div class="summary-item">
                            <span class="label">Planting Date:</span>
                            <span class="value"><?php echo formatDate($crop['planting_date']); ?></span>
                        </div>
                        <div class="summary-item">
                            <span class="label">Expected Yield:</span>
                            <span class="value"><?php echo formatNumber($crop['expected_yield'] ?? 0); ?> kg</span>
                        </div>
                        <div class="summary-item">
                            <span class="label">Growing Days:</span>
                            <span class="value">
                                <?php 
                                $planting = new DateTime($crop['planting_date']);
                                $today = new DateTime();
                                echo $planting->diff($today)->days . ' days';
                                ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <form method="POST" action="" class="harvest-form" id="harvestForm">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="form-section">
                        <h3>Harvest Details</h3>
                        
                        <div class="form-group">
                            <label for="harvest_date">Harvest Date *</label>
                            <input type="date" 
                                   id="harvest_date" 
                                   name="harvest_date" 
                                   value="<?php echo date('Y-m-d'); ?>" 
                                   required
                                   max="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="actual_yield">Actual Yield (kg) *</label>
                            <input type="number" 
                                   id="actual_yield" 
                                   name="actual_yield" 
                                   value="<?php echo $crop['expected_yield'] ?? ''; ?>" 
                                   required
                                   step="0.01"
                                   min="0.01"
                                   placeholder="Enter total harvest weight">
                            <small class="form-text">Total weight of harvested produce in kilograms</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="quality">Quality Grade</label>
                            <select id="quality" name="quality">
                                <option value="excellent">Excellent</option>
                                <option value="good" selected>Good</option>
                                <option value="average">Average</option>
                                <option value="poor">Poor</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>Sale Information (Optional)</h3>
                        <p class="section-note">Fill this if you sold the harvest immediately</p>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="price_per_kg">Price per kg (KSh)</label>
                                <input type="number" 
                                       id="price_per_kg" 
                                       name="price_per_kg" 
                                       step="0.01"
                                       min="0"
                                       placeholder="e.g., 50.00"
                                       onchange="calculateTotal()"
                                       onkeyup="calculateTotal()">
                            </div>
                            
                            <div class="form-group half">
                                <label for="buyer">Buyer Name</label>
                                <input type="text" 
                                       id="buyer" 
                                       name="buyer" 
                                       placeholder="e.g., Local Market, Cooperative">
                            </div>
                        </div>
                        
                        <div class="total-amount" id="totalAmount" style="display: none;">
                            <strong>Total Amount:</strong> KSh <span id="totalValue">0.00</span>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>Additional Notes</h3>
                        
                        <div class="form-group">
                            <textarea id="notes" name="notes" rows="4" 
                                      placeholder="Any observations about the harvest..."></textarea>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-success" id="submitBtn">
                            <i class="fas fa-check-circle"></i> Record Harvest
                        </button>
                        <a href="view.php?id=<?php echo $crop_id; ?>" class="btn btn-outline">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function calculateTotal() {
    const yield_ = parseFloat(document.getElementById('actual_yield').value) || 0;
    const price = parseFloat(document.getElementById('price_per_kg').value) || 0;
    
    if (yield_ > 0 && price > 0) {
        const total = yield_ * price;
        document.getElementById('totalValue').textContent = total.toFixed(2);
        document.getElementById('totalAmount').style.display = 'block';
    } else {
        document.getElementById('totalAmount').style.display = 'none';
    }
}

document.getElementById('harvestForm').addEventListener('submit', function(e) {
    const yield_ = document.getElementById('actual_yield').value;
    const submitBtn = document.getElementById('submitBtn');
    
    if (yield_ <= 0) {
        e.preventDefault();
        alert('Please enter the actual yield');
        return;
    }
    
    if (!confirm('Are you sure you want to record this harvest? This will mark the crop as harvested.')) {
        e.preventDefault();
        return;
    }
    
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Recording...';
    submitBtn.disabled = true;
});

// Auto-calculate when yield changes
document.getElementById('actual_yield').addEventListener('input', calculateTotal);
</script>

<style>
.harvest-summary {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 25px;
}

.harvest-summary h3 {
    margin-bottom: 15px;
    font-size: 1.1rem;
    color: #333;
}

.summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
}

.summary-item {
    display: flex;
    flex-direction: column;
}

.summary-item .label {
    font-size: 0.85rem;
    color: #666;
    margin-bottom: 3px;
}

.summary-item .value {
    font-size: 1.1rem;
    font-weight: 600;
    color: #333;
}

.section-note {
    font-size: 0.9rem;
    color: #666;
    margin-bottom: 15px;
}

.total-amount {
    background: #e8f5e9;
    border-radius: 8px;
    padding: 15px;
    margin-top: 15px;
    text-align: center;
    font-size: 1.2rem;
}

.total-amount span {
    color: #2e7d32;
    font-size: 1.4rem;
    font-weight: 700;
}

.btn-success {
    background: #28a745;
    color: #fff;
}

.btn-success:hover {
    background: #218838;
}
</style>

<?php include '../includes/footer.php'; ?>
