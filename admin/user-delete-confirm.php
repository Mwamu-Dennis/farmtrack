<?php
/**
 * Redirect to Dashboard
 * This file redirects from admin/user-delete-confirm.php to dashboard/user-delete-confirm.php
 */
session_start();
if (!isset(\['user_id']) || \['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
header("Location: ../dashboard/user-delete-confirm.php");
exit();
?>
