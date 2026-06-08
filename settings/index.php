<?php
/**
 * Settings Page
 * FarmTrack - User settings and preferences
 */

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Settings";

// Include configuration
require_once '../config/config.php';

// Get current user
$currentUser = getCurrentUser($db);

// Get user preferences from database
$preferences = [];
if (!empty($currentUser['ai_preferences'])) {
    $preferences = json_decode($currentUser['ai_preferences'], true);
}

// Default preferences if not set
$default_preferences = [
    'enable_alerts' => true,
    'enable_disease' => true,
    'enable_yield' => true,
    'enable_weather' => true,
    'notification_frequency' => 'daily',
    'email_notifications' => true,
    'browser_notifications' => false,
    'sms_notifications' => false,
    'profile_public' => true,
    'share_data' => false,
    'activity_log' => true
];

// Merge with defaults
$preferences = array_merge($default_preferences, $preferences);

$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid request token";
    } else {
        
        // =====================================================
        // SAVE AI PREFERENCES
        // =====================================================
        if (isset($_POST['action']) && $_POST['action'] == 'ai_preferences') {
            $ai_preferences = [
                'enable_alerts' => isset($_POST['enable_alerts']),
                'enable_disease' => isset($_POST['enable_disease']),
                'enable_yield' => isset($_POST['enable_yield']),
                'enable_weather' => isset($_POST['enable_weather']),
                'notification_frequency' => $_POST['notification_frequency'] ?? 'daily'
            ];
            
            // Merge with existing preferences
            $new_preferences = array_merge($preferences, $ai_preferences);
            
            $stmt = $db->prepare("UPDATE users SET ai_preferences = ? WHERE user_id = ?");
            if ($stmt->execute([json_encode($new_preferences), $_SESSION['user_id']])) {
                $success = "AI preferences saved successfully!";
                // Refresh preferences
                $preferences = $new_preferences;
            } else {
                $error = "Failed to save preferences.";
            }
        }
        
        // =====================================================
        // SAVE NOTIFICATION SETTINGS
        // =====================================================
        elseif (isset($_POST['action']) && $_POST['action'] == 'notification_settings') {
            $notification_settings = [
                'email_notifications' => isset($_POST['email_notifications']),
                'browser_notifications' => isset($_POST['browser_notifications']),
                'sms_notifications' => isset($_POST['sms_notifications']),
                'notification_email' => sanitize($_POST['notification_email'] ?? $currentUser['email']),
                'notification_phone' => sanitize($_POST['notification_phone'] ?? $currentUser['phone']),
                'alert_types' => isset($_POST['alert_types']) ? $_POST['alert_types'] : [],
                'quiet_hours_enabled' => isset($_POST['quiet_hours_enabled']),
                'quiet_hours_start' => $_POST['quiet_hours_start'] ?? '22:00',
                'quiet_hours_end' => $_POST['quiet_hours_end'] ?? '07:00'
            ];
            
            // Merge with existing preferences
            $new_preferences = array_merge($preferences, $notification_settings);
            
            $stmt = $db->prepare("UPDATE users SET ai_preferences = ? WHERE user_id = ?");
            if ($stmt->execute([json_encode($new_preferences), $_SESSION['user_id']])) {
                $success = "Notification settings saved successfully!";
                $preferences = $new_preferences;
            } else {
                $error = "Failed to save notification settings.";
            }
        }
        
        // =====================================================
        // SAVE PRIVACY SETTINGS
        // =====================================================
        elseif (isset($_POST['action']) && $_POST['action'] == 'privacy_settings') {
            $privacy_settings = [
                'profile_public' => isset($_POST['profile_public']),
                'share_data' => isset($_POST['share_data']),
                'activity_log' => isset($_POST['activity_log']),
                'show_in_directory' => isset($_POST['show_in_directory']),
                'allow_research' => isset($_POST['allow_research'])
            ];
            
            $new_preferences = array_merge($preferences, $privacy_settings);
            
            $stmt = $db->prepare("UPDATE users SET ai_preferences = ? WHERE user_id = ?");
            if ($stmt->execute([json_encode($new_preferences), $_SESSION['user_id']])) {
                $success = "Privacy settings saved successfully!";
                $preferences = $new_preferences;
            } else {
                $error = "Failed to save privacy settings.";
            }
        }
        
        // =====================================================
        // DELETE ACCOUNT
        // =====================================================
        elseif (isset($_POST['action']) && $_POST['action'] == 'delete_account') {
            $confirm = $_POST['confirm_delete'] ?? '';
            if ($confirm == 'DELETE') {
                $db->beginTransaction();
                try {
                    // Delete user data (cascade should handle related tables)
                    $stmt = $db->prepare("DELETE FROM users WHERE user_id = ?");
                    $stmt->execute([$_SESSION['user_id']]);
                    
                    $db->commit();
                    
                    // Log out
                    session_destroy();
                    header("Location: ../index.php?msg=account_deleted");
                    exit();
                } catch (Exception $e) {
                    $db->rollBack();
                    $error = "Failed to delete account. Please contact support.";
                }
            } else {
                $error = "Please type DELETE to confirm account deletion.";
            }
        }
    }
}

// Get notification statistics
$stmt = $db->prepare("SELECT COUNT(*) as unread FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$_SESSION['user_id']]);
$unread_notifications = $stmt->fetch()['unread'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM notifications WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total_notifications = $stmt->fetch()['total'];

// Get recent notifications for preview
$stmt = $db->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id']]);
$recent_notifications = $stmt->fetchAll();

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
                    <h1><i class="fas fa-cog"></i> Settings</h1>
                    <p>Manage your account preferences and notifications</p>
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

            <!-- Settings Tabs -->
            <div class="settings-tabs">
                <button class="tab-btn active" onclick="showTab('preferences')">
                    <i class="fas fa-robot"></i> AI Preferences
                </button>
                <button class="tab-btn" onclick="showTab('notifications')">
                    <i class="fas fa-bell"></i> Notifications
                    <?php if ($unread_notifications > 0): ?>
                        <span class="tab-badge"><?php echo $unread_notifications; ?></span>
                    <?php endif; ?>
                </button>
                <button class="tab-btn" onclick="showTab('privacy')">
                    <i class="fas fa-shield-alt"></i> Privacy
                </button>
                <button class="tab-btn" onclick="showTab('danger')">
                    <i class="fas fa-exclamation-triangle"></i> Danger Zone
                </button>
            </div>

            <!-- ===================================================== -->
            <!-- TAB 1: AI PREFERENCES -->
            <!-- ===================================================== -->
            <div id="preferences" class="tab-content active">
                <div class="settings-card">
                    <h3><i class="fas fa-robot"></i> AI Preferences</h3>
                    
                    <form method="POST" action="" class="settings-form">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="action" value="ai_preferences">
                        
                        <div class="preference-group">
                            <label class="preference-item">
                                <input type="checkbox" name="enable_alerts" <?php echo $preferences['enable_alerts'] ? 'checked' : ''; ?>>
                                <span class="preference-text">
                                    <strong>Enable Alerts</strong>
                                    <small>Receive notifications for important updates</small>
                                </span>
                            </label>
                            
                            <label class="preference-item">
                                <input type="checkbox" name="enable_disease" <?php echo $preferences['enable_disease'] ? 'checked' : ''; ?>>
                                <span class="preference-text">
                                    <strong>Disease Detection</strong>
                                    <small>Get alerts about potential disease risks</small>
                                </span>
                            </label>
                            
                            <label class="preference-item">
                                <input type="checkbox" name="enable_yield" <?php echo $preferences['enable_yield'] ? 'checked' : ''; ?>>
                                <span class="preference-text">
                                    <strong>Yield Predictions</strong>
                                    <small>Receive yield forecasts for your crops</small>
                                </span>
                            </label>
                            
                            <label class="preference-item">
                                <input type="checkbox" name="enable_weather" <?php echo $preferences['enable_weather'] ? 'checked' : ''; ?>>
                                <span class="preference-text">
                                    <strong>Weather Alerts</strong>
                                    <small>Get notified about severe weather</small>
                                </span>
                            </label>
                        </div>
                        
                        <div class="form-group">
                            <label for="notification_frequency">Notification Frequency</label>
                            <select id="notification_frequency" name="notification_frequency">
                                <option value="instant" <?php echo $preferences['notification_frequency'] == 'instant' ? 'selected' : ''; ?>>Instant</option>
                                <option value="daily" <?php echo $preferences['notification_frequency'] == 'daily' ? 'selected' : ''; ?>>Daily Digest</option>
                                <option value="weekly" <?php echo $preferences['notification_frequency'] == 'weekly' ? 'selected' : ''; ?>>Weekly Summary</option>
                            </select>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save AI Preferences
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ===================================================== -->
            <!-- TAB 2: NOTIFICATIONS (FIXED - WAS BLANK) -->
            <!-- ===================================================== -->
            <div id="notifications" class="tab-content">
                <div class="settings-card">
                    <h3><i class="fas fa-bell"></i> Notification Settings</h3>
                    
                    <!-- Notification Summary Cards -->
                    <div class="notification-summary">
                        <div class="summary-stat">
                            <span class="stat-value"><?php echo $total_notifications; ?></span>
                            <span class="stat-label">Total Notifications</span>
                        </div>
                        <div class="summary-stat">
                            <span class="stat-value"><?php echo $unread_notifications; ?></span>
                            <span class="stat-label">Unread</span>
                        </div>
                        <div class="summary-stat">
                            <button class="btn btn-sm btn-outline" onclick="markAllAsRead()">
                                <i class="fas fa-check-double"></i> Mark All Read
                            </button>
                        </div>
                    </div>
                    
                    <!-- Notification Methods Form -->
                    <form method="POST" action="" class="settings-form">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="action" value="notification_settings">
                        
                        <div class="form-section">
                            <h4>Notification Methods</h4>
                            
                            <div class="preference-group">
                                <label class="preference-item">
                                    <input type="checkbox" name="email_notifications" <?php echo $preferences['email_notifications'] ? 'checked' : ''; ?>>
                                    <span class="preference-text">
                                        <strong>Email Notifications</strong>
                                        <small>Receive updates via email</small>
                                    </span>
                                </label>
                                
                                <div class="notification-email-field" id="email_field" style="<?php echo $preferences['email_notifications'] ? 'display: block;' : 'display: none;'; ?>">
                                    <label for="notification_email">Notification Email</label>
                                    <input type="email" 
                                           id="notification_email" 
                                           name="notification_email" 
                                           value="<?php echo htmlspecialchars($preferences['notification_email'] ?? $currentUser['email']); ?>" 
                                           class="form-control">
                                </div>
                                
                                <label class="preference-item">
                                    <input type="checkbox" name="browser_notifications" <?php echo $preferences['browser_notifications'] ? 'checked' : ''; ?>>
                                    <span class="preference-text">
                                        <strong>Browser Notifications</strong>
                                        <small>Show desktop notifications</small>
                                    </span>
                                </label>
                                
                                <label class="preference-item">
                                    <input type="checkbox" name="sms_notifications" <?php echo $preferences['sms_notifications'] ? 'checked' : ''; ?>>
                                    <span class="preference-text">
                                        <strong>SMS Alerts</strong>
                                        <small>Get text messages for urgent alerts</small>
                                    </span>
                                </label>
                                
                                <div class="notification-phone-field" id="phone_field" style="<?php echo $preferences['sms_notifications'] ? 'display: block;' : 'display: none;'; ?>">
                                    <label for="notification_phone">Phone Number for SMS</label>
                                    <input type="tel" 
                                           id="notification_phone" 
                                           name="notification_phone" 
                                           value="<?php echo htmlspecialchars($preferences['notification_phone'] ?? $currentUser['phone']); ?>" 
                                           class="form-control"
                                           placeholder="+254 700 000 000">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h4>Alert Types</h4>
                            
                            <div class="alert-types-grid">
                                <label class="alert-type">
                                    <input type="checkbox" name="alert_types[]" value="crop" 
                                           <?php echo in_array('crop', $preferences['alert_types'] ?? ['crop']) ? 'checked' : ''; ?>>
                                    <i class="fas fa-seedling"></i>
                                    <span>Crop Alerts</span>
                                </label>
                                
                                <label class="alert-type">
                                    <input type="checkbox" name="alert_types[]" value="livestock"
                                           <?php echo in_array('livestock', $preferences['alert_types'] ?? ['livestock']) ? 'checked' : ''; ?>>
                                    <i class="fas fa-cow"></i>
                                    <span>Livestock Alerts</span>
                                </label>
                                
                                <label class="alert-type">
                                    <input type="checkbox" name="alert_types[]" value="inventory"
                                           <?php echo in_array('inventory', $preferences['alert_types'] ?? ['inventory']) ? 'checked' : ''; ?>>
                                    <i class="fas fa-box"></i>
                                    <span>Inventory Alerts</span>
                                </label>
                                
                                <label class="alert-type">
                                    <input type="checkbox" name="alert_types[]" value="financial"
                                           <?php echo in_array('financial', $preferences['alert_types'] ?? ['financial']) ? 'checked' : ''; ?>>
                                    <i class="fas fa-chart-line"></i>
                                    <span>Financial Alerts</span>
                                </label>
                                
                                <label class="alert-type">
                                    <input type="checkbox" name="alert_types[]" value="weather"
                                           <?php echo in_array('weather', $preferences['alert_types'] ?? ['weather']) ? 'checked' : ''; ?>>
                                    <i class="fas fa-cloud-sun-rain"></i>
                                    <span>Weather Alerts</span>
                                </label>
                                
                                <label class="alert-type">
                                    <input type="checkbox" name="alert_types[]" value="task"
                                           <?php echo in_array('task', $preferences['alert_types'] ?? ['task']) ? 'checked' : ''; ?>>
                                    <i class="fas fa-tasks"></i>
                                    <span>Task Reminders</span>
                                </label>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h4>Quiet Hours</h4>
                            
                            <label class="preference-item">
                                <input type="checkbox" name="quiet_hours_enabled" id="quiet_hours_enabled" 
                                       <?php echo $preferences['quiet_hours_enabled'] ?? false ? 'checked' : ''; ?>>
                                <span class="preference-text">
                                    <strong>Enable Quiet Hours</strong>
                                    <small>Do not disturb during specified hours</small>
                                </span>
                            </label>
                            
                            <div id="quiet_hours_fields" style="<?php echo ($preferences['quiet_hours_enabled'] ?? false) ? 'display: flex;' : 'display: none;'; ?>">
                                <div class="form-group half">
                                    <label for="quiet_hours_start">Start Time</label>
                                    <input type="time" 
                                           id="quiet_hours_start" 
                                           name="quiet_hours_start" 
                                           value="<?php echo $preferences['quiet_hours_start'] ?? '22:00'; ?>">
                                </div>
                                
                                <div class="form-group half">
                                    <label for="quiet_hours_end">End Time</label>
                                    <input type="time" 
                                           id="quiet_hours_end" 
                                           name="quiet_hours_end" 
                                           value="<?php echo $preferences['quiet_hours_end'] ?? '07:00'; ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Notification Settings
                            </button>
                        </div>
                    </form>
                    
                    <!-- Recent Notifications Preview -->
                    <div class="recent-notifications">
                        <h4><i class="fas fa-history"></i> Recent Notifications</h4>
                        
                        <?php if (empty($recent_notifications)): ?>
                            <p class="text-muted">No notifications yet.</p>
                        <?php else: ?>
                            <div class="notification-list">
                                <?php foreach ($recent_notifications as $note): ?>
                                <div class="notification-item <?php echo $note['is_read'] ? '' : 'unread'; ?>">
                                    <div class="notification-icon type-<?php echo $note['type']; ?>">
                                        <i class="fas fa-<?php 
                                            echo $note['type'] == 'success' ? 'check-circle' : 
                                                ($note['type'] == 'warning' ? 'exclamation-triangle' : 
                                                ($note['type'] == 'alert' ? 'bell' : 'info-circle')); 
                                        ?>"></i>
                                    </div>
                                    <div class="notification-content">
                                        <h5><?php echo htmlspecialchars($note['title']); ?></h5>
                                        <p><?php echo htmlspecialchars($note['message']); ?></p>
                                        <span class="notification-time"><?php echo timeAgo($note['created_at']); ?></span>
                                    </div>
                                    <?php if (!$note['is_read']): ?>
                                        <button class="mark-read" onclick="markAsRead(<?php echo $note['notification_id']; ?>)">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="view-all-link">
                                <a href="../notifications/index.php" class="btn btn-link">
                                    View All Notifications <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- ===================================================== -->
            <!-- TAB 3: PRIVACY SETTINGS -->
            <!-- ===================================================== -->
            <div id="privacy" class="tab-content">
                <div class="settings-card">
                    <h3><i class="fas fa-shield-alt"></i> Privacy Settings</h3>
                    
                    <form method="POST" action="" class="settings-form">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="action" value="privacy_settings">
                        
                        <div class="preference-group">
                            <label class="preference-item">
                                <input type="checkbox" name="profile_public" <?php echo $preferences['profile_public'] ? 'checked' : ''; ?>>
                                <span class="preference-text">
                                    <strong>Public Profile</strong>
                                    <small>Allow other farmers to see your farm profile</small>
                                </span>
                            </label>
                            
                            <label class="preference-item">
                                <input type="checkbox" name="show_in_directory" <?php echo $preferences['show_in_directory'] ?? true ? 'checked' : ''; ?>>
                                <span class="preference-text">
                                    <strong>Show in Farmer Directory</strong>
                                    <small>Let others find your farm in the directory</small>
                                </span>
                            </label>
                            
                            <label class="preference-item">
                                <input type="checkbox" name="share_data" <?php echo $preferences['share_data'] ? 'checked' : ''; ?>>
                                <span class="preference-text">
                                    <strong>Share Anonymous Data</strong>
                                    <small>Help improve AI models with anonymized farm data</small>
                                </span>
                            </label>
                            
                            <label class="preference-item">
                                <input type="checkbox" name="allow_research" <?php echo $preferences['allow_research'] ?? false ? 'checked' : ''; ?>>
                                <span class="preference-text">
                                    <strong>Allow Research Use</strong>
                                    <small>Allow your anonymized data to be used in agricultural research</small>
                                </span>
                            </label>
                            
                            <label class="preference-item">
                                <input type="checkbox" name="activity_log" <?php echo $preferences['activity_log'] ? 'checked' : ''; ?>>
                                <span class="preference-text">
                                    <strong>Activity Log</strong>
                                    <small>Keep a log of your farm activities</small>
                                </span>
                            </label>
                        </div>
                        
                        <div class="data-export">
                            <h4><i class="fas fa-download"></i> Download Your Data</h4>
                            <p>Get a copy of all your farm data in JSON format</p>
                            <button type="button" class="btn btn-outline" onclick="exportData()">
                                <i class="fas fa-download"></i> Export Data
                            </button>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Privacy Settings
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ===================================================== -->
            <!-- TAB 4: DANGER ZONE -->
            <!-- ===================================================== -->
            <div id="danger" class="tab-content">
                <div class="settings-card danger-zone">
                    <h3><i class="fas fa-exclamation-triangle"></i> Danger Zone</h3>
                    
                    <form method="POST" action="" class="settings-form" onsubmit="return confirmDelete()">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="action" value="delete_account">
                        
                        <div class="warning-message">
                            <i class="fas fa-skull-crossbones"></i>
                            <div>
                                <h4>Delete Account</h4>
                                <p>Once you delete your account, there is no going back. All your farm data will be permanently removed.</p>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_delete">Type <strong>DELETE</strong> to confirm</label>
                            <input type="text" id="confirm_delete" name="confirm_delete" placeholder="DELETE" required>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-danger">
                                <i class="fas fa-trash"></i> Permanently Delete Account
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// =====================================================
// TAB NAVIGATION
// =====================================================
function showTab(tabName) {
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Remove active class from all buttons
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    
    // Show selected tab
    document.getElementById(tabName).classList.add('active');
    
    // Add active class to clicked button
    event.currentTarget.classList.add('active');
}

// =====================================================
// NOTIFICATION FUNCTIONS
// =====================================================
document.addEventListener('DOMContentLoaded', function() {
    // Show/hide email field based on checkbox
    const emailCheckbox = document.querySelector('input[name="email_notifications"]');
    const smsCheckbox = document.querySelector('input[name="sms_notifications"]');
    const quietHoursCheckbox = document.getElementById('quiet_hours_enabled');
    
    if (emailCheckbox) {
        emailCheckbox.addEventListener('change', function() {
            document.getElementById('email_field').style.display = this.checked ? 'block' : 'none';
        });
    }
    
    if (smsCheckbox) {
        smsCheckbox.addEventListener('change', function() {
            document.getElementById('phone_field').style.display = this.checked ? 'block' : 'none';
        });
    }
    
    if (quietHoursCheckbox) {
        quietHoursCheckbox.addEventListener('change', function() {
            document.getElementById('quiet_hours_fields').style.display = this.checked ? 'flex' : 'none';
        });
    }
});

function markAsRead(notificationId) {
    fetch('../api/mark-notification-read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ notification_id: notificationId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        }
    });
}

function markAllAsRead() {
    fetch('../api/mark-all-notifications-read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        }
    });
}

// =====================================================
// UTILITY FUNCTIONS
// =====================================================
function confirmDelete() {
    return confirm('WARNING: This action cannot be undone. All your data will be permanently deleted. Are you absolutely sure?');
}

function exportData() {
    alert('Data export feature coming soon! You will be able to download your farm data in JSON format.');
}

// Form submission loading states
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function() {
        const submitBtn = this.querySelector('button[type="submit"]');
        if (submitBtn) {
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
            submitBtn.disabled = true;
            
            // Re-enable after 5 seconds in case of error
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 5000);
        }
    });
});
</script>

<style>
/* =====================================================
   SETTINGS PAGE STYLES
===================================================== */

.settings-tabs {
    display: flex;
    gap: 10px;
    margin-bottom: 25px;
    flex-wrap: wrap;
}

.tab-btn {
    padding: 12px 24px;
    background: #f8f9fa;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    cursor: pointer;
    font-size: 1rem;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s;
    position: relative;
}

.tab-btn:hover {
    background: #e9ecef;
}

.tab-btn.active {
    background: #2E7D32;
    color: #fff;
    border-color: #2E7D32;
}

.tab-badge {
    background: #dc3545;
    color: #fff;
    font-size: 0.7rem;
    padding: 2px 6px;
    border-radius: 10px;
    margin-left: 5px;
}

.tab-content {
    display: none;
}

.tab-content.active {
    display: block;
    animation: fadeIn 0.5s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.settings-card {
    background: #fff;
    border-radius: 12px;
    padding: 30px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    margin-bottom: 20px;
}

.settings-card h3 {
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.settings-card h3 i {
    color: #2E7D32;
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

.form-section h4 {
    margin-bottom: 15px;
    color: #333;
}

.preference-group {
    margin-bottom: 25px;
}

.preference-item {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
    margin-bottom: 10px;
    cursor: pointer;
    transition: background 0.3s;
}

.preference-item:hover {
    background: #e9ecef;
}

.preference-item input[type="checkbox"] {
    margin-top: 3px;
    width: 18px;
    height: 18px;
    cursor: pointer;
}

.preference-text {
    display: flex;
    flex-direction: column;
    flex: 1;
}

.preference-text strong {
    margin-bottom: 3px;
}

.preference-text small {
    color: #666;
    font-size: 0.85rem;
}

/* Notification Summary */
.notification-summary {
    display: flex;
    align-items: center;
    gap: 30px;
    margin-bottom: 30px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
    flex-wrap: wrap;
}

.summary-stat {
    display: flex;
    flex-direction: column;
}

.stat-value {
    font-size: 2rem;
    font-weight: 700;
    color: #2E7D32;
    line-height: 1.2;
}

.stat-label {
    font-size: 0.9rem;
    color: #666;
}

.btn-sm {
    padding: 8px 16px;
    font-size: 0.9rem;
}

/* Alert Types Grid */
.alert-types-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
    margin-top: 10px;
}

.alert-type {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s;
    border: 2px solid transparent;
}

.alert-type:hover {
    background: #e9ecef;
    transform: translateY(-2px);
}

.alert-type input[type="checkbox"] {
    width: 18px;
    height: 18px;
    margin-bottom: 5px;
}

.alert-type i {
    font-size: 1.5rem;
    color: #2E7D32;
}

.alert-type span {
    font-size: 0.9rem;
    font-weight: 500;
    text-align: center;
}

.alert-type:has(input:checked) {
    border-color: #2E7D32;
    background: #e8f5e9;
}

/* Quiet Hours Fields */
#quiet_hours_fields {
    display: flex;
    gap: 20px;
    margin-top: 15px;
}

/* Recent Notifications */
.recent-notifications {
    margin-top: 30px;
    padding-top: 20px;
    border-top: 2px solid #f0f0f0;
}

.recent-notifications h4 {
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.notification-list {
    max-height: 400px;
    overflow-y: auto;
    border-radius: 8px;
}

.notification-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    border-bottom: 1px solid #f0f0f0;
    transition: background 0.3s;
    position: relative;
}

.notification-item:hover {
    background: #f8f9fa;
}

.notification-item.unread {
    background: #e8f5e9;
}

.notification-item.unread:hover {
    background: #d4edda;
}

.notification-icon {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
}

.notification-icon.type-success {
    background: #e8f5e9;
    color: #28a745;
}

.notification-icon.type-warning {
    background: #fff3e0;
    color: #ffc107;
}

.notification-icon.type-alert {
    background: #ffebee;
    color: #dc3545;
}

.notification-icon.type-info {
    background: #e3f2fd;
    color: #17a2b8;
}

.notification-content {
    flex: 1;
}

.notification-content h5 {
    margin-bottom: 3px;
    font-size: 1rem;
}

.notification-content p {
    margin-bottom: 3px;
    color: #666;
    font-size: 0.9rem;
}

.notification-time {
    font-size: 0.75rem;
    color: #999;
}

.mark-read {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #fff;
    border: 1px solid #e0e0e0;
    color: #666;
    cursor: pointer;
    transition: all 0.3s;
}

.mark-read:hover {
    background: #2E7D32;
    color: #fff;
    border-color: #2E7D32;
}

.view-all-link {
    text-align: center;
    margin-top: 20px;
}

.btn-link {
    color: #2E7D32;
    text-decoration: none;
    background: none;
    border: none;
    cursor: pointer;
    font-size: 0.95rem;
}

.btn-link:hover {
    text-decoration: underline;
}

/* Notification fields */
.notification-email-field,
.notification-phone-field {
    margin-left: 45px;
    margin-top: 10px;
    margin-bottom: 15px;
    padding: 15px;
    background: #fff;
    border-radius: 8px;
    border: 1px solid #e0e0e0;
}

/* Data Export */
.data-export {
    background: #e3f2fd;
    border-radius: 8px;
    padding: 20px;
    margin: 25px 0;
}

.data-export h4 {
    margin-bottom: 5px;
    color: #1976d2;
}

.data-export p {
    margin-bottom: 15px;
    color: #1976d2;
    opacity: 0.9;
}

/* Danger Zone */
.danger-zone {
    border: 2px solid #dc3545;
}

.warning-message {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    background: #ffebee;
    border-radius: 8px;
    margin-bottom: 20px;
}

.warning-message i {
    font-size: 2rem;
    color: #dc3545;
}

.warning-message h4 {
    color: #c62828;
    margin-bottom: 5px;
}

.warning-message p {
    margin: 0;
    color: #c62828;
}

/* Form Elements */
.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: #333;
}

.form-group select,
.form-group input[type="text"],
.form-group input[type="email"],
.form-group input[type="tel"],
.form-group input[type="time"] {
    width: 100%;
    padding: 12px;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s;
}

.form-group select:focus,
.form-group input:focus {
    outline: none;
    border-color: #2E7D32;
    box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
}

.half {
    flex: 1;
}

/* Form Actions */
.form-actions {
    display: flex;
    justify-content: flex-end;
    margin-top: 25px;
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
    border: 2px solid #2E7D32;
    color: #2E7D32;
}

.btn-outline:hover {
    background: #2E7D32;
    color: #fff;
}

.btn-danger {
    background: #dc3545;
    color: #fff;
}

.btn-danger:hover {
    background: #c82333;
}

/* Alerts */
.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    animation: slideDown 0.5s ease;
}

@keyframes slideDown {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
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

/* Responsive */
@media (max-width: 768px) {
    .settings-tabs {
        flex-direction: column;
    }
    
    .tab-btn {
        width: 100%;
    }
    
    .notification-summary {
        flex-direction: column;
        align-items: flex-start;
    }
    
    #quiet_hours_fields {
        flex-direction: column;
    }
    
    .alert-types-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 480px) {
    .alert-types-grid {
        grid-template-columns: 1fr;
    }
    
    .preference-item {
        flex-wrap: wrap;
    }
}
</style>

<?php include '../includes/footer.php'; ?>