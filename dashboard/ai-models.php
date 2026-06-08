<?php
/**
 * AI Models Redirect
 * FarmTrack - Redirects from dashboard/ai-models.php to admin/ai-models.php
 */

// Start session
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Redirect to the correct location
header("Location: ../admin/ai-models.php");
exit();
?>