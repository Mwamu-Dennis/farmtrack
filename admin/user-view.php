<?php
/**
 * Redirect to Dashboard
 * This file redirects from admin/user-view.php to dashboard/user-view.php
 */
session_start();
if (!isset(\['user_id']) || \['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
header("Location: ../dashboard/user-view.php");
exit();
?>
