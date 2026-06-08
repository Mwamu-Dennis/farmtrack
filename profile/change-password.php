<?php
/**
 * Change Password Page
 * FarmTrack - Change user password
 */

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Change Password";

// Include configuration
require_once '../config/config.php';

// Get current user data
$currentUser = getCurrentUser($db);

$error = '';
$success = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid request token";
    } else {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Validate inputs
        if (empty($current_password)) {
            $error = "Current password is required";
        } elseif (empty($new_password)) {
            $error = "New password is required";
        } elseif (strlen($new_password) < 8) {
            $error = "New password must be at least 8 characters long";
        } elseif ($new_password !== $confirm_password) {
            $error = "New passwords do not match";
        } else {
            // Verify current password
            if (password_verify($current_password, $currentUser['password'])) {
                // Update password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                $stmt = $db->prepare("UPDATE users SET password = ? WHERE user_id = ?");
                if ($stmt->execute([$hashed_password, $_SESSION['user_id']])) {
                    // Log activity
                    logActivity($db, $_SESSION['user_id'], 'update', 'Changed password');
                    
                    $success = "Password changed successfully!";
                    
                    // Clear form
                    $current_password = $new_password = $confirm_password = '';
                } else {
                    $error = "Failed to change password. Please try again.";
                }
            } else {
                $error = "Current password is incorrect";
            }
        }
    }
}

// Generate CSRF token
$csrf_token = generateCSRFToken();

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">
        <!-- Navbar is already in header.php, no need to include it again -->
        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header" style="justify-content: flex-end;">
                <div class="header-right">
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Profile
                    </a>
                </div>
            </div>

            <!-- Change Password Form -->
            <div class="form-container" style="max-width: 600px; margin: 0 auto;">
                <h2 class="form-title"><i class="fas fa-key"></i> Change Password</h2>
                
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

                <div class="password-requirements">
                    <h4>Password Requirements:</h4>
                    <ul>
                        <li><i class="fas fa-check-circle"></i> At least 8 characters long</li>
                        <li><i class="fas fa-check-circle"></i> Include at least one uppercase letter</li>
                        <li><i class="fas fa-check-circle"></i> Include at least one lowercase letter</li>
                        <li><i class="fas fa-check-circle"></i> Include at least one number</li>
                    </ul>
                </div>

                <form method="POST" action="" class="password-form" id="passwordForm">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                    <div class="form-group">
                        <label for="current_password">
                            <i class="fas fa-lock"></i> Current Password
                        </label>
                        <div class="password-input-wrapper">
                            <input type="password" 
                                   id="current_password" 
                                   name="current_password" 
                                   required
                                   placeholder="Enter current password">
                            <button type="button" class="toggle-password" onclick="togglePassword('current_password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="new_password">
                            <i class="fas fa-key"></i> New Password
                        </label>
                        <div class="password-input-wrapper">
                            <input type="password" 
                                   id="new_password" 
                                   name="new_password" 
                                   required
                                   placeholder="Enter new password"
                                   onkeyup="checkPasswordStrength()">
                            <button type="button" class="toggle-password" onclick="togglePassword('new_password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="password-strength" id="passwordStrength">
                            <div class="strength-bar"></div>
                            <div class="strength-bar"></div>
                            <div class="strength-bar"></div>
                            <div class="strength-bar"></div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">
                            <i class="fas fa-check-circle"></i> Confirm New Password
                        </label>
                        <div class="password-input-wrapper">
                            <input type="password" 
                                   id="confirm_password" 
                                   name="confirm_password" 
                                   required
                                   placeholder="Confirm new password"
                                   onkeyup="checkPasswordMatch()">
                            <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div id="passwordMatchMessage" class="match-message"></div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            <i class="fas fa-save"></i> Update Password
                        </button>
                        <a href="index.php" class="btn btn-outline">Cancel</a>
                    </div>
                </form>

                <div class="security-tips">
                    <h4><i class="fas fa-shield-alt"></i> Security Tips</h4>
                    <ul>
                        <li>Use a unique password you don't use elsewhere</li>
                        <li>Include a mix of letters, numbers, and symbols</li>
                        <li>Avoid using personal information</li>
                        <li>Change your password regularly</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const button = field.parentElement.querySelector('.toggle-password i');
    
    if (field.type === 'password') {
        field.type = 'text';
        button.classList.remove('fa-eye');
        button.classList.add('fa-eye-slash');
    } else {
        field.type = 'password';
        button.classList.remove('fa-eye-slash');
        button.classList.add('fa-eye');
    }
}

function checkPasswordStrength() {
    const password = document.getElementById('new_password').value;
    const strengthBars = document.querySelectorAll('.strength-bar');
    
    let strength = 0;
    
    if (password.length >= 8) strength++;
    if (password.match(/[a-z]/)) strength++;
    if (password.match(/[A-Z]/)) strength++;
    if (password.match(/[0-9]/)) strength++;
    
    // Reset all bars
    strengthBars.forEach(bar => {
        bar.style.background = '#e0e0e0';
        bar.style.opacity = '0.3';
    });
    
    // Highlight based on strength
    for (let i = 0; i < strength; i++) {
        if (strengthBars[i]) {
            if (strength <= 2) {
                strengthBars[i].style.background = '#dc3545';
            } else if (strength === 3) {
                strengthBars[i].style.background = '#ffc107';
            } else {
                strengthBars[i].style.background = '#28a745';
            }
            strengthBars[i].style.opacity = '1';
        }
    }
}

function checkPasswordMatch() {
    const newPass = document.getElementById('new_password').value;
    const confirmPass = document.getElementById('confirm_password').value;
    const messageDiv = document.getElementById('passwordMatchMessage');
    
    if (confirmPass) {
        if (newPass === confirmPass) {
            messageDiv.innerHTML = '<i class="fas fa-check-circle"></i> Passwords match';
            messageDiv.className = 'match-message match-success';
        } else {
            messageDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Passwords do not match';
            messageDiv.className = 'match-message match-error';
        }
    } else {
        messageDiv.innerHTML = '';
    }
}

// Form validation
document.getElementById('passwordForm').addEventListener('submit', function(e) {
    const newPass = document.getElementById('new_password').value;
    const confirmPass = document.getElementById('confirm_password').value;
    const submitBtn = document.getElementById('submitBtn');
    
    if (newPass !== confirmPass) {
        e.preventDefault();
        alert('New passwords do not match!');
        return;
    }
    
    if (newPass.length < 8) {
        e.preventDefault();
        alert('Password must be at least 8 characters long!');
        return;
    }
    
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
    submitBtn.disabled = true;
});
</script>

<style>
.form-container {
    background: #fff;
    border-radius: 12px;
    padding: 30px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}

.form-title {
    text-align: center;
    margin-bottom: 25px;
    color: #333;
}

.form-title i {
    color: #2E7D32;
    margin-right: 10px;
}

.password-requirements {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 20px;
    margin-bottom: 25px;
}

.password-requirements h4 {
    margin-bottom: 10px;
    color: #333;
}

.password-requirements ul {
    list-style: none;
    padding: 0;
}

.password-requirements li {
    padding: 5px 0;
    color: #666;
    display: flex;
    align-items: center;
    gap: 10px;
}

.password-requirements li i {
    color: #28a745;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #555;
    font-weight: 500;
}

.form-group label i {
    color: #2E7D32;
    margin-right: 5px;
}

.password-input-wrapper {
    position: relative;
}

.password-input-wrapper input {
    width: 100%;
    padding: 12px 15px;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s;
    padding-right: 45px;
}

.password-input-wrapper input:focus {
    outline: none;
    border-color: #2E7D32;
    box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
}

.toggle-password {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #999;
    cursor: pointer;
    padding: 5px;
}

.toggle-password:hover {
    color: #2E7D32;
}

.password-strength {
    display: flex;
    gap: 5px;
    margin-top: 10px;
}

.strength-bar {
    height: 5px;
    flex: 1;
    background: #e0e0e0;
    border-radius: 3px;
    opacity: 0.3;
    transition: all 0.3s;
}

.match-message {
    margin-top: 8px;
    font-size: 0.9rem;
}

.match-success {
    color: #28a745;
}

.match-error {
    color: #dc3545;
}

.form-actions {
    display: flex;
    gap: 15px;
    margin-top: 30px;
}

.security-tips {
    margin-top: 30px;
    padding: 20px;
    background: #e3f2fd;
    border-radius: 8px;
}

.security-tips h4 {
    margin-bottom: 10px;
    color: #1565c0;
    display: flex;
    align-items: center;
    gap: 8px;
}

.security-tips ul {
    list-style: none;
    padding: 0;
}

.security-tips li {
    padding: 5px 0;
    color: #1565c0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.security-tips li i {
    color: #1565c0;
}

.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.alert-success {
    background: #e8f5e9;
    color: #2e7d32;
    border-left: 4px solid #2e7d32;
}

.alert-error {
    background: #ffebee;
    color: #c62828;
    border-left: 4px solid #c62828;
}

.btn {
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    flex: 1;
    justify-content: center;
}

.btn-primary {
    background: #2E7D32;
    color: #fff;
}

.btn-primary:hover {
    background: #1B5E20;
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(46,125,50,0.3);
}

.btn-outline {
    background: transparent;
    border: 1px solid #2E7D32;
    color: #2E7D32;
}

.btn-outline:hover {
    background: #2E7D32;
    color: #fff;
}

@media (max-width: 768px) {
    .form-actions {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
    }
}
</style>

<?php include '../includes/footer.php'; ?>