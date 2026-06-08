 <?php
/**
 * Delete Inventory Handler
 * FarmTrack - Delete inventory item and related transactions
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/config.php';

$item_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$item_id) {
    $_SESSION['error'] = "Invalid item ID";
    header("Location: index.php");
    exit();
}

// Verify item belongs to user
$stmt = $db->prepare("SELECT item_name FROM inventory WHERE item_id = ? AND user_id = ?");
$stmt->execute([$item_id, $_SESSION['user_id']]);
$item = $stmt->fetch();

if (!$item) {
    $_SESSION['error'] = "Item not found";
    header("Location: index.php");
    exit();
}

// Start transaction
$db->beginTransaction();

try {
    // Delete transactions first (foreign key constraint)
    $stmt = $db->prepare("DELETE FROM inventory_transactions WHERE item_id = ?");
    $stmt->execute([$item_id]);
    
    // Delete item
    $stmt = $db->prepare("DELETE FROM inventory WHERE item_id = ? AND user_id = ?");
    $stmt->execute([$item_id, $_SESSION['user_id']]);
    
    $db->commit();
    
    logActivity($db, $_SESSION['user_id'], 'delete', "Deleted inventory item: {$item['item_name']}");
    $_SESSION['success'] = "Item deleted successfully";
    
} catch (Exception $e) {
    $db->rollBack();
    $_SESSION['error'] = "Failed to delete item";
}

header("Location: index.php");
exit();
?>
