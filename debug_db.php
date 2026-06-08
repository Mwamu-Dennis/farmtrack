<?php
/**
 * Simple Debug - See what $db really is
 */
echo "<h1>Database Debug</h1>";
// Try to include config
if (file_exists('config/config.php')) {
    echo "<p>✅ config.php found</p>";
    require_once 'config/config.php';
} else {
    die("<p style='color:red'>❌ config.php not found</p>");
}
// Check what $db is
if (isset($db)) {
    echo "<p>✅ \$db is set</p>";
    echo "<p>Type: <strong>" . gettype($db) . "</strong></p>";
    if (is_object($db)) {
        echo "<p>Class: <strong>" . get_class($db) . "</strong></p>";
        if ($db instanceof PDO) {
            echo "<p style='color:green'>✅ \$db is a PDO object - CORRECT!</p>";
        } else {
            echo "<p style='color:red'>❌ \$db is NOT a PDO object - This is the problem!</p>";
            // Show methods
            echo "<p>Methods available:</p><ul>";
            $methods = get_class_methods($db);
            foreach ($methods as $method) {
                echo "<li>\$db->$method()</li>";
            }
            echo "</ul>";
        }
    }
} else {
    echo "<p style='color:red'>❌ \$db is NOT set</p>";
}
// Try to connect manually
echo "<h2>Manual Connection Test</h2>";
try {
    $pdo = new PDO("mysql:host=localhost;dbname=farmtrack_db", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p style='color:green'>✅ Manual PDO connection successful</p>";
    // Check if users table exists
    $result = $pdo->query("SELECT COUNT(*) as count FROM users");
    $row = $result->fetch();
    echo "<p>Total users: " . $row['count'] . "</p>";
} catch (PDOException $e) {
    echo "<p style='color:red'>❌ Manual connection failed: " . $e->getMessage() . "</p>";
}
?>
