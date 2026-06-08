<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/config.php';

if ($_POST['action'] == 'delete' && isset($_POST['animal_ids'])) {  // Note: checkboxes are name="animal-select[]" by default, but since class, use JS to name them
$animal_ids = $_POST['animal_ids'] ?? [];
    if (!is_array($animal_ids) || empty($animal_ids)) {
        $_SESSION['error'] = 'No animals selected';
    } else {
        $placeholders = str_repeat('?,', count($animal_ids) - 1) . '?';
        $stmt = $db->prepare("DELETE FROM livestock WHERE animal_id IN ($placeholders) AND user_id = ?");
        $params = array_merge($animal_ids, [$_SESSION['user_id']]);
        if ($stmt->execute($params)) {
            // Also delete related health records
            $stmt = $db->prepare("DELETE hr FROM health_records hr JOIN livestock l ON hr.animal_id = l.animal_id WHERE l.user_id = ? AND l.animal_id IN ($placeholders)");
            $stmt->execute(array_merge([$_SESSION['user_id']], $animal_ids));
            $_SESSION['success'] = count($animal_ids) . ' animals deleted successfully';
        } else {
            $_SESSION['error'] = 'Error deleting animals';
        }
    }
}

header("Location: index.php");
exit();
?>

