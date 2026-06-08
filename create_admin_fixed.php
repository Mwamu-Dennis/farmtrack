<?php
/**
 * Create Admin User
 * Run this once and then delete it!
 */
// Define the correct path to config
require_once __DIR__ . '/config/config.php';
// Check if database connection exists
if (!isset($db)) {
    die("❌ Database connection failed. Please check your database configuration.");
}
// Admin credentials
$email = 'admin@farmtrack.com';
$password = 'Admin@123';
$fullName = 'System Administrator';
try {
// Check if admin already exists
    $stmt = $db->prepare("SELECT user_id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo "❌ Admin user already exists!<br>";
        echo "Email: " . $email . "<br>";
        echo "You can login at: <a href='auth/login.php'>auth/login.php</a>";
        exit();
    }
    // Create admin user
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare("
        INSERT INTO users (full_name, email, password, role, created_at) 
        VALUES (?, ?, ?, 'admin', NOW())
    ");
    if ($stmt->execute([$fullName, $email, $hashedPassword])) {
        echo "✅ Admin user created successfully!<br>";
        echo "Email: <strong>" . $email . "</strong><br>";
        echo "Password: <strong>" . $password . "</strong><br>";
        echo "<br><a href='auth/login.php' style='display: inline-block; padding: 10px 20px; background: #2E7D32; color: white; text-decoration: none; border-radius: 5px;'>Login Now</a>";
    } else {
        echo "❌ Failed to create admin user";
    }
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage();
}
?>
