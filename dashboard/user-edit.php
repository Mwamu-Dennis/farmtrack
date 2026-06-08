<?php
/**
 * Edit User Page
 * FarmTrack - Admin edit user
 */

session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Edit User";
$pageDescription = "Edit user information";

// Include configuration
require_once '../config/config.php';

// Check if user ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "No user ID provided";
    header("Location: users.php");
    exit();
}

$user_id = (int)$_GET['id'];

// Get user details
$stmt = $db->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION['error'] = "User not found";
    header("Location: users.php");
    exit();
}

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
        $phone = sanitize($_POST['phone'] ?? '');
        $farm_name = sanitize($_POST['farm_name'] ?? '');
        $farm_location = sanitize($_POST['farm_location'] ?? '');
        $role = $_POST['role'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Validate required fields
        if (empty($full_name)) {
            $error = "Full name is required";
        } elseif (empty($email)) {
            $error = "Email is required";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email format";
        } elseif (empty($role)) {
            $error = "Role is required";
        } elseif (!empty($new_password) && strlen($new_password) < 8) {
            $error = "Password must be at least 8 characters long";
        } elseif (!empty($new_password) && $new_password !== $confirm_password) {
            $error = "Passwords do not match";
        } else {
            // Check if email already exists for another user
            $stmt = $db->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
            $stmt->execute([$email, $user_id]);
            if ($stmt->fetch()) {
                $error = "Email already exists for another user";
            } else {
                // Begin transaction
                $db->beginTransaction();
                
                try {
                    // Update user information
                    $sql = "UPDATE users SET full_name = ?, email = ?, phone = ?, farm_name = ?, farm_location = ?, role = ? WHERE user_id = ?";
                    $params = [$full_name, $email, $phone, $farm_name, $farm_location, $role, $user_id];
                    
                    // Update password if provided
                    if (!empty($new_password)) {
                        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                        $sql = "UPDATE users SET full_name = ?, email = ?, phone = ?, farm_name = ?, farm_location = ?, role = ?, password = ? WHERE user_id = ?";
                        $params = [$full_name, $email, $phone, $farm_name, $farm_location, $role, $hashed_password, $user_id];
                    }
                    
                    $stmt = $db->prepare($sql);
                    $stmt->execute($params);
                    
                    // Handle profile image upload
                    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
                        $upload_dir = APP_ROOT . '/assets/uploads/profiles/';
                        if (!file_exists($upload_dir)) {
                            mkdir($upload_dir, 0777, true);
                        }
                        
                        $ext = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
                        $filename = 'profile_' . $user_id . '_' . time() . '.' . $ext;
                        $upload_path = $upload_dir . $filename;
                        
                        // Delete old image if exists
                        if (!empty($user['profile_image']) && file_exists($upload_dir . $user['profile_image'])) {
                            unlink($upload_dir . $user['profile_image']);
                        }
                        
                        if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
                            $stmt = $db->prepare("UPDATE users SET profile_image = ? WHERE user_id = ?");
                            $stmt->execute([$filename, $user_id]);
                        }
                    }
                    
                    $db->commit();
                    
                    logActivity($db, $_SESSION['user_id'], 'update', "Updated user: $full_name");
                    $_SESSION['success'] = "User updated successfully!";
                    header("Location: user-view.php?id=$user_id");
                    exit();
                    
                } catch (Exception $e) {
                    $db->rollBack();
                    $error = "Failed to update user: " . $e->getMessage();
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
        <!-- Navbar is already in header.php -->
        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-user-edit"></i> Edit User</h1>
                    <p>Editing: <?php echo htmlspecialchars($user['full_name']); ?></p>
                </div>
                <div class="header-right">
                    <a href="user-view.php?id=<?php echo $user_id; ?>" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to User
                    </a>
                </div>
            </div>

            <!-- Edit Form -->
            <div class="form-container" style="max-width: 800px; margin: 0 auto;">
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data" class="edit-form">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                    <!-- Profile Picture -->
                    <div class="form-section">
                        <h3><i class="fas fa-camera"></i> Profile Picture</h3>
                        <div class="profile-picture-section">
                            <div class="current-picture">
                                <?php if (!empty($user['profile_image'])): ?>
                                    <img src="../assets/uploads/profiles/<?php echo $user['profile_image']; ?>" alt="Current">
                                <?php else: ?>
                                    <div class="avatar-placeholder">
                                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="picture-upload">
                                <label for="profile_image" class="btn btn-outline">
                                    <i class="fas fa-upload"></i> Change Photo
                                </label>
                                <input type="file" id="profile_image" name="profile_image" accept="image/*" style="display: none;">
                                <p class="form-hint">Max size: 2MB. Supported: JPG, PNG, GIF</p>
                                <div id="imagePreview" style="display: none;"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Basic Information -->
                    <div class="form-section">
                        <h3><i class="fas fa-info-circle"></i> Basic Information</h3>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="full_name">Full Name *</label>
                                <input type="text" id="full_name" name="full_name" 
                                       value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                            </div>
                            
                            <div class="form-group half">
                                <label for="email">Email Address *</label>
                                <input type="email" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group half">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group half">
                                <label for="role">User Role *</label>
                                <select id="role" name="role" required>
                                    <option value="farmer" <?php echo $user['role'] == 'farmer' ? 'selected' : ''; ?>>Farmer</option>
                                    <option value="worker" <?php echo $user['role'] == 'worker' ? 'selected' : ''; ?>>Worker</option>
                                    <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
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
                                       value="<?php echo htmlspecialchars($user['farm_name'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group half">
                                <label for="farm_location">Farm Location</label>
                                <input type="text" id="farm_location" name="farm_location" 
                                       value="<?php echo htmlspecialchars($user['farm_location'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Change Password -->
                    <div class="form-section">
                        <h3><i class="fas fa-lock"></i> Change Password</h3>
                        <p class="form-hint">Leave blank to keep current password</p>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="new_password">New Password</label>
                                <input type="password" id="new_password" name="new_password" 
                                       placeholder="Enter new password">
                            </div>
                            
                            <div class="form-group half">
                                <label for="confirm_password">Confirm Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" 
                                       placeholder="Confirm new password">
                            </div>
                        </div>
                        
                        <div id="passwordMatchMessage" class="match-message"></div>
                    </div>

                    <!-- Form Actions -->
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                        <a href="user-view.php?id=<?php echo $user_id; ?>" class="btn btn-outline">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Password match validation
document.getElementById('confirm_password').addEventListener('keyup', function() {
    const password = document.getElementById('new_password').value;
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

// Image preview
document.getElementById('profile_image').addEventListener('change', function(e) {
    if (this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('imagePreview');
            preview.innerHTML = '<img src="' + e.target.result + '" alt="Preview">';
            preview.style.display = 'block';
            document.querySelector('.current-picture').style.opacity = '0.5';
        };
        reader.readAsDataURL(this.files[0]);
    }
});

// Trigger file input
document.querySelector('.btn-outline').addEventListener('click', function(e) {
    e.preventDefault();
    document.getElementById('profile_image').click();
});

// Form submission loading
document.querySelector('form').addEventListener('submit', function(e) {
    const submitBtn = this.querySelector('button[type="submit"]');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    submitBtn.disabled = true;
});
</script>

<style>
.form-container {
    background: #fff;
    border-radius: 12px;
    padding: 30px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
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

.profile-picture-section {
    display: flex;
    align-items: center;
    gap: 30px;
    flex-wrap: wrap;
}

.current-picture {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    overflow: hidden;
    border: 3px solid #2E7D32;
    transition: opacity 0.3s;
}

.current-picture img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.avatar-placeholder {
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, #2E7D32 0%, #1B5E20 100%);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 3rem;
    font-weight: 600;
}

.picture-upload {
    flex: 1;
}

.form-hint {
    display: block;
    margin-top: 5px;
    color: #666;
    font-size: 0.85rem;
    font-style: italic;
}

#imagePreview {
    margin-top: 15px;
    max-width: 200px;
}

#imagePreview img {
    width: 100%;
    border-radius: 8px;
    border: 2px solid #2E7D32;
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
    border: 2px solid #2E7D32;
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
    
    .profile-picture-section {
        flex-direction: column;
        text-align: center;
    }
}
</style>

<?php include '../includes/footer.php'; ?>