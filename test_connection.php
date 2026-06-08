<?php
/**
 * Fixed Database Connection Test
 */
require_once 'config/config.php';
echo "<h1>Database Connection Test</h1>";
if (isset($pdo)) {
    echo "<p>✅ \$pdo is set</p>";
    echo "<p>Type: <strong>" . gettype($pdo) . "</strong></p>";
    if (is_object($pdo)) {
        echo "<p>Class: <strong>" . get_class($pdo) . "</strong></p>";
        if ($pdo instanceof PDO) {
            echo "<p style='color:green; font-size:1.2em;'>✅ SUCCESS! \$pdo is a PDO object</p>";
            // Test query
            try {
                $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
                $row = $stmt->fetch();
                echo "<p>Total users in database: <strong>" . $row['count'] . "</strong></p>";
                // Show first few users
                $stmt = $pdo->query("SELECT user_id, email, role FROM users LIMIT 5");
                echo "<h3>Sample Users:</h3>";
                echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
                echo "<tr style='background: #f0f0f0;'><th>ID</th><th>Email</th><th>Role</th></tr>";
                while ($row = $stmt->fetch()) {
                    echo "<tr>";
                    echo "<td>" . $row['user_id'] . "</td>";
                    echo "<td>" . htmlspecialchars($row['email']) . "</td>";
                    echo "<td>" . $row['role'] . "</td>";
                    echo "</tr>";
                }
                echo "</table>";
                // Show getCurrentUser test
                echo "<h3>Testing getCurrentUser():</h3>";
                if (function_exists('getCurrentUser') && isset($_SESSION['user_id'])) {
                    $currentUser = getCurrentUser($_SESSION);
                    if ($currentUser) {
                        echo "<p style='color:green'>✅ getCurrentUser() worked</p>";
                        echo "<p>Current user: " . htmlspecialchars($currentUser['email']) . "</p>";
                    } else {
                        echo "<p style='color:orange'>⚠️ getCurrentUser() returned false</p>";
                    }
                } else {
                    echo "<p>Not logged in or function doesn't exist</p>";
                }
            } catch (PDOException $e) {
                echo "<p style='color:red'>❌ Query failed: " . $e->getMessage() . "</p>";
            }
        } else {
            echo "<p style='color:red; font-size:1.2em;'>❌ FAILED! \$pdo is NOT a PDO object</p>";
            echo "<p>Methods available:</p><ul>";
            $methods = get_class_methods($pdo);
            foreach ($methods as $m) {
                echo "<li>\$pdo->{$m}()</li>";
            }
            echo "</ul>";
        }
    }
} else {
    echo "<p style='color:red'>❌ \$pdo is NOT set</p>";
}
echo "<h2>Debug Information:</h2>";
echo "<p>Session user_id: " . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'Not set') . "</p>";
echo "<p>isLoggedIn(): " . (function_exists('isLoggedIn') && isLoggedIn() ? 'true' : 'false') . "</p>";
?>
