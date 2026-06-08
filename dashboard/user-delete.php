<?php
/**
 * Delete User Handler
 * FarmTrack - Permanently delete user and all associated data
 */

session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Include configuration
require_once '../config/config.php';

// Check if user ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "No user ID provided";
    header("Location: users.php");
    exit();
}

$user_id = (int)$_GET['id'];

// Prevent admin from deleting themselves
if ($user_id == $_SESSION['user_id']) {
    $_SESSION['error'] = "You cannot delete your own account";
    header("Location: users.php");
    exit();
}

// Get user details for logging and confirmation message
$stmt = $db->prepare("SELECT full_name, email, role FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION['error'] = "User not found";
    header("Location: users.php");
    exit();
}

// Start transaction
$db->beginTransaction();

try {
    // Log the deletion action first (before user is deleted)
    logActivity($db, $_SESSION['user_id'], 'delete', "Deleted user: {$user['full_name']} ({$user['email']}) - Role: {$user['role']}");
    
    // 1. Delete notifications
    $stmt = $db->prepare("DELETE FROM notifications WHERE user_id = ?");
    $stmt->execute([$user_id]);
    
    // 2. Delete activity logs
    $stmt = $db->prepare("DELETE FROM activity_logs WHERE user_id = ?");
    $stmt->execute([$user_id]);
    
    // 3. Delete disease detections
    $stmt = $db->prepare("DELETE FROM disease_detections WHERE user_id = ?");
    $stmt->execute([$user_id]);
    
    // 4. Delete financial transactions
    $stmt = $db->prepare("DELETE FROM financial_transactions WHERE user_id = ?");
    $stmt->execute([$user_id]);
    
    // 5. Delete inventory transactions (via inventory items)
    $stmt = $db->prepare("
        DELETE FROM inventory_transactions 
        WHERE item_id IN (SELECT item_id FROM inventory WHERE user_id = ?)
    ");
    $stmt->execute([$user_id]);
    
    // 6. Delete inventory items
    $stmt = $db->prepare("DELETE FROM inventory WHERE user_id = ?");
    $stmt->execute([$user_id]);
    
    // 7. Delete health records (via livestock)
    $stmt = $db->prepare("
        DELETE FROM health_records 
        WHERE animal_id IN (SELECT animal_id FROM livestock WHERE user_id = ?)
    ");
    $stmt->execute([$user_id]);
    
    // 8. Delete livestock
    $stmt = $db->prepare("DELETE FROM livestock WHERE user_id = ?");
    $stmt->execute([$user_id]);
    
    // 9. Delete crops
    $stmt = $db->prepare("DELETE FROM crops WHERE user_id = ?");
    $stmt->execute([$user_id]);
    
    // 10. Delete tasks (both created and assigned)
    $stmt = $db->prepare("DELETE FROM tasks WHERE user_id = ? OR assigned_to = ?");
    $stmt->execute([$user_id, $user_id]);
    
    // 11. Finally, delete the user
    $stmt = $db->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    
    // Commit transaction
    $db->commit();
    
    // Set success message
    $_SESSION['success'] = "User '{$user['full_name']}' has been permanently deleted along with all associated data.";
    
} catch (PDOException $e) {
    // Rollback on error
    $db->rollBack();
    
    // Log the error
    error_log("Error deleting user: " . $e->getMessage());
    
    // Set error message
    $_SESSION['error'] = "Failed to delete user. Please try again. Error: " . $e->getMessage();
}

// Redirect back to users page
header("Location: users.php");
exit();
?>