<?php
/**
 * User Edit Redirect
 */
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
header("Location: ../dashboard/user-edit.php");
exit();
?>