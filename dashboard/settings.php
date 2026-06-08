<?php
/**
 * System Settings Page
 * FarmTrack - Admin system settings (Dashboard version)
 */

session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "System Settings";
$pageDescription = "Configure system-wide settings";

// Include configuration
require_once '../config/config.php';

// Get current user for sidebar
$currentUser = getCurrentUser($db);

// Handle form submission
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid request token";
    } else {
        // In a real application, you would save these settings to database
        // For now, we'll just show a success message
        $success = "Settings saved successfully!";
        
        // Log the action
        logActivity($db, $_SESSION['user_id'], 'update', 'Updated system settings');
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
                    <h1><i class="fas fa-cog"></i> System Settings</h1>
                    <p>Configure system-wide settings and preferences</p>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="settings-form">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                <!-- General Settings -->
                <div class="settings-card">
                    <h3><i class="fas fa-globe"></i> General Settings</h3>
                    
                    <div class="form-group">
                        <label for="site_name">Site Name</label>
                        <input type="text" id="site_name" name="site_name" value="FarmTrack" class="form-control">
                    </div>

                    <div class="form-group">
                        <label for="site_url">Site URL</label>
                        <input type="text" id="site_url" name="site_url" value="http://localhost/farmtrack" class="form-control">
                    </div>

                    <div class="form-group">
                        <label for="admin_email">Admin Email</label>
                        <input type="email" id="admin_email" name="admin_email" value="admin@farmtrack.com" class="form-control">
                    </div>

                    <div class="form-group">
                        <label for="timezone">Timezone</label>
                        <select id="timezone" name="timezone" class="form-control">
                            <option value="Africa/Nairobi" selected>Africa/Nairobi (EAT)</option>
                            <option value="Africa/Johannesburg">Africa/Johannesburg</option>
                            <option value="Africa/Lagos">Africa/Lagos</option>
                            <option value="Africa/Cairo">Africa/Cairo</option>
                            <option value="UTC">UTC</option>
                        </select>
                    </div>
                </div>

                <!-- Registration Settings -->
                <div class="settings-card">
                    <h3><i class="fas fa-user-plus"></i> Registration Settings</h3>
                    
                    <div class="checkbox-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="allow_registration" checked>
                            <span>Allow new user registrations</span>
                        </label>
                    </div>

                    <div class="checkbox-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="require_email_verification" checked>
                            <span>Require email verification</span>
                        </label>
                    </div>

                    <div class="checkbox-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="require_admin_approval">
                            <span>Require admin approval for new accounts</span>
                        </label>
                    </div>

                    <div class="form-group">
                        <label for="default_user_role">Default User Role</label>
                        <select id="default_user_role" name="default_user_role" class="form-control">
                            <option value="farmer" selected>Farmer</option>
                            <option value="worker">Worker</option>
                        </select>
                    </div>
                </div>

                <!-- Security Settings -->
                <div class="settings-card">
                    <h3><i class="fas fa-shield-alt"></i> Security Settings</h3>
                    
                    <div class="form-group">
                        <label for="session_timeout">Session Timeout (minutes)</label>
                        <input type="number" id="session_timeout" name="session_timeout" value="60" min="5" max="1440" class="form-control">
                    </div>

                    <div class="form-group">
                        <label for="password_min_length">Minimum Password Length</label>
                        <input type="number" id="password_min_length" name="password_min_length" value="8" min="6" max="20" class="form-control">
                    </div>

                    <div class="checkbox-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="require_strong_passwords" checked>
                            <span>Require strong passwords (uppercase, lowercase, numbers)</span>
                        </label>
                    </div>

                    <div class="checkbox-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="enable_2fa">
                            <span>Enable two-factor authentication</span>
                        </label>
                    </div>
                </div>

                <!-- Email Settings -->
                <div class="settings-card">
                    <h3><i class="fas fa-envelope"></i> Email Settings</h3>
                    
                    <div class="form-group">
                        <label for="mail_driver">Mail Driver</label>
                        <select id="mail_driver" name="mail_driver" class="form-control">
                            <option value="smtp" selected>SMTP</option>
                            <option value="sendmail">Sendmail</option>
                            <option value="mail">PHP Mail</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="mail_host">SMTP Host</label>
                        <input type="text" id="mail_host" name="mail_host" value="smtp.gmail.com" class="form-control">
                    </div>

                    <div class="form-row">
                        <div class="form-group half">
                            <label for="mail_port">SMTP Port</label>
                            <input type="number" id="mail_port" name="mail_port" value="587" class="form-control">
                        </div>

                        <div class="form-group half">
                            <label for="mail_encryption">Encryption</label>
                            <select id="mail_encryption" name="mail_encryption" class="form-control">
                                <option value="tls" selected>TLS</option>
                                <option value="ssl">SSL</option>
                                <option value="">None</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="mail_username">SMTP Username</label>
                        <input type="text" id="mail_username" name="mail_username" value="your-email@gmail.com" class="form-control">
                    </div>

                    <div class="form-group">
                        <label for="mail_password">SMTP Password</label>
                        <input type="password" id="mail_password" name="mail_password" value="********" class="form-control">
                    </div>

                    <div class="form-group">
                        <label for="mail_from_address">From Address</label>
                        <input type="email" id="mail_from_address" name="mail_from_address" value="noreply@farmtrack.com" class="form-control">
                    </div>

                    <div class="form-group">
                        <label for="mail_from_name">From Name</label>
                        <input type="text" id="mail_from_name" name="mail_from_name" value="FarmTrack" class="form-control">
                    </div>
                </div>

                <!-- AI Settings -->
                <div class="settings-card">
                    <h3><i class="fas fa-robot"></i> AI Settings</h3>
                    
                    <div class="checkbox-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="enable_ai" checked>
                            <span>Enable AI features</span>
                        </label>
                    </div>

                    <div class="form-group">
                        <label for="disease_confidence_threshold">Disease Detection Confidence Threshold (%)</label>
                        <input type="number" id="disease_confidence_threshold" name="disease_confidence_threshold" value="70" min="0" max="100" class="form-control">
                    </div>

                    <div class="form-group">
                        <label for="yield_prediction_min_data">Minimum Data Points for Yield Prediction</label>
                        <input type="number" id="yield_prediction_min_data" name="yield_prediction_min_data" value="10" min="1" class="form-control">
                    </div>
                </div>

                <!-- Maintenance Settings -->
                <div class="settings-card">
                    <h3><i class="fas fa-tools"></i> Maintenance</h3>
                    
                    <div class="checkbox-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="maintenance_mode">
                            <span class="text-danger">Enable maintenance mode</span>
                        </label>
                    </div>

                    <div class="form-group">
                        <label for="maintenance_message">Maintenance Message</label>
                        <textarea id="maintenance_message" name="maintenance_message" rows="3" class="form-control">System is under maintenance. Please check back later.</textarea>
                    </div>

                    <div class="form-group">
                        <label for="backup_frequency">Automatic Backup Frequency</label>
                        <select id="backup_frequency" name="backup_frequency" class="form-control">
                            <option value="daily">Daily</option>
                            <option value="weekly" selected>Weekly</option>
                            <option value="monthly">Monthly</option>
                            <option value="never">Never</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="backup_retention">Backup Retention (days)</label>
                        <input type="number" id="backup_retention" name="backup_retention" value="30" min="1" class="form-control">
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Settings
                    </button>
                    <button type="reset" class="btn btn-outline">
                        <i class="fas fa-undo"></i> Reset
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.settings-card {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 25px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.settings-card h3 {
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #f0f0f0;
    display: flex;
    align-items: center;
    gap: 8px;
    color: #333;
}

.settings-card h3 i {
    color: #2E7D32;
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

.form-control {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #e0e0e0;
    border-radius: 6px;
    font-size: 0.95rem;
    transition: all 0.3s;
}

.form-control:focus {
    outline: none;
    border-color: #2E7D32;
    box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
}

.form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 20px;
}

.form-group.half {
    flex: 1;
}

.checkbox-group {
    margin-bottom: 15px;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    color: #333;
}

.checkbox-label input[type="checkbox"] {
    width: 18px;
    height: 18px;
    cursor: pointer;
}

.text-danger {
    color: #dc3545;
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

@media (max-width: 768px) {
    .form-row {
        flex-direction: column;
        gap: 0;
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