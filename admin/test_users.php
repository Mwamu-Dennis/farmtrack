<?php
/**
 * Simple Test Version of User Management
 */
session_start();
if (!isset(\['user_id']) || \['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
echo "<h1>Admin User Management - Test</h1>";
// Include config
require_once '../config/config.php';
// Show connection status
echo "<h2>Connection Status:</h2>";
if (isset(\)) {
    echo "<p>✅ \ is set</p>";
    if (\ instanceof PDO) {
        echo "<p style='color:green'>✅ \ is a PDO object</p>";
        // Test query
        try {
            \ = \->query("SELECT user_id, email, role FROM users");
            echo "<h3>Users in database:</h3>";
            echo "<table border='1' cellpadding='5'>";
            echo "<tr><th>ID</th><th>Email</th><th>Role</th></tr>";
            while (\ = \->fetch()) {
                echo "<tr>";
                echo "<td>" . \['user_id'] . "</td>";
                echo "<td>" . \['email'] . "</td>";
                echo "<td>" . \['role'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } catch (Exception \) {
            echo "<p style='color:red'>Error: " . \->getMessage() . "</p>";
        }
    } else {
        echo "<p style='color:red'>❌ \ is NOT a PDO object</p>";
        echo "<p>Class: " . get_class(\) . "</p>";
    }
} else {
    echo "<p style='color:red'>❌ \ is NOT set</p>";
}
?>
