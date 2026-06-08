 <?php
/**
 * Delete Animal Handler
 * FarmTrack - Delete animal and related records
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/config.php';

$animal_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$animal_id) {
    $_SESSION['error'] = "Invalid animal ID";
    header("Location: index.php");
    exit();
}

// Verify animal belongs to user
$stmt = $db->prepare("SELECT tag_number FROM livestock WHERE animal_id = ? AND user_id = ?");
$stmt->execute([$animal_id, $_SESSION['user_id']]);
$animal = $stmt->fetch();

if (!$animal) {
    $_SESSION['error'] = "Animal not found";
    header("Location: index.php");
    exit();
}

// Start transaction
$db->beginTransaction();

try {
    // Delete health records
    $stmt = $db->prepare("DELETE FROM health_records WHERE animal_id = ?");
    $stmt->execute([$animal_id]);
    
    // Delete related tasks
    $stmt = $db->prepare("DELETE FROM tasks WHERE reference_id = ? AND category = 'livestock'");
    $stmt->execute([$animal_id]);
    
    // Delete animal
    $stmt = $db->prepare("DELETE FROM livestock WHERE animal_id = ? AND user_id = ?");
    $stmt->execute([$animal_id, $_SESSION['user_id']]);
    
    $db->commit();
    
    logActivity($db, $_SESSION['user_id'], 'delete', "Deleted animal: {$animal['tag_number']}");
    $_SESSION['success'] = "Animal deleted successfully";
    
} catch (Exception $e) {
    $db->rollBack();
    $_SESSION['error'] = "Failed to delete animal";
}

header("Location: index.php");
exit();
?>
