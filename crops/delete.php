 <?php
/**
 * Delete Crop Handler
 * FarmTrack - Delete crop and related data
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/config.php';

$crop_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$crop_id) {
    $_SESSION['error'] = "Invalid crop ID";
    header("Location: index.php");
    exit();
}

// Verify crop belongs to user
$stmt = $db->prepare("SELECT crop_name FROM crops WHERE crop_id = ? AND user_id = ?");
$stmt->execute([$crop_id, $_SESSION['user_id']]);
$crop = $stmt->fetch();

if (!$crop) {
    $_SESSION['error'] = "Crop not found";
    header("Location: index.php");
    exit();
}

// Start transaction
$db->beginTransaction();

try {
    // Delete related tasks
    $stmt = $db->prepare("DELETE FROM tasks WHERE reference_id = ? AND category = 'crop'");
    $stmt->execute([$crop_id]);
    
    // Delete crop
    $stmt = $db->prepare("DELETE FROM crops WHERE crop_id = ? AND user_id = ?");
    $stmt->execute([$crop_id, $_SESSION['user_id']]);
    
    $db->commit();
    
    logActivity($db, $_SESSION['user_id'], 'delete', "Deleted crop: {$crop['crop_name']}");
    $_SESSION['success'] = "Crop deleted successfully";
    
} catch (Exception $e) {
    $db->rollBack();
    $_SESSION['error'] = "Failed to delete crop";
}

header("Location: index.php");
exit();
?>
