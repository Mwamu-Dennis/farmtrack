<?php
/**
 * Export Users to CSV
 * FarmTrack - Export user data to CSV file
 */

session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Include configuration
require_once '../config/config.php';

// Get filter parameters
$role = isset($_GET['role']) ? sanitize($_GET['role']) : '';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// Build query
$query = "SELECT * FROM users WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (full_name LIKE :search OR email LIKE :search OR farm_name LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($role)) {
    $query .= " AND role = :role";
    $params[':role'] = $role;
}

$query .= " ORDER BY created_at DESC";

// Execute query
$stmt = $db->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Set headers for CSV download
$filename = 'users_export_' . date('Y-m-d_His') . '.csv';
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// Create output stream
$output = fopen('php://output', 'w');

// Add UTF-8 BOM for Excel compatibility
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

// Add CSV headers
fputcsv($output, [
    'ID',
    'Full Name',
    'Email',
    'Phone',
    'Role',
    'Farm Name',
    'Farm Location',
    'Joined Date',
    'Last Updated',
    'Status'
]);

// Add data rows
foreach ($users as $user) {
    // Get last login
    $loginStmt = $db->prepare("SELECT created_at FROM activity_logs WHERE user_id = ? AND action = 'login' ORDER BY created_at DESC LIMIT 1");
    $loginStmt->execute([$user['user_id']]);
    $lastLogin = $loginStmt->fetch();
    
    fputcsv($output, [
        $user['user_id'],
        $user['full_name'],
        $user['email'],
        $user['phone'] ?? '',
        ucfirst($user['role']),
        $user['farm_name'] ?? '',
        $user['farm_location'] ?? '',
        date('Y-m-d H:i:s', strtotime($user['created_at'])),
        $user['updated_at'] ? date('Y-m-d H:i:s', strtotime($user['updated_at'])) : '',
        $lastLogin ? 'Active' : 'Inactive'
    ]);
}

fclose($output);
exit();
?>