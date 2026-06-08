<?php
/**
 * Delete Detection Handler
 * FarmTrack - Delete a disease detection record
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/config.php';

$detection_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$detection_id) {
    $_SESSION['error'] = "Invalid detection ID";
    header("Location: history.php");
    exit();
}

// Verify detection belongs to user
$stmt = $db->prepare("SELECT detection_id FROM disease_detections WHERE detection_id = ? AND user_id = ?");
$stmt->execute([$detection_id, $_SESSION['user_id']]);
$detection = $stmt->fetch();

if (!$detection) {
    $_SESSION['error'] = "Detection record not found";
    header("Location: history.php");
    exit();
}

// Delete detection
$stmt = $db->prepare("DELETE FROM disease_detections WHERE detection_id = ? AND user_id = ?");

if ($stmt->execute([$detection_id, $_SESSION['user_id']])) {
    logActivity($db, $_SESSION['user_id'], 'delete', "Deleted disease detection record");
    $_SESSION['success'] = "Detection record deleted successfully!";
} else {
    $_SESSION['error'] = "Failed to delete detection record";
}

header("Location: history.php");
exit();
?>