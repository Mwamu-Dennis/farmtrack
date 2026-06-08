<?php
/**
 * Final Test - Check if everything works
 * Run this file to verify all components are working
 */

// Start session to access session variables
session_start();

// Include functions first to test isLoggedIn
require_once 'includes/functions.php';

// HTML Header
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FarmTrack - Final Test</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            margin: 40px;
            background: #f5f5f5;
            color: #333;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        h1 {
            color: #2E7D32;
            border-bottom: 3px solid #2E7D32;
            padding-bottom: 10px;
            margin-bottom: 30px;
        }
        h2 {
            color: #1B5E20;
            margin-top: 25px;
            margin-bottom: 15px;
            padding-left: 10px;
            border-left: 4px solid #2E7D32;
        }
        .success {
            color: #28a745;
            background: #e8f5e9;
            padding: 12px 20px;
            border-radius: 8px;
            border-left: 4px solid #28a745;
            margin: 10px 0;
        }
        .error {
            color: #dc3545;
            background: #ffebee;
            padding: 12px 20px;
            border-radius: 8px;
            border-left: 4px solid #dc3545;
            margin: 10px 0;
        }
        .warning {
            color: #f57c00;
            background: #fff3e0;
            padding: 12px 20px;
            border-radius: 8px;
            border-left: 4px solid #f57c00;
            margin: 10px 0;
        }
        .info {
            background: #e3f2fd;
            color: #1976d2;
            padding: 12px 20px;
            border-radius: 8px;
            border-left: 4px solid #1976d2;
            margin: 10px 0;
        }
        pre {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            overflow-x: auto;
            border: 1px solid #e0e0e0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        th {
            background: #f0f0f0;
            padding: 10px;
            text-align: left;
        }
        td {
            padding: 10px;
            border-bottom: 1px solid #e0e0e0;
        }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .badge-success {
            background: #e8f5e9;
            color: #2e7d32;
        }
        .badge-error {
            background: #ffebee;
            color: #c62828;
        }
        .button {
            display: inline-block;
            padding: 12px 24px;
            background: #2E7D32;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            margin: 10px 5px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .button:hover {
            background: #1B5E20;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(46,125,50,0.3);
        }
        .button.secondary {
            background: #6c757d;
        }
        .button.secondary:hover {
            background: #5a6268;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 FarmTrack System Diagnostic Test</h1>

<?php
// Test 1: Check if isLoggedIn function exists and works
echo "<h2>1. Testing isLoggedIn() Function</h2>";

if (function_exists('isLoggedIn')) {
    echo "<div class='success'>✅ isLoggedIn() function exists</div>";
    
    $result = isLoggedIn();
    echo "<div class='" . ($result ? "success" : "warning") . "'>";
    echo "isLoggedIn() returns: <strong>" . ($result ? 'true' : 'false') . "</strong><br>";
    
    if ($result) {
        echo "User ID: " . $_SESSION['user_id'] . "<br>";
        echo "User Role: " . $_SESSION['user_role'];
    } else {
        echo "User is not logged in. Session data may be missing.";
    }
    echo "</div>";
} else {
    echo "<div class='error'>❌ isLoggedIn() function does NOT exist!</div>";
}

// Test 2: Check session data
echo "<h2>2. Session Data</h2>";

echo "<div class='info'>";
echo "<strong>Session ID:</strong> " . session_id() . "<br>";
echo "<strong>Session Status:</strong> ";
switch (session_status()) {
    case PHP_SESSION_DISABLED: echo "Disabled"; break;
    case PHP_SESSION_NONE: echo "None (not started)"; break;
    case PHP_SESSION_ACTIVE: echo "Active"; break;
}
echo "</div>";

echo "<table>";
echo "<tr><th>Session Key</th><th>Value</th></tr>";
foreach ($_SESSION as $key => $value) {
    $displayValue = is_array($value) ? json_encode($value) : $value;
    echo "<tr><td>" . htmlspecialchars($key) . "</td><td>" . htmlspecialchars($displayValue) . "</td></tr>";
}
echo "</table>";

// Test 3: Database connection
echo "<h2>3. Testing Database Connection</h2>";

try {
    require_once 'config/config.php';
    
    if (isset($db)) {
        echo "<div class='success'>✅ \$db is set</div>";
        echo "<p>Type: <strong>" . gettype($db) . "</strong></p>";
        
        if (is_object($db)) {
            echo "<p>Class: <strong>" . get_class($db) . "</strong></p>";
            
            if ($db instanceof PDO) {
                echo "<div class='success'>✅ \$db is a PDO object - CORRECT!</div>";
                
                // Test query
                try {
                    $stmt = $db->query("SELECT COUNT(*) as count FROM users");
                    $row = $stmt->fetch();
                    echo "<p>Total users in database: <strong>" . $row['count'] . "</strong></p>";
                    
                    // Show users
                    $users = $db->query("SELECT user_id, email, role FROM users ORDER BY user_id LIMIT 10");
                    echo "<h3>Users in Database:</h3>";
                    echo "<table>";
                    echo "<tr><th>ID</th><th>Email</th><th>Role</th></tr>";
                    while ($user = $users->fetch()) {
                        echo "<tr>";
                        echo "<td>" . $user['user_id'] . "</td>";
                        echo "<td>" . htmlspecialchars($user['email']) . "</td>";
                        echo "<td>" . $user['role'] . "</td>";
                        echo "</tr>";
                    }
                    echo "</table>";
                    
                } catch (PDOException $e) {
                    echo "<div class='error'>❌ Query failed: " . $e->getMessage() . "</div>";
                }
            } else {
                echo "<div class='error'>❌ \$db is NOT a PDO object!</div>";
                echo "<p>Methods available:</p><ul>";
                $methods = get_class_methods($db);
                foreach ($methods as $method) {
                    echo "<li>\$db->$method()</li>";
                }
                echo "</ul>";
            }
        }
    } else {
        echo "<div class='error'>❌ \$db is NOT set</div>";
        
        // Check if database object exists
        if (isset($database)) {
            echo "<p>✅ \$database object exists</p>";
            echo "<p>Class: " . get_class($database) . "</p>";
            
            // Try to get connection
            $conn = $database->connect();
            if ($conn instanceof PDO) {
                echo "<div class='success'>✅ \$database->connect() returns PDO object</div>";
                echo "<p>Set \$db = \$database->connect() in your config file.</p>";
            }
        }
    }
} catch (Exception $e) {
    echo "<div class='error'>❌ Error loading config: " . $e->getMessage() . "</div>";
}

// Test 4: getCurrentUser function
echo "<h2>4. Testing getCurrentUser() Function</h2>";

if (function_exists('getCurrentUser')) {
    echo "<div class='success'>✅ getCurrentUser() function exists</div>";
    
    if (isset($db) && $db instanceof PDO) {
        $user = getCurrentUser($db);
        
        if ($user) {
            echo "<div class='success'>✅ Successfully retrieved current user</div>";
            echo "<table>";
            echo "<tr><th>Field</th><th>Value</th></tr>";
            foreach ($user as $key => $value) {
                if (!is_numeric($key)) { // Skip numeric keys
                    echo "<tr><td>" . htmlspecialchars($key) . "</td><td>" . htmlspecialchars($value) . "</td></tr>";
                }
            }
            echo "</table>";
        } else {
            echo "<div class='error'>❌ getCurrentUser() returned false</div>";
            echo "<p>Current user may not be logged in or database error.</p>";
        }
    } else {
        echo "<div class='warning'>⚠️ Cannot test getCurrentUser() - database connection not available</div>";
    }
} else {
    echo "<div class='error'>❌ getCurrentUser() function does NOT exist!</div>";
}

// Test 5: File permissions
echo "<h2>5. File Permissions</h2>";

$filesToCheck = [
    'config/config.php' => 'Config file',
    'config/database.php' => 'Database class',
    'includes/functions.php' => 'Functions file',
    'includes/header.php' => 'Header template',
    'includes/sidebar.php' => 'Sidebar template',
    'includes/footer.php' => 'Footer template'
];

echo "<table>";
echo "<tr><th>File</th><th>Status</th><th>Readable</th><th>Writable</th></tr>";
foreach ($filesToCheck as $file => $description) {
    $exists = file_exists($file);
    $readable = $exists ? is_readable($file) : false;
    $writable = $exists ? is_writable($file) : false;
    
    echo "<tr>";
    echo "<td>" . htmlspecialchars($file) . "<br><small>" . $description . "</small></td>";
    echo "<td>" . ($exists ? 
        "<span class='badge badge-success'>✓ Exists</span>" : 
        "<span class='badge badge-error'>✗ Missing</span>") . "</td>";
    echo "<td>" . ($readable ? "✓" : "✗") . "</td>";
    echo "<td>" . ($writable ? "✓" : "✗") . "</td>";
    echo "</tr>";
}
echo "</table>";

// Test 6: Summary and recommendations
echo "<h2>6. Summary & Recommendations</h2>";

$allGood = true;
$recommendations = [];

if (!function_exists('isLoggedIn')) {
    $allGood = false;
    $recommendations[] = "Add isLoggedIn() function to includes/functions.php";
}

if (!isset($db) || !($db instanceof PDO)) {
    $allGood = false;
    $recommendations[] = "Fix database connection in config/config.php - make sure you have: \$db = \$database->connect()";
}

if (!function_exists('getCurrentUser')) {
    $allGood = false;
    $recommendations[] = "Add getCurrentUser() function to includes/functions.php";
}

if ($allGood) {
    echo "<div class='success'>✅ All systems are working correctly!</div>";
    echo "<p>You can now access:</p>";
    echo "<ul>";
    echo "<li><a href='dashboard/index.php'>Farmer Dashboard</a></li>";
    echo "<li><a href='dashboard/admin.php'>Admin Dashboard</a></li>";
    echo "<li><a href='admin/users.php'>User Management</a></li>";
    echo "<li><a href='admin/logs.php'>System Logs</a></li>";
    echo "</ul>";
} else {
    echo "<div class='warning'>⚠️ Some issues need attention:</div>";
    echo "<ul>";
    foreach ($recommendations as $rec) {
        echo "<li>" . htmlspecialchars($rec) . "</li>";
    }
    echo "</ul>";
}
?>

        <div style="margin-top: 30px; text-align: center;">
            <a href="dashboard/index.php" class="button">Go to Farmer Dashboard</a>
            <a href="dashboard/admin.php" class="button">Go to Admin Dashboard</a>
            <a href="admin/users.php" class="button secondary">User Management</a>
        </div>

        <div style="margin-top: 20px; color: #666; font-size: 0.9rem; text-align: center;">
            <p>Generated on: <?php echo date('F j, Y H:i:s'); ?></p>
        </div>
    </div>
</body>
</html>