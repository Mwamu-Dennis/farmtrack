 <?php
/**
 * Notifications API
 * FarmTrack - Get user notifications
 */

session_start();
header('Content-Type: application/json');

require_once '../config/config.php';

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// Get unread notifications count
$stmt = $db->prepare("
    SELECT COUNT(*) as count 
    FROM notifications 
    WHERE user_id = ? AND is_read = 0
");
$stmt->execute([$_SESSION['user_id']]);
$count = $stmt->fetch()['count'];

// Get recent notifications
$stmt = $db->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 10
");
$stmt->execute([$_SESSION['user_id']]);
$notifications = $stmt->fetchAll();

echo json_encode([
    'count' => $count,
    'notifications' => $notifications
]);
?>
