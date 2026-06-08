<?php
/**
 * Reset Admin Password
 * Run this once and then delete it!
 */
require_once 'config/config.php';
$email = 'admin@farmtrack.com';
$password = 'Admin@123';
// Generate new hash
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
// Update the password
$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
if ($stmt->execute([$hashedPassword, $email])) {
    echo "✅ Password reset successfully!<br>";
    echo "Email: <strong>" . $email . "</strong><br>";
    echo "New Password: <strong>" . $password . "</strong><br>";
    echo "<br><a href='auth/login.php' style='padding: 10px 20px; background: #2E7D32; color: white; text-decoration: none; border-radius: 5px;'>Login Now</a>";
} else {
    echo "❌ Failed to reset password. Check if email exists.";
}
?>
