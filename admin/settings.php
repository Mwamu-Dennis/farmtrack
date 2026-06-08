<?php
/**
 * System Settings Redirect
 * FarmTrack - Redirects from admin/settings.php to dashboard/settings.php
 */

session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Redirect to the new location
header("Location: ../dashboard/settings.php");
exit();
?>