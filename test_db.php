<?php
/**
 * Test Database Connection
 */
require_once 'config/config.php';
echo "<h1>Database Connection Test</h1>";
if (isset(\)) {
    echo "<p>✅ \ is set</p>";
    echo "<p>Type: " . gettype(\) . "</p>";
    if (\ instanceof PDO) {
        echo "<p style='color:green'>✅ \ is a PDO object</p>";
        // Test query
        try {
            \ = \->query("SELECT COUNT(*) as count FROM users");
            \ = \->fetch();
            echo "<p>Total users: " . \['count'] . "</p>";
        } catch (Exception \) {
            echo "<p style='color:red'>❌ Query failed: " . \->getMessage() . "</p>";
        }
    } else {
        echo "<p style='color:red'>❌ \ is NOT a PDO object</p>";
    }
} else {
    echo "<p style='color:red'>❌ \ is NOT set</p>";
}
// Try to get current user
if (function_exists('getCurrentUser') && isset(\['user_id'])) {
    \ = getCurrentUser(\);
    if (\) {
        echo "<p style='color:green'>✅ getCurrentUser() worked</p>";
    } else {
        echo "<p style='color:red'>❌ getCurrentUser() failed</p>";
    }
}
?>
