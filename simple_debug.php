<?php
/**
 * Simple Debug - Just show what's happening
 */
echo "<h1>Simple Debug</h1>";
// Show PHP version
echo "<p>PHP Version: " . phpversion() . "</p>";
// Check if config loads
echo "<h2>Loading config...</h2>";
require_once 'config/config.php';
echo "<h2>After config:</h2>";
if (isset($pdo)) {
    echo "<p>✅ \$pdo exists</p>";
    echo "<p>Type: " . gettype($pdo) . "</p>";
    if (is_object($pdo)) {
        echo "<p>Class: " . get_class($pdo) . "</p>";
        // Check if it's PDO
        if ($pdo instanceof PDO) {
            echo "<p style='color:green'>✓ Is PDO object</p>";
        } else {
            echo "<p style='color:red'>✗ Not PDO object</p>";
        }
    }
} else {
    echo "<p style='color:red'>✗ \$pdo not set</p>";
}
// Check database.php separately
echo "<h2>Testing database.php directly:</h2>";
require_once 'config/database.php';
$db = new Database();
$pdo_result = $db->connect();
if ($pdo_result instanceof PDO) {
    echo "<p style='color:green'>✓ Database->connect() returns PDO object</p>";
} else {
    echo "<p style='color:red'>✗ Database->connect() does NOT return PDO object</p>";
}
?>
