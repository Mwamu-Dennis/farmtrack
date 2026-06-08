<?php
/**
 * User Export Redirect
 * FarmTrack - Redirects from admin/user-export.php to dashboard/user-export.php
 */

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

header("Location: ../dashboard/user-export.php");
exit();
?>