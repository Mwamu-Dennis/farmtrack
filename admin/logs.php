<?php
/**
 * System Logs Redirect
 * FarmTrack - Redirects from admin/logs.php to dashboard/logs.php
 */

session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Redirect to the new location
header("Location: ../dashboard/logs.php");
exit();
?>