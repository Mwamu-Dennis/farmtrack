<?php
/**
 * Test with correct variable names
 */
session_start();
echo "<h1>Variable Name Test</h1>";
require_once 'config/config.php';
echo "<h2>After loading config:</h2>";
echo "<p>isset(\): " . (isset(\) ? 'Yes' : 'No') . "</p>";
echo "<p>isset(\): " . (isset(\) ? 'Yes' : 'No') . "</p>";
if (isset(\)) {
    echo "<p>\ type: " . gettype(\) . "</p>";
    if (is_object(\)) {
        echo "<p>\ class: " . get_class(\) . "</p>";
        echo "<p>\ instanceof PDO: " . ((\ instanceof PDO) ? 'Yes' : 'No') . "</p>";
    }
}
echo "<h2>Session:</h2>";
echo "<p>Session user_id: " . (\['user_id'] ?? 'Not set') . "</p>";
// Test isLoggedIn
if (function_exists('isLoggedIn')) {
    echo "<p>isLoggedIn(): " . (isLoggedIn() ? 'true' : 'false') . "</p>";
}
// Try to get current user
if (function_exists('getCurrentUser') && isset(\)) {
    \ = getCurrentUser(\);
    echo "<h2>getCurrentUser result:</h2>";
    if (\) {
        echo "<p>✅ Success! Got user: " . \['email'] . "</p>";
    } else {
        echo "<p>❌ Failed to get user</p>";
    }
}
?>
