<?php
/**
 * Add User Page
 * FarmTrack - Admin add new user
 */

session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Add New User";
$pageDescription = "Create a new user account";

// Include configuration
require_once '../config/config.php';

// Get current user for sidebar
$currentUser = getCurrentUser($db);

$error = '';
$success = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid request token";
    } else {
        // Get and sanitize inputs
        $full_name = sanitize($_POST['full_name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $phone = sanitize($_POST['phone'] ?? '');
        $role = $_POST['role'] ?? 'farmer';
        $farm_name = sanitize($_POST['farm_name'] ?? '');
        $farm_location = sanitize($_POST['farm_location'] ?? '');
        
        // Validate required fields
        if (empty($full_name)) {
            $error = "Full name is required";
        } elseif (empty($email)) {
            $error = "Email is required";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email format";
        } elseif (empty($password)) {
            $error = "Password is required";
        } elseif (strlen($password) < 8) {
            $error = "Password must be at least 8 characters long";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match";
        } elseif (empty($role)) {
            $error = "Role is required";
        } else {
            // Check if email already exists
            $stmt = $db->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = "Email already exists";
            } else {
                // Begin transaction
                $db->beginTransaction();
                
                try {
                    // Hash password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Insert user
                    $stmt = $db->prepare("
                        INSERT INTO users (
                            full_name, email, password, phone, role, 
                            farm_name, farm_location, created_at
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                    ");
                    
                    $stmt->execute([
                        $full_name, $email, $hashed_password, $phone, $role,
                        $farm_name, $farm_location
                    ]);
                    
                    $new_user_id = $db->lastInsertId();
                    
                    // Handle profile image upload
                    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
                        $upload_dir = APP_ROOT . '/assets/uploads/profiles/';
                        if (!file_exists($upload_dir)) {
                            mkdir($upload_dir, 0777, true);
                        }
                        
                        $ext = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
                        $filename = 'profile_' . $new_user_id . '_' . time() . '.' . $ext;
                        $upload_path = $upload_dir . $filename;
                        
                        if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
                            $stmt = $db->prepare("UPDATE users SET profile_image = ? WHERE user_id = ?");
                            $stmt->execute([$filename, $new_user_id]);
                        }
                    }
                    
                    $db->commit();
                    
                    // Log the action
                    logActivity($db, $_SESSION['user_id'], 'add', "Added new user: $full_name ($email)");
                    
                    $_SESSION['success'] = "User '$full_name' created successfully!";
                    header("Location: users.php");
                    exit();
                    
                } catch (Exception $e) {
                    $db->rollBack();
                    $error = "Failed to create user: " . $e->getMessage();
                }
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
        <!-- Navbar is in header.php -->
        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-user-plus"></i> Add New User</h1>
                    <p>Create a new user account</p>
                </div>
                <div class="header-right">
                    <a href="users.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Users
                    </a>
                </div>
            </div>

            <!-- Add User Form -->
            <div class="form-container" style="max-width: 800px; margin: 0 auto;">
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data" class="add-user-form">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                    <!-- Profile Picture -->
                    <div class="form-section">
                        <h3><i class="fas fa-camera"></i> Profile Picture</h3>
                        <div class="profile-picture-section">
                            <div class="image-upload-area" id="imageUploadArea">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Click to upload profile picture</p>
                                <small>Optional - JPG, PNG, GIF (Max 2MB)</small>
                                <input type="file" id="profile_image" name="profile_image" accept="image/*" style="display: none;">
                            </div>
                            <div id="imagePreview" style="display: none;">
                                <img src="" alt="Preview">
                                <button type="button" class="remove-image" onclick="removeImage()">&times;</button>
                            </div>
                        </div>
                    </div>

                    <!-- Account Information -->
                    <div class="form-section">
                        <h3><i class="fas fa-info-circle"></i> Account Information</h3>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="full_name">Full Name *</label>
                                <input type="text" id="full_name" name="full_name" 
                                       value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>" 
                                       required placeholder="Enter full name">
                            </div>
                            
                            <div class="form-group half">
                                <label for="email">Email Address *</label>
                                <input type="email" id="email" name="email" 
                                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                                       required placeholder="user@example.com">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group half">
                                <label for="password">Password *</label>
                                <input type="password" id="password" name="password" 
                                       required placeholder="Enter password">
                                <small class="form-hint">Min 8 characters</small>
                            </div>
                            
                            <div class="form-group half">
                                <label for="confirm_password">Confirm Password *</label>
                                <input type="password" id="confirm_password" name="confirm_password" 
                                       required placeholder="Confirm password">
                            </div>
                        </div>
                        
                        <div id="passwordMatchMessage" class="match-message"></div>
                    </div>

                    <!-- Personal Information -->
                    <div class="form-section">
                        <h3><i class="fas fa-user"></i> Personal Information</h3>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" 
                                       value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" 
                                       placeholder="+254 700 000 000">
                            </div>
                            
                            <div class="form-group half">
                                <label for="role">User Role *</label>
                                <select id="role" name="role" required>
                                    <option value="farmer" <?php echo (isset($_POST['role']) && $_POST['role'] == 'farmer') ? 'selected' : ''; ?>>Farmer</option>
                                    <option value="worker" <?php echo (isset($_POST['role']) && $_POST['role'] == 'worker') ? 'selected' : ''; ?>>Worker</option>
                                    <option value="admin" <?php echo (isset($_POST['role']) && $_POST['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Farm Information -->
                    <div class="form-section">
                        <h3><i class="fas fa-tractor"></i> Farm Information</h3>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="farm_name">Farm Name</label>
                                <input type="text" id="farm_name" name="farm_name" 
                                       value="<?php echo isset($_POST['farm_name']) ? htmlspecialchars($_POST['farm_name']) : ''; ?>" 
                                       placeholder="e.g., Green Acres Farm">
                            </div>
                            
                            <div class="form-group half">
                                <label for="farm_location">Farm Location</label>
                                <input type="text" id="farm_location" name="farm_location" 
                                       value="<?php echo isset($_POST['farm_location']) ? htmlspecialchars($_POST['farm_location']) : ''; ?>" 
                                       placeholder="e.g., Nakuru, Kenya">
                            </div>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            <i class="fas fa-save"></i> Create User
                        </button>
                        <a href="users.php" class="btn btn-outline">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Password match validation
document.getElementById('confirm_password').addEventListener('keyup', function() {
    const password = document.getElementById('password').value;
    const confirm = this.value;
    const messageDiv = document.getElementById('passwordMatchMessage');
    
    if (confirm) {
        if (password === confirm) {
            messageDiv.innerHTML = '<i class="fas fa-check-circle"></i> Passwords match';
            messageDiv.className = 'match-message match-success';
        } else {
            messageDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Passwords do not match';
            messageDiv.className = 'match-message match-error';
        }
    } else {
        messageDiv.innerHTML = '';
    }
});

// Image upload handling
document.getElementById('imageUploadArea').addEventListener('click', function() {
    document.getElementById('profile_image').click();
});

document.getElementById('profile_image').addEventListener('change', function(e) {
    if (this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('imageUploadArea').style.display = 'none';
            document.getElementById('imagePreview').style.display = 'block';
            document.getElementById('imagePreview').querySelector('img').src = e.target.result;
        };
        reader.readAsDataURL(this.files[0]);
    }
});

function removeImage() {
    document.getElementById('imageUploadArea').style.display = 'block';
    document.getElementById('imagePreview').style.display = 'none';
    document.getElementById('profile_image').value = '';
}

// Form submission loading
document.querySelector('form').addEventListener('submit', function(e) {
    const submitBtn = document.getElementById('submitBtn');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating...';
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

.form-section {
    margin-bottom: 30px;
    padding-bottom: 30px;
    border-bottom: 1px solid #f0f0f0;
}

.form-section:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.form-section h3 {
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 8px;
    color: #333;
}

.form-section h3 i {
    color: #2E7D32;
}

.form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 20px;
}

.form-group {
    flex: 1;
}

.form-group.half {
    flex: 1;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #555;
    font-weight: 500;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s;
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: #2E7D32;
    box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
}

.form-hint {
    display: block;
    margin-top: 5px;
    font-size: 0.8rem;
    color: #666;
    font-style: italic;
}

.match-message {
    margin-top: 10px;
    font-size: 0.9rem;
}

.match-success {
    color: #28a745;
}

.match-error {
    color: #dc3545;
}

.profile-picture-section {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 200px;
}

.image-upload-area {
    border: 2px dashed #e0e0e0;
    border-radius: 12px;
    padding: 40px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s;
    width: 100%;
    max-width: 400px;
}

.image-upload-area:hover {
    border-color: #2E7D32;
    background: #f8f9fa;
}

.image-upload-area i {
    font-size: 3rem;
    color: #999;
    margin-bottom: 10px;
}

.image-upload-area p {
    margin: 0 0 5px;
    color: #333;
    font-weight: 500;
}

.image-upload-area small {
    color: #999;
}

#imagePreview {
    position: relative;
    max-width: 200px;
    margin: 0 auto;
}

#imagePreview img {
    width: 100%;
    border-radius: 8px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
}

.remove-image {
    position: absolute;
    top: 5px;
    right: 5px;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: rgba(255,255,255,0.9);
    border: none;
    color: #dc3545;
    font-size: 1.2rem;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}

.remove-image:hover {
    background: #dc3545;
    color: #fff;
}

.form-actions {
    display: flex;
    gap: 15px;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 2px solid #f0f0f0;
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

.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.alert-error {
    background: #ffebee;
    color: #c62828;
    border-left: 4px solid #c62828;
}

@media (max-width: 768px) {
    .form-row {
        flex-direction: column;
        gap: 15px;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
    }
}
</style>

<?php include '../includes/footer.php'; ?>