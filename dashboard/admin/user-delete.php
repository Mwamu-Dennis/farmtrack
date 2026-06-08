<?php
/**
 * Delete User Handler
 * FarmTrack - Admin delete user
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

// Get user details for logging
$stmt = $db->prepare("SELECT full_name, email FROM users WHERE user_id = ?");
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
    // Delete user's related records (foreign keys will handle this with ON DELETE CASCADE)
    // But we'll do it manually to be safe
    
    // Delete activity logs
    $stmt = $db->prepare("DELETE FROM activity_logs WHERE user_id = ?");
    $stmt->execute([$user_id]);
    
    // Delete notifications
    $stmt = $db->prepare("DELETE FROM notifications WHERE user_id = ?");
    $stmt->execute([$user_id]);
    
    // Delete tasks
    $stmt = $db->prepare("DELETE FROM tasks WHERE user_id = ? OR assigned_to = ?");
    $stmt->execute([$user_id, $user_id]);
    
    // Delete financial transactions
    $stmt = $db->prepare("DELETE FROM financial_transactions WHERE user_id = ?");
    $stmt->execute([$user_id]);
    
    // Delete disease detections
    $stmt = $db->prepare("DELETE FROM disease_detections WHERE user_id = ?");
    $stmt->execute([$user_id]);
    
    // Delete crops
    $stmt = $db->prepare("DELETE FROM crops WHERE user_id = ?");
    $stmt->execute([$user_id]);
    
    // Delete livestock
    $stmt = $db->prepare("DELETE FROM livestock WHERE user_id = ?");
    $stmt->execute([$user_id]);
    
    // Delete inventory
    $stmt = $db->prepare("DELETE FROM inventory WHERE user_id = ?");
    $stmt->execute([$user_id]);
    
    // Finally, delete the user
    $stmt = $db->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    
    // Commit transaction
    $db->commit();
    
    // Log the action
    logActivity($db, $_SESSION['user_id'], 'delete', "Deleted user: {$user['full_name']} ({$user['email']})");
    
    $_SESSION['success'] = "User '{$user['full_name']}' has been deleted successfully.";
    
} catch (Exception $e) {
    // Rollback on error
    $db->rollBack();
    $_SESSION['error'] = "Failed to delete user: " . $e->getMessage();
}

// Redirect back to users page
header("Location: users.php");
exit();
?>