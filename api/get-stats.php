 <?php
/**
 * Toggle Task API
 * FarmTrack - Mark task as complete/incomplete
 */

session_start();
header('Content-Type: application/json');

require_once '../config/config.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$taskId = $data['task_id'] ?? 0;

if (!$taskId) {
    echo json_encode(['success' => false, 'error' => 'Invalid task ID']);
    exit();
}

// Get current task status
$stmt = $db->prepare("SELECT status FROM tasks WHERE task_id = ? AND user_id = ?");
$stmt->execute([$taskId, $_SESSION['user_id']]);
$task = $stmt->fetch();

if (!$task) {
    echo json_encode(['success' => false, 'error' => 'Task not found']);
    exit();
}

// Toggle status
$newStatus = $task['status'] == 'completed' ? 'pending' : 'completed';
$completedDate = $newStatus == 'completed' ? date('Y-m-d H:i:s') : null;

$stmt = $db->prepare("UPDATE tasks SET status = ?, completed_date = ? WHERE task_id = ?");
$success = $stmt->execute([$newStatus, $completedDate, $taskId]);

echo json_encode(['success' => $success]);
?>
