 <?php
/**
 * Forgot Password Page
 * FarmTrack - Password Reset Request
 */

session_start();

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: ../dashboard/index.php");
    exit();
}

$pageTitle = "Forgot Password - FarmTrack";
$error = '';
$success = '';

// Include database connection
require_once '../config/config.php';

// Process form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid request token";
    } else {
        $email = sanitize($_POST['email'] ?? '');
        
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address";
        } else {
            // Check if email exists
            $stmt = $db->prepare("SELECT user_id, full_name FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Generate reset token
                $token = bin2hex(random_bytes(32));
                $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Store token in database (you'll need to add reset_token and reset_expiry columns)
                $stmt = $db->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE email = ?");
                $stmt->execute([$token, $expiry, $email]);
                
                // Send reset email
                $resetLink = APP_URL . "/auth/reset-password.php?token=" . $token;
                $subject = "Password Reset Request - FarmTrack";
                $message = "
                    <html>
                    <head>
                        <title>Password Reset</title>
                    </head>
                    <body>
                        <h2>Hello {$user['full_name']},</h2>
                        <p>We received a request to reset your FarmTrack password.</p>
                        <p>Click the link below to reset your password (valid for 1 hour):</p>
                        <p><a href='{$resetLink}'>Reset Password</a></p>
                        <p>If you didn't request this, please ignore this email.</p>
                        <br>
                        <p>Regards,<br>FarmTrack Team</p>
                    </body>
                    </html>
                ";
                
                if (sendEmail($email, $subject, $message)) {
                   $success = "Password reset instructions have been sent to your email.";
                } else {
                    $error = "Failed to send email. Please try again.";
                }
            } else {
                // Don't reveal if email exists or not for security
                $success = "If your email is registered, you will receive reset instructions.";
            }
        }
    }
}

// Generate CSRF token
$csrf_token = generateCSRFToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-page" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
    <div class="auth-container" style="max-width: 500px;">
        <div class="auth-form-container" style="padding: 40px;">
            <div style="text-align: center; margin-bottom: 30px;">
                <div class="auth-logo" style="font-size: 2rem; margin-bottom: 20px;">
                    <i class="fas fa-leaf" style="color: #2E7D32;"></i>
                    <span style="font-weight: 700;">Farm<span style="color: #2E7D32;">Track</span></span>
                </div>
                <h2>Forgot Password?</h2>
                <p style="color: #020202;">Enter your email and we'll send you reset instructions.</p>
                <p style="color: #020202; font-size: 0.9rem;">If you don't receive an email, check your spam folder or try again OR.</p>
                <p style="color: #020202; font-size: 0.9rem;">You can contact us using the number:0799326356</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i>
                        Email Address
                    </label>
                    <input type="email" 
                           id="email" 
                           name="email" 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                           required 
                           placeholder="farmer@example.com">
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-paper-plane"></i>
                    Send Reset Link
                </button>
            </form>
            
            <div style="text-align: center; margin-top: 20px;">
                <a href="login.php" style="color: #2E7D32; text-decoration: none;">
                    <i class="fas fa-arrow-left"></i> Back to Login
                </a>
            </div>
        </div>
    </div>
</body>
</html>
