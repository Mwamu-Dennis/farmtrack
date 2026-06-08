<?php
/**
 * Database Diagnostic Tool
 * Run this to check your database configuration
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);
echo "<!DOCTYPE html>
<html>
<head>
    <title>Database Diagnostic</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; line-height: 1.6; }
        .success { color: #2E7D32; background: #E8F5E9; padding: 15px; border-radius: 5px; border-left: 4px solid #2E7D32; margin: 10px 0; }
        .error { color: #C62828; background: #FFEBEE; padding: 15px; border-radius: 5px; border-left: 4px solid #C62828; margin: 10px 0; }
        .info { background: #E3F2FD; padding: 15px; border-radius: 5px; border-left: 4px solid #1976D2; margin: 10px 0; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>🔍 Database Connection Diagnostic</h1>";
// Check if config file exists
echo "<h2>Step 1: Checking config files...</h2>";
$configPath = __DIR__ . '/config/config.php';
if (file_exists($configPath)) {
    echo "<div class='success'>✅ config/config.php exists</div>";
    // Try to include it
    try {
        require_once $configPath;
        echo "<div class='success'>✅ config/config.php loaded successfully</div>";
    } catch (Exception $e) {
        echo "<div class='error'>❌ Error loading config/config.php: " . $e->getMessage() . "</div>";
    }
} else {
    echo "<div class='error'>❌ config/config.php not found at: $configPath</div>";
}
// Check database.php
$dbPath = __DIR__ . '/config/database.php';
if (file_exists($dbPath)) {
    echo "<div class='success'>✅ config/database.php exists</div>";
    // Show its contents (first few lines)
    $dbContent = file_get_contents($dbPath);
    echo "<div class='info'>📄 First 10 lines of database.php:<br><pre>";
    $lines = explode("\n", $dbContent);
    for ($i = 0; $i < min(10, count($lines)); $i++) {
        echo htmlspecialchars($lines[$i]) . "\n";
    }
    echo "</pre></div>";
} else {
    echo "<div class='error'>❌ config/database.php not found</div>";
}
// Try to connect manually
echo "<h2>Step 2: Testing database connection...</h2>";
try {
    // Try with default XAMPP credentials
    $host = 'localhost';
    $database = 'farmtrack_db';
    $user = 'root';
    $password = '';
    echo "<div class='info'>Attempting connection with:<br>";
    echo "Host: $host<br>";
    echo "Database: $database<br>";
    echo "User: $user<br>";
    echo "Password: [blank]</div>";
    $pdo = new PDO("mysql:host=$host;dbname=$database", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<div class='success'>✅ Successfully connected to database!</div>";
    // Check if users table exists
    $result = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($result->rowCount() > 0) {
        echo "<div class='success'>✅ 'users' table exists</div>";
        // Count users
        $count = $pdo->query("SELECT COUNT(*) as count FROM users")->fetch();
        echo "<div class='info'>📊 Total users in database: " . $count['count'] . "</div>";
        // Show users
        $users = $pdo->query("SELECT user_id, email, role FROM users LIMIT 5");
        echo "<div class='info'>📋 Sample users:<br><pre>";
        while ($user = $users->fetch(PDO::FETCH_ASSOC)) {
            print_r($user);
        }
        echo "</pre></div>";
    } else {
        echo "<div class='error'>❌ 'users' table does not exist!</div>";
    }
} catch (PDOException $e) {
    echo "<div class='error'>❌ Connection failed: " . $e->getMessage() . "</div>";
    // Try without database name
    try {
        echo "<div class='info'>Trying to connect without database...</div>";
        $pdo = new PDO("mysql:host=$host", $user, $password);
        echo "<div class='success'>✅ Connected to MySQL server</div>";
        // Check if database exists
        $dbResult = $pdo->query("SHOW DATABASES LIKE 'farmtrack_db'");
        if ($dbResult->rowCount() > 0) {
            echo "<div class='success'>✅ Database 'farmtrack_db' exists</div>";
        } else {
            echo "<div class='error'>❌ Database 'farmtrack_db' does not exist!</div>";
            echo "<div class='info'>Available databases:<br><pre>";
            $dbs = $pdo->query("SHOW DATABASES");
            while ($db = $dbs->fetchColumn()) {
                echo $db . "\n";
            }
            echo "</pre></div>";
        }
    } catch (PDOException $e) {
        echo "<div class='error'>❌ Cannot connect to MySQL: " . $e->getMessage() . "</div>";
    }
}
// Check PHP configuration
echo "<h2>Step 3: PHP Configuration</h2>";
echo "<div class='info'>";
echo "PHP Version: " . phpversion() . "<br>";
echo "PDO Drivers: " . implode(', ', PDO::getAvailableDrivers()) . "<br>";
echo "Display Errors: " . (ini_get('display_errors') ? 'On' : 'Off') . "<br>";
echo "Error Reporting: " . error_reporting() . "<br>";
echo "</div>";
echo "<h2>Step 4: Recommendations</h2>";
echo "<div class='info'>";
echo "1. Make sure MySQL is running in XAMPP<br>";
echo "2. Check that database 'farmtrack_db' exists<br>";
echo "3. Verify your config/config.php has correct database settings<br>";
echo "4. Try running the fix_admin.php again after fixing issues<br>";
echo "</div>";
echo "</body></html>";
?>
