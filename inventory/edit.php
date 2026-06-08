 <?php
/**
 * Edit Inventory Item
 * FarmTrack - Edit existing inventory item
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Edit Inventory Item";

require_once '../config/config.php';

$item_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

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
        $item_name = sanitize($_POST['item_name'] ?? '');
        $category = $_POST['category'] ?? '';
        $unit = sanitize($_POST['unit'] ?? '');
        $unit_price = floatval($_POST['unit_price'] ?? 0);
        $supplier = sanitize($_POST['supplier'] ?? '');
        $supplier_contact = sanitize($_POST['supplier_contact'] ?? '');
        $reorder_level = floatval($_POST['reorder_level'] ?? 0);
        $expiry_date = $_POST['expiry_date'] ?? null;
        $location = sanitize($_POST['location'] ?? '');
        $notes = sanitize($_POST['notes'] ?? '');
        
        if (empty($item_name)) {
            $error = "Item name is required";
        } elseif (empty($category)) {
            $error = "Category is required";
        } elseif (empty($unit)) {
            $error = "Unit is required";
        } else {
            $stmt = $db->prepare("
                UPDATE inventory SET 
                    item_name = ?, category = ?, unit = ?, unit_price = ?,
                    supplier = ?, supplier_contact = ?, reorder_level = ?,
                    expiry_date = ?, location = ?, notes = ?
                WHERE item_id = ? AND user_id = ?
            ");
            
            if ($stmt->execute([
                $item_name, $category, $unit, $unit_price ?: null,
                $supplier, $supplier_contact, $reorder_level ?: null,
                $expiry_date, $location, $notes,
                $item_id, $_SESSION['user_id']
            ])) {
                logActivity($db, $_SESSION['user_id'], 'edit', "Updated inventory item: $item_name");
                $_SESSION['success'] = "Item updated successfully";
                header("Location: view.php?id=$item_id");
                exit();
            } else {
                $error = "Failed to update item";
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
                    <h1><i class="fas fa-edit"></i> Edit Inventory Item</h1>
                    <p><?php echo htmlspecialchars($item['item_name']); ?></p>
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
                
                <form method="POST" action="" class="inventory-form">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="form-row">
                        <div class="form-group half">
                            <label for="item_name">Item Name *</label>
                            <input type="text" 
                                   id="item_name" 
                                   name="item_name" 
                                   value="<?php echo $item['item_name']; ?>" 
                                   required>
                        </div>
                        
                        <div class="form-group half">
                            <label for="category">Category *</label>
                            <select id="category" name="category" required>
                                <option value="seeds" <?php echo $item['category'] == 'seeds' ? 'selected' : ''; ?>>Seeds</option>
                                <option value="fertilizer" <?php echo $item['category'] == 'fertilizer' ? 'selected' : ''; ?>>Fertilizer</option>
                                <option value="pesticide" <?php echo $item['category'] == 'pesticide' ? 'selected' : ''; ?>>Pesticide</option>
                                <option value="feed" <?php echo $item['category'] == 'feed' ? 'selected' : ''; ?>>Animal Feed</option>
                                <option value="medicine" <?php echo $item['category'] == 'medicine' ? 'selected' : ''; ?>>Medicine</option>
                                <option value="equipment" <?php echo $item['category'] == 'equipment' ? 'selected' : ''; ?>>Equipment</option>
                                <option value="tools" <?php echo $item['category'] == 'tools' ? 'selected' : ''; ?>>Tools</option>
                                <option value="other" <?php echo $item['category'] == 'other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group half">
                            <label for="unit">Unit *</label>
                            <select id="unit" name="unit" required>
                                <option value="kg" <?php echo $item['unit'] == 'kg' ? 'selected' : ''; ?>>Kilograms (kg)</option>
                                <option value="g" <?php echo $item['unit'] == 'g' ? 'selected' : ''; ?>>Grams (g)</option>
                                <option value="l" <?php echo $item['unit'] == 'l' ? 'selected' : ''; ?>>Liters (L)</option>
                                <option value="ml" <?php echo $item['unit'] == 'ml' ? 'selected' : ''; ?>>Milliliters (ml)</option>
                                <option value="pcs" <?php echo $item['unit'] == 'pcs' ? 'selected' : ''; ?>>Pieces</option>
                                <option value="bags" <?php echo $item['unit'] == 'bags' ? 'selected' : ''; ?>>Bags</option>
                                <option value="boxes" <?php echo $item['unit'] == 'boxes' ? 'selected' : ''; ?>>Boxes</option>
                            </select>
                        </div>
                        
                        <div class="form-group half">
                            <label for="unit_price">Unit Price (KSh)</label>
                            <input type="number" 
                                   id="unit_price" 
                                   name="unit_price" 
                                   value="<?php echo $item['unit_price']; ?>" 
                                   step="0.01"
                                   min="0">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group half">
                            <label for="reorder_level">Reorder Level</label>
                            <input type="number" 
                                   id="reorder_level" 
                                   name="reorder_level" 
                                   value="<?php echo $item['reorder_level']; ?>" 
                                   step="0.01"
                                   min="0">
                        </div>
                        
                        <div class="form-group half">
                            <label for="expiry_date">Expiry Date</label>
                            <input type="date" 
                                   id="expiry_date" 
                                   name="expiry_date" 
                                   value="<?php echo $item['expiry_date']; ?>"
                                   min="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group half">
                            <label for="supplier">Supplier Name</label>
                            <input type="text" 
                                   id="supplier" 
                                   name="supplier" 
                                   value="<?php echo $item['supplier']; ?>">
                        </div>
                        
                        <div class="form-group half">
                            <label for="supplier_contact">Supplier Contact</label>
                            <input type="text" 
                                   id="supplier_contact" 
                                   name="supplier_contact" 
                                   value="<?php echo $item['supplier_contact']; ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="location">Storage Location</label>
                        <input type="text" 
                               id="location" 
                               name="location" 
                               value="<?php echo $item['location']; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes" rows="4"><?php echo $item['notes']; ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Item
                        </button>
                        <a href="view.php?id=<?php echo $item_id; ?>" class="btn btn-outline">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
