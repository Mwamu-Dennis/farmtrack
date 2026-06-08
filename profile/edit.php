 <?php
/**
 * Edit Profile Page
 * FarmTrack - Edit user profile information
 */

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Edit Profile";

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
        // Get and sanitize inputs
        $full_name = sanitize($_POST['full_name'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $farm_name = sanitize($_POST['farm_name'] ?? '');
        $farm_location = sanitize($_POST['farm_location'] ?? '');
        
        // Validate required fields
        if (empty($full_name)) {
            $error = "Full name is required";
        } else {
            // Handle profile image upload
            $profile_image = $currentUser['profile_image'];
            
            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
                $upload_dir = APP_ROOT . '/assets/uploads/profiles/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $ext = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
                $filename = 'profile_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
                $upload_path = $upload_dir . $filename;
                
                // Delete old image if exists
                if (!empty($currentUser['profile_image']) && file_exists($upload_dir . $currentUser['profile_image'])) {
                    unlink($upload_dir . $currentUser['profile_image']);
                }
                
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
                    $profile_image = $filename;
                }
            }
            
            // Update database
            $stmt = $db->prepare("
                UPDATE users 
                SET full_name = ?, phone = ?, farm_name = ?, farm_location = ?, profile_image = ?
                WHERE user_id = ?
            ");
            
            if ($stmt->execute([$full_name, $phone, $farm_name, $farm_location, $profile_image, $_SESSION['user_id']])) {
                // Update session name
                $_SESSION['user_name'] = $full_name;
                
                // Log activity
                logActivity($db, $_SESSION['user_id'], 'update', 'Updated profile information');
                
                $_SESSION['success'] = "Profile updated successfully!";
                header("Location: index.php");
                exit();
            } else {
                $error = "Failed to update profile. Please try again.";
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

        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-user-edit"></i> Edit Profile</h1>
                    <p>Update your personal information</p>
                </div>
                <div class="header-right">
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Profile
                    </a>
                </div>
            </div>

            <!-- Edit Profile Form -->
            <div class="form-container">
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data" class="profile-form">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                    <div class="form-section">
                        <h3>Profile Picture</h3>
                        <div class="profile-picture-section">
                            <div class="current-picture">
                                <?php if (!empty($currentUser['profile_image'])): ?>
                                    <img src="../assets/uploads/profiles/<?php echo $currentUser['profile_image']; ?>" alt="Current Profile Picture">
                                <?php else: ?>
                                    <div class="avatar-placeholder">
                                        <?php 
                                        $initials = '';
                                        $name_parts = explode(' ', $currentUser['full_name']);
                                        foreach ($name_parts as $part) {
                                            $initials .= strtoupper(substr($part, 0, 1));
                                        }
                                        echo $initials ?: 'U';
                                        ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="picture-upload">
                                <label for="profile_image" class="btn btn-outline">
                                    <i class="fas fa-camera"></i> Change Photo
                                </label>
                                <input type="file" id="profile_image" name="profile_image" accept="image/*" style="display: none;">
                                <p class="upload-hint">Recommended: Square JPG or PNG, max 2MB</p>
                                <div id="imagePreview" style="display: none;"></div>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3>Personal Information</h3>
                        
                        <div class="form-group">
                            <label for="full_name">Full Name *</label>
                            <input type="text" 
                                   id="full_name" 
                                   name="full_name" 
                                   value="<?php echo $currentUser['full_name']; ?>" 
                                   required
                                   placeholder="Enter your full name">
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" 
                                   id="email" 
                                   value="<?php echo $currentUser['email']; ?>" 
                                   class="readonly-field"
                                   readonly
                                   disabled>
                            <small class="form-note">Email cannot be changed. Contact support if needed.</small>
                        </div>

                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" 
                                   id="phone" 
                                   name="phone" 
                                   value="<?php echo htmlspecialchars($currentUser['phone'] ?? ''); ?>" 
                                   placeholder="e.g., +254 700 000 000">
                        </div>
                    </div>

                    <div class="form-section">
                        <h3>Farm Information</h3>
                        
                        <div class="form-group">
                            <label for="farm_name">Farm Name</label>
                            <input type="text" 
                                   id="farm_name" 
                                   name="farm_name" 
                                   value="<?php echo htmlspecialchars($currentUser['farm_name'] ?? ''); ?>" 
                                   placeholder="e.g., Green Acres Farm">
                        </div>

                        <div class="form-group">
                            <label for="farm_location">Farm Location</label>
                            <input type="text" 
                                   id="farm_location" 
                                   name="farm_location" 
                                   value="<?php echo htmlspecialchars($currentUser['farm_location'] ?? ''); ?>" 
                                   placeholder="e.g., Nakuru, Kenya">
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                        <a href="index.php" class="btn btn-outline">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Image upload preview
document.getElementById('profile_image').addEventListener('change', function(e) {
    if (this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('imagePreview');
            preview.innerHTML = '<img src="' + e.target.result + '" alt="Preview">';
            preview.style.display = 'block';
            
            // Hide current picture
            document.querySelector('.current-picture').style.opacity = '0.5';
        };
        reader.readAsDataURL(this.files[0]);
    }
});

// Trigger file input when button is clicked
document.querySelector('.btn-outline').addEventListener('click', function(e) {
    e.preventDefault();
    document.getElementById('profile_image').click();
});

// Form submission
document.querySelector('form').addEventListener('submit', function(e) {
    const submitBtn = document.getElementById('submitBtn');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    submitBtn.disabled = true;
});
</script>

<style>
.form-container {
    background: #fff;
    border-radius: 12px;
    padding: 30px;
    box-shadow: var(--card-shadow);
}

.profile-picture-section {
    display: flex;
    align-items: center;
    gap: 30px;
    flex-wrap: wrap;
}

.current-picture {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    overflow: hidden;
    border: 3px solid var(--primary-light);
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
    background: var(--gradient-primary);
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

.upload-hint {
    margin-top: 10px;
    color: #666;
    font-size: 0.85rem;
}

#imagePreview {
    margin-top: 15px;
    max-width: 200px;
}

#imagePreview img {
    width: 100%;
    border-radius: 8px;
    border: 2px solid var(--primary);
}

.readonly-field {
    background: #f8f9fa;
    cursor: not-allowed;
}

.form-note {
    display: block;
    margin-top: 5px;
    color: #666;
    font-size: 0.8rem;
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
    color: #333;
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

.form-group input {
    width: 100%;
    padding: 12px;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s;
}

.form-group input:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
}

.form-actions {
    display: flex;
    gap: 15px;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #f0f0f0;
}

@media (max-width: 768px) {
    .profile-picture-section {
        flex-direction: column;
        text-align: center;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .form-actions .btn {
        width: 100%;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
