 <?php
/**
 * Complete Task Handler
 * FarmTrack - Mark task as completed
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/config.php';

$task_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$task_id) {
    $_SESSION['error'] = "Invalid task ID";
    header("Location: index.php");
    exit();
}

// Verify task belongs to user
$stmt = $db->prepare("SELECT task_title FROM tasks WHERE task_id = ? AND user_id = ?");
$stmt->execute([$task_id, $_SESSION['user_id']]);
$task = $stmt->fetch();

if (!$task) {
    $_SESSION['error'] = "Task not found";
    header("Location: index.php");
    exit();
}

// Update task status to completed
$stmt = $db->prepare("
    UPDATE tasks 
    SET status = 'completed', completed_date = NOW() 
    WHERE task_id = ? AND user_id = ?
");

if ($stmt->execute([$task_id, $_SESSION['user_id']])) {
    logActivity($db, $_SESSION['user_id'], 'complete', "Completed task: {$task['task_title']}");
    $_SESSION['success'] = "Task marked as completed!";
} else {
    $_SESSION['error'] = "Failed to complete task";
}

header("Location: index.php");
exit();
?>
