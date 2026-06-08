<?php
/**
 * Logout Handler
 * FarmTrack - User Logout
 */

session_start();

// Include database connection
require_once '../config/config.php';

// Log activity if user was logged in
if (isset($_SESSION['user_id']) && isset($db) && function_exists('logActivity')) {
    try {
        logActivity($db, $_SESSION['user_id'], 'logout', 'User logged out');
    } catch (Exception $e) {
        // Don't let logging failure stop logout
        error_log("Logout activity logging failed: " . $e->getMessage());
    }
}

// Clear remember me cookie
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

// Destroy session
$_SESSION = array();

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

// Redirect to login with message
session_start();
$_SESSION['success'] = "You have been successfully logged out.";
header("Location: login.php");
exit();
?>