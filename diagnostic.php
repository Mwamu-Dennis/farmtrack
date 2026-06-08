<?php
/**
 * Complete System Diagnostic
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);
echo "<h1>🔍 FarmTrack System Diagnostic</h1>";
// Check config.php
echo "<h2>1. Checking config/config.php</h2>";
if (file_exists('config/config.php')) {
    echo "<p>✅ config/config.php exists</p>";
    require_once 'config/config.php';
    // Check what variables are set
    echo "<p>Constants defined:</p>";
    echo "<ul>";
    echo "<li>APP_ROOT: " . (defined('APP_ROOT') ? APP_ROOT : 'NOT DEFINED') . "</li>";
    echo "<li>DB_HOST: " . (defined('DB_HOST') ? DB_HOST : 'NOT DEFINED') . "</li>";
    echo "<li>DB_NAME: " . (defined('DB_NAME') ? DB_NAME : 'NOT DEFINED') . "</li>";
    echo "<li>DB_USER: " . (defined('DB_USER') ? DB_USER : 'NOT DEFINED') . "</li>";
    echo "</ul>";
    // Check database connection
    echo "<h2>2. Database Connection</h2>";
    if (isset()) {
        echo "<p>✅ \ is set</p>";
        echo "<p>Type: " . gettype() . "</p>";
        if (is_object()) {
            echo "<p>Class: " . get_class() . "</p>";
            if ( instanceof PDO) {
                echo "<p style='color:green'>✅ \ is a PDO object</p>";
                // Test query
                try {
                     = ->query("SELECT 1");
                    echo "<p style='color:green'>✅ Can execute queries</p>";
                } catch (Exception ) {
                    echo "<p style='color:red'>❌ Query failed: " . ->getMessage() . "</p>";
                }
            } else {
                echo "<p style='color:red'>❌ \ is NOT a PDO object</p>";
                echo "<p>Methods available:</p><ul>";
                 = get_class_methods();
                foreach ( as ) {
                    echo "<li>\->()</li>";
                }
                echo "</ul>";
            }
        }
    } else {
        echo "<p style='color:red'>❌ \ is NOT set</p>";
        // Check if  is set
        if (isset()) {
            echo "<p>✅ \ is set</p>";
            echo "<p>Class: " . get_class() . "</p>";
            // Try to get connection
             = ->connect();
            if ( instanceof PDO) {
                echo "<p style='color:green'>✅ \->connect() returns PDO object</p>";
                echo "<p>Set \ = \->connect() in your config</p>";
            }
        }
    }
} else {
    echo "<p style='color:red'>❌ config/config.php not found</p>";
}
// Check functions.php
echo "<h2>3. Checking includes/functions.php</h2>";
if (file_exists('includes/functions.php')) {
    echo "<p>✅ includes/functions.php exists</p>";
    require_once 'includes/functions.php';
    if (function_exists('getCurrentUser')) {
        echo "<p>✅ getCurrentUser() function exists</p>";
    } else {
        echo "<p style='color:red'>❌ getCurrentUser() function missing</p>";
    }
} else {
    echo "<p style='color:red'>❌ includes/functions.php not found</p>";
}
// Check admin/users.php
echo "<h2>4. Checking admin/users.php</h2>";
if (file_exists('admin/users.php')) {
    echo "<p>✅ admin/users.php exists</p>";
    // Read the first few lines
     = file_get_contents('admin/users.php');
     = explode("\n", );
    echo "<p>First 15 lines:</p>";
    echo "<pre>";
    for ( = 0;  < min(15, count()); ++) {
        echo htmlspecialchars([]) . "\n";
    }
    echo "</pre>";
} else {
    echo "<p style='color:red'>❌ admin/users.php not found</p>";
}
echo "<h2>5. Recommendations</h2>";
echo "<ul>";
echo "<li>Make sure config.php has: \ = \->connect();</li>";
echo "<li>Make sure admin/users.php uses \ (not \)</li>";
echo "<li>Check that functions.php has the getCurrentUser function</li>";
echo "</ul>";
?>
