 <?php
/**
 * Notification Settings Page
 * FarmTrack - Manage all notification preferences
 */

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Notification Settings";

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
    'email_notifications' => true,
    'browser_notifications' => false,
    'sms_notifications' => false,
    'notification_email' => '',
    'notification_phone' => '',
    'alert_types' => ['crop', 'livestock', 'inventory', 'financial', 'weather', 'task'],
    'quiet_hours_enabled' => false,
    'quiet_hours_start' => '22:00',
    'quiet_hours_end' => '07:00',
    'email_digest' => 'daily',
    'notification_sound' => true,
    'desktop_alerts' => true
];

// Merge with defaults
$preferences = array_merge($default_preferences, $preferences);

// Set notification email to user email if not set
if (empty($preferences['notification_email'])) {
    $preferences['notification_email'] = $currentUser['email'];
}

// Set notification phone to user phone if not set
if (empty($preferences['notification_phone']) && !empty($currentUser['phone'])) {
    $preferences['notification_phone'] = $currentUser['phone'];
}

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid request token";
    } else {
        
        // Get form data
        $email_notifications = isset($_POST['email_notifications']);
        $browser_notifications = isset($_POST['browser_notifications']);
        $sms_notifications = isset($_POST['sms_notifications']);
        $notification_email = sanitize($_POST['notification_email'] ?? $currentUser['email']);
        $notification_phone = sanitize($_POST['notification_phone'] ?? $currentUser['phone']);
        $alert_types = isset($_POST['alert_types']) ? $_POST['alert_types'] : [];
        $quiet_hours_enabled = isset($_POST['quiet_hours_enabled']);
        $quiet_hours_start = $_POST['quiet_hours_start'] ?? '22:00';
        $quiet_hours_end = $_POST['quiet_hours_end'] ?? '07:00';
        $email_digest = $_POST['email_digest'] ?? 'daily';
        $notification_sound = isset($_POST['notification_sound']);
        $desktop_alerts = isset($_POST['desktop_alerts']);
        
        // Validate email if email notifications are enabled
        if ($email_notifications && !empty($notification_email) && !filter_var($notification_email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address";
        }
        // Validate phone if SMS notifications are enabled
        elseif ($sms_notifications && empty($notification_phone)) {
            $error = "Phone number is required for SMS notifications";
        }
        else {
            // Save notification settings
            $notification_settings = [
                'email_notifications' => $email_notifications,
                'browser_notifications' => $browser_notifications,
                'sms_notifications' => $sms_notifications,
                'notification_email' => $notification_email,
                'notification_phone' => $notification_phone,
                'alert_types' => $alert_types,
                'quiet_hours_enabled' => $quiet_hours_enabled,
                'quiet_hours_start' => $quiet_hours_start,
                'quiet_hours_end' => $quiet_hours_end,
                'email_digest' => $email_digest,
                'notification_sound' => $notification_sound,
                'desktop_alerts' => $desktop_alerts
            ];
            
            // Merge with existing preferences
            $new_preferences = array_merge($preferences, $notification_settings);
            
            $stmt = $db->prepare("UPDATE users SET ai_preferences = ? WHERE user_id = ?");
            if ($stmt->execute([json_encode($new_preferences), $_SESSION['user_id']])) {
                $success = "Notification settings saved successfully!";
                $preferences = $new_preferences;
                
                // Log activity
                logActivity($db, $_SESSION['user_id'], 'update', 'Updated notification settings');
            } else {
                $error = "Failed to save notification settings.";
            }
        }
    }
}

// Get notification statistics
$stmt = $db->prepare("SELECT COUNT(*) as unread FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$_SESSION['user_id']]);
$unread_count = $stmt->fetch()['unread'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM notifications WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total_count = $stmt->fetch()['total'];

// Get recent notifications for preview
$stmt = $db->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 10
");
$stmt->execute([$_SESSION['user_id']]);
$recent_notifications = $stmt->fetchAll();

// Get notification history by type
$stmt = $db->prepare("
    SELECT type, COUNT(*) as count 
    FROM notifications 
    WHERE user_id = ? 
    GROUP BY type
");
$stmt->execute([$_SESSION['user_id']]);
$type_stats = $stmt->fetchAll();

$type_counts = [];
foreach ($type_stats as $stat) {
    $type_counts[$stat['type']] = $stat['count'];
}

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
                    <h1><i class="fas fa-bell"></i> Notification Settings</h1>
                    <p>Manage how and when you receive notifications</p>
                </div>
                <div class="header-right">
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Settings
                    </a>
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

            <!-- Notification Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $total_count; ?></h3>
                        <p>Total Notifications</p>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-bell"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $unread_count; ?></h3>
                        <p>Unread</p>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-envelope"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $type_counts['success'] ?? 0; ?></h3>
                        <p>Success Alerts</p>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo ($type_counts['warning'] ?? 0) + ($type_counts['alert'] ?? 0); ?></h3>
                        <p>Important Alerts</p>
                    </div>
                    <div class="stat-icon danger">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                </div>
            </div>

            <!-- Main Settings Form -->
            <div class="settings-container">
                <form method="POST" action="" class="settings-form">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <!-- Notification Methods -->
                    <div class="settings-card">
                        <h3><i class="fas fa-bell"></i> Notification Methods</h3>
                        
                        <div class="preference-group">
                            <!-- Email Notifications -->
                            <div class="preference-item">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="email_notifications" id="email_notifications" 
                                           <?php echo $preferences['email_notifications'] ? 'checked' : ''; ?>>
                                    <span class="preference-text">
                                        <strong>Email Notifications</strong>
                                        <small>Receive notifications via email</small>
                                    </span>
                                </label>
                            </div>
                            
                            <div class="conditional-field" id="email_field" style="<?php echo $preferences['email_notifications'] ? 'display: block;' : 'display: none;'; ?>">
                                <div class="form-group">
                                    <label for="notification_email">Email Address</label>
                                    <div class="input-wrapper">
                                        <i class="fas fa-envelope"></i>
                                        <input type="email" 
                                               id="notification_email" 
                                               name="notification_email" 
                                               value="<?php echo htmlspecialchars($preferences['notification_email']); ?>" 
                                               placeholder="your@email.com">
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="email_digest">Email Digest</label>
                                    <select id="email_digest" name="email_digest">
                                        <option value="instant" <?php echo $preferences['email_digest'] == 'instant' ? 'selected' : ''; ?>>Instant (as they happen)</option>
                                        <option value="daily" <?php echo $preferences['email_digest'] == 'daily' ? 'selected' : ''; ?>>Daily Summary</option>
                                        <option value="weekly" <?php echo $preferences['email_digest'] == 'weekly' ? 'selected' : ''; ?>>Weekly Digest</option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Browser Notifications -->
                            <div class="preference-item">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="browser_notifications" id="browser_notifications"
                                           <?php echo $preferences['browser_notifications'] ? 'checked' : ''; ?>>
                                    <span class="preference-text">
                                        <strong>Browser Notifications</strong>
                                        <small>Show desktop notifications when you're online</small>
                                    </span>
                                </label>
                            </div>
                            
                            <div class="conditional-field" id="browser_field" style="<?php echo $preferences['browser_notifications'] ? 'display: block;' : 'display: none;'; ?>">
                                <div class="checkbox-group">
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="notification_sound" <?php echo $preferences['notification_sound'] ? 'checked' : ''; ?>>
                                        <span>Play sound with notifications</span>
                                    </label>
                                    
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="desktop_alerts" <?php echo $preferences['desktop_alerts'] ? 'checked' : ''; ?>>
                                        <span>Show desktop alerts even when browser is minimized</span>
                                    </label>
                                </div>
                                
                                <button type="button" class="btn btn-sm btn-outline" onclick="requestNotificationPermission()">
                                    <i class="fas fa-bell"></i> Test Browser Notification
                                </button>
                            </div>
                            
                            <!-- SMS Notifications -->
                            <div class="preference-item">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="sms_notifications" id="sms_notifications"
                                           <?php echo $preferences['sms_notifications'] ? 'checked' : ''; ?>>
                                    <span class="preference-text">
                                        <strong>SMS Notifications</strong>
                                        <small>Get text messages for urgent alerts</small>
                                    </span>
                                </label>
                            </div>
                            
                            <div class="conditional-field" id="sms_field" style="<?php echo $preferences['sms_notifications'] ? 'display: block;' : 'display: none;'; ?>">
                                <div class="form-group">
                                    <label for="notification_phone">Phone Number</label>
                                    <div class="input-wrapper">
                                        <i class="fas fa-phone"></i>
                                        <input type="tel" 
                                               id="notification_phone" 
                                               name="notification_phone" 
                                               value="<?php echo htmlspecialchars($preferences['notification_phone']); ?>" 
                                               placeholder="+254 700 000 000">
                                    </div>
                                    <small class="form-hint">Include country code (e.g., +254 for Kenya)</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Alert Types -->
                    <div class="settings-card">
                        <h3><i class="fas fa-exclamation-circle"></i> Alert Types</h3>
                        <p class="section-description">Choose which types of notifications you want to receive</p>
                        
                        <div class="alert-types-grid">
                            <label class="alert-type-card <?php echo in_array('crop', $preferences['alert_types']) ? 'selected' : ''; ?>">
                                <input type="checkbox" name="alert_types[]" value="crop" 
                                       <?php echo in_array('crop', $preferences['alert_types']) ? 'checked' : ''; ?>>
                                <i class="fas fa-seedling"></i>
                                <span>Crop Alerts</span>
                                <small>Planting, harvest, disease risks</small>
                            </label>
                            
                            <label class="alert-type-card <?php echo in_array('livestock', $preferences['alert_types']) ? 'selected' : ''; ?>">
                                <input type="checkbox" name="alert_types[]" value="livestock"
                                       <?php echo in_array('livestock', $preferences['alert_types']) ? 'checked' : ''; ?>>
                                <i class="fas fa-cow"></i>
                                <span>Livestock Alerts</span>
                                <small>Health, breeding, vaccinations</small>
                            </label>
                            
                            <label class="alert-type-card <?php echo in_array('inventory', $preferences['alert_types']) ? 'selected' : ''; ?>">
                                <input type="checkbox" name="alert_types[]" value="inventory"
                                       <?php echo in_array('inventory', $preferences['alert_types']) ? 'checked' : ''; ?>>
                                <i class="fas fa-box"></i>
                                <span>Inventory Alerts</span>
                                <small>Low stock, expiring items</small>
                            </label>
                            
                            <label class="alert-type-card <?php echo in_array('financial', $preferences['alert_types']) ? 'selected' : ''; ?>">
                                <input type="checkbox" name="alert_types[]" value="financial"
                                       <?php echo in_array('financial', $preferences['alert_types']) ? 'checked' : ''; ?>>
                                <i class="fas fa-chart-line"></i>
                                <span>Financial Alerts</span>
                                <small>Budget alerts, large transactions</small>
                            </label>
                            
                            <label class="alert-type-card <?php echo in_array('weather', $preferences['alert_types']) ? 'selected' : ''; ?>">
                                <input type="checkbox" name="alert_types[]" value="weather"
                                       <?php echo in_array('weather', $preferences['alert_types']) ? 'checked' : ''; ?>>
                                <i class="fas fa-cloud-sun-rain"></i>
                                <span>Weather Alerts</span>
                                <small>Severe weather, frost warnings</small>
                            </label>
                            
                            <label class="alert-type-card <?php echo in_array('task', $preferences['alert_types']) ? 'selected' : ''; ?>">
                                <input type="checkbox" name="alert_types[]" value="task"
                                       <?php echo in_array('task', $preferences['alert_types']) ? 'checked' : ''; ?>>
                                <i class="fas fa-tasks"></i>
                                <span>Task Reminders</span>
                                <small>Upcoming tasks, overdue items</small>
                            </label>
                            
                            <label class="alert-type-card <?php echo in_array('system', $preferences['alert_types'] ?? []) ? 'selected' : ''; ?>">
                                <input type="checkbox" name="alert_types[]" value="system">
                                <i class="fas fa-cog"></i>
                                <span>System Updates</span>
                                <small>Maintenance, new features</small>
                            </label>
                            
                            <label class="alert-type-card <?php echo in_array('achievement', $preferences['alert_types'] ?? []) ? 'selected' : ''; ?>">
                                <input type="checkbox" name="alert_types[]" value="achievement">
                                <i class="fas fa-trophy"></i>
                                <span>Achievements</span>
                                <small>Milestones, accomplishments</small>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Quiet Hours -->
                    <div class="settings-card">
                        <h3><i class="fas fa-moon"></i> Quiet Hours</h3>
                        <p class="section-description">Do not disturb during these hours</p>
                        
                        <div class="preference-item">
                            <label class="checkbox-label">
                                <input type="checkbox" name="quiet_hours_enabled" id="quiet_hours_enabled"
                                       <?php echo $preferences['quiet_hours_enabled'] ? 'checked' : ''; ?>>
                                <span class="preference-text">
                                    <strong>Enable Quiet Hours</strong>
                                    <small>Silence notifications during specified hours</small>
                                </span>
                            </label>
                        </div>
                        
                        <div class="quiet-hours-fields" id="quiet_hours_fields" style="<?php echo $preferences['quiet_hours_enabled'] ? 'display: flex;' : 'display: none;'; ?>">
                            <div class="form-group half">
                                <label for="quiet_hours_start">Start Time</label>
                                <input type="time" 
                                       id="quiet_hours_start" 
                                       name="quiet_hours_start" 
                                       value="<?php echo $preferences['quiet_hours_start']; ?>">
                            </div>
                            
                            <div class="form-group half">
                                <label for="quiet_hours_end">End Time</label>
                                <input type="time" 
                                       id="quiet_hours_end" 
                                       name="quiet_hours_end" 
                                       value="<?php echo $preferences['quiet_hours_end']; ?>">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-large">
                            <i class="fas fa-save"></i> Save Notification Settings
                        </button>
                        <button type="button" class="btn btn-outline btn-large" onclick="resetToDefaults()">
                            <i class="fas fa-undo"></i> Reset to Defaults
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Recent Notifications -->
            <div class="recent-notifications-card">
                <div class="card-header">
                    <h3><i class="fas fa-history"></i> Recent Notifications</h3>
                    <div class="header-actions">
                        <button class="btn btn-sm btn-outline" onclick="markAllAsRead()">
                            <i class="fas fa-check-double"></i> Mark All Read
                        </button>
                    </div>
                </div>
                
                <?php if (empty($recent_notifications)): ?>
                    <div class="empty-state">
                        <i class="fas fa-bell-slash"></i>
                        <h4>No Notifications Yet</h4>
                        <p>You'll see your recent notifications here</p>
                    </div>
                <?php else: ?>
                    <div class="notifications-list">
                        <?php foreach ($recent_notifications as $note): ?>
                        <div class="notification-item <?php echo $note['is_read'] ? '' : 'unread'; ?>" id="notification-<?php echo $note['notification_id']; ?>">
                            <div class="notification-icon type-<?php echo $note['type']; ?>">
                                <i class="fas fa-<?php 
                                    echo $note['type'] == 'success' ? 'check-circle' : 
                                        ($note['type'] == 'warning' ? 'exclamation-triangle' : 
                                        ($note['type'] == 'alert' ? 'bell' : 'info-circle')); 
                                ?>"></i>
                            </div>
                            <div class="notification-content">
                                <h4><?php echo htmlspecialchars($note['title']); ?></h4>
                                <p><?php echo htmlspecialchars($note['message']); ?></p>
                                <div class="notification-meta">
                                    <span class="notification-time">
                                        <i class="fas fa-clock"></i> <?php echo timeAgo($note['created_at']); ?>
                                    </span>
                                    <?php if (!empty($note['link'])): ?>
                                        <a href="<?php echo $note['link']; ?>" class="notification-link">View Details</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if (!$note['is_read']): ?>
                                <button class="mark-read-btn" onclick="markAsRead(<?php echo $note['notification_id']; ?>)">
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
</div>

<script>
// =====================================================
// CONDITIONAL FIELD TOGGLES
// =====================================================
document.addEventListener('DOMContentLoaded', function() {
    // Email notifications toggle
    const emailCheckbox = document.getElementById('email_notifications');
    const emailField = document.getElementById('email_field');
    
    if (emailCheckbox) {
        emailCheckbox.addEventListener('change', function() {
            emailField.style.display = this.checked ? 'block' : 'none';
        });
    }
    
    // Browser notifications toggle
    const browserCheckbox = document.getElementById('browser_notifications');
    const browserField = document.getElementById('browser_field');
    
    if (browserCheckbox) {
        browserCheckbox.addEventListener('change', function() {
            browserField.style.display = this.checked ? 'block' : 'none';
        });
    }
    
    // SMS notifications toggle
    const smsCheckbox = document.getElementById('sms_notifications');
    const smsField = document.getElementById('sms_field');
    
    if (smsCheckbox) {
        smsCheckbox.addEventListener('change', function() {
            smsField.style.display = this.checked ? 'block' : 'none';
        });
    }
    
    // Quiet hours toggle
    const quietHoursCheckbox = document.getElementById('quiet_hours_enabled');
    const quietHoursFields = document.getElementById('quiet_hours_fields');
    
    if (quietHoursCheckbox) {
        quietHoursCheckbox.addEventListener('change', function() {
            quietHoursFields.style.display = this.checked ? 'flex' : 'none';
        });
    }
    
    // Alert type card selection styling
    document.querySelectorAll('.alert-type-card input[type="checkbox"]').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            if (this.checked) {
                this.closest('.alert-type-card').classList.add('selected');
            } else {
                this.closest('.alert-type-card').classList.remove('selected');
            }
        });
    });
});

// =====================================================
// NOTIFICATION FUNCTIONS
// =====================================================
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
            const notification = document.getElementById('notification-' + notificationId);
            if (notification) {
                notification.classList.remove('unread');
                const markBtn = notification.querySelector('.mark-read-btn');
                if (markBtn) markBtn.remove();
            }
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

function requestNotificationPermission() {
    if (!("Notification" in window)) {
        alert("This browser does not support desktop notifications");
    } else if (Notification.permission === "granted") {
        // If permission already granted, send test notification
        new Notification("FarmTrack Test", {
            body: "Your notification settings are working!",
            icon: "../assets/images/logo-icon.png"
        });
    } else if (Notification.permission !== "denied") {
        Notification.requestPermission().then(permission => {
            if (permission === "granted") {
                new Notification("FarmTrack Test", {
                    body: "Notifications enabled successfully!",
                    icon: "../assets/images/logo-icon.png"
                });
            }
        });
    }
}

function resetToDefaults() {
    if (confirm('Reset all notification settings to default values?')) {
        // Set default values
        document.getElementById('email_notifications').checked = true;
        document.getElementById('browser_notifications').checked = false;
        document.getElementById('sms_notifications').checked = false;
        document.getElementById('quiet_hours_enabled').checked = false;
        
        // Trigger change events
        document.getElementById('email_notifications').dispatchEvent(new Event('change'));
        document.getElementById('browser_notifications').dispatchEvent(new Event('change'));
        document.getElementById('sms_notifications').dispatchEvent(new Event('change'));
        document.getElementById('quiet_hours_enabled').dispatchEvent(new Event('change'));
        
        // Check all alert types by default
        document.querySelectorAll('.alert-type-card input[type="checkbox"]').forEach(cb => {
            cb.checked = true;
            cb.dispatchEvent(new Event('change'));
        });
        
        showNotification('Settings reset to defaults. Click Save to apply changes.', 'info');
    }
}

function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : (type === 'error' ? 'exclamation-circle' : 'info-circle')}"></i>
        <span>${message}</span>
    `;
    
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${type === 'success' ? '#e8f5e9' : (type === 'error' ? '#ffebee' : '#e3f2fd')};
        color: ${type === 'success' ? '#2e7d32' : (type === 'error' ? '#c62828' : '#1976d2')};
        padding: 15px 20px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 9999;
        animation: slideIn 0.3s ease;
        border-left: 4px solid ${type === 'success' ? '#2e7d32' : (type === 'error' ? '#c62828' : '#1976d2')};
    `;
    
    document.body.appendChild(notification);
    setTimeout(() => notification.remove(), 4000);
}

// Form submission loading state
document.querySelector('form').addEventListener('submit', function() {
    const submitBtn = this.querySelector('button[type="submit"]');
    if (submitBtn) {
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
        submitBtn.disabled = true;
    }
});
</script>

<style>
/* =====================================================
   NOTIFICATION SETTINGS STYLES
===================================================== */

.settings-container {
    max-width: 1000px;
    margin: 0 auto;
}

.settings-card {
    background: #fff;
    border-radius: 12px;
    padding: 30px;
    margin-bottom: 25px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.settings-card h3 {
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 8px;
    color: #333;
}

.settings-card h3 i {
    color: #2E7D32;
}

.section-description {
    color: #666;
    margin-bottom: 20px;
    font-size: 0.95rem;
}

.preference-group {
    margin-bottom: 20px;
}

.preference-item {
    margin-bottom: 15px;
}

.checkbox-label {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    cursor: pointer;
}

.checkbox-label input[type="checkbox"] {
    width: 18px;
    height: 18px;
    margin-top: 2px;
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

.conditional-field {
    margin-left: 30px;
    margin-bottom: 20px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
    border-left: 3px solid #2E7D32;
}

.form-group {
    margin-bottom: 15px;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    color: #555;
    font-weight: 500;
}

.input-wrapper {
    position: relative;
}

.input-wrapper i {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #999;
}

.input-wrapper input,
.input-wrapper select {
    width: 100%;
    padding: 12px 15px 12px 40px;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s;
}

.input-wrapper input:focus,
.input-wrapper select:focus {
    outline: none;
    border-color: #2E7D32;
    box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
}

.input-wrapper input:focus + i {
    color: #2E7D32;
}

.form-hint {
    display: block;
    margin-top: 5px;
    font-size: 0.8rem;
    color: #666;
    font-style: italic;
}

.checkbox-group {
    margin-bottom: 15px;
}

.checkbox-group .checkbox-label {
    margin-bottom: 8px;
}

.btn-sm {
    padding: 8px 16px;
    font-size: 0.9rem;
}

/* Alert Types Grid */
.alert-types-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 15px;
    margin-top: 15px;
}

.alert-type-card {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 10px;
    cursor: pointer;
    transition: all 0.3s;
    border: 2px solid transparent;
    text-align: center;
}

.alert-type-card:hover {
    background: #e9ecef;
    transform: translateY(-2px);
}

.alert-type-card.selected {
    border-color: #2E7D32;
    background: #e8f5e9;
}

.alert-type-card input[type="checkbox"] {
    width: 18px;
    height: 18px;
    margin-bottom: 5px;
}

.alert-type-card i {
    font-size: 2rem;
    color: #2E7D32;
}

.alert-type-card span {
    font-weight: 600;
    color: #333;
}

.alert-type-card small {
    font-size: 0.75rem;
    color: #666;
}

/* Quiet Hours */
.quiet-hours-fields {
    display: flex;
    gap: 20px;
    margin-top: 15px;
}

.half {
    flex: 1;
}

/* Recent Notifications Card */
.recent-notifications-card {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    margin-top: 30px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.card-header h3 {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0;
}

.header-actions {
    display: flex;
    gap: 10px;
}

.notifications-list {
    max-height: 400px;
    overflow-y: auto;
}

.notification-item {
    display: flex;
    align-items: flex-start;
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
    width: 45px;
    height: 45px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.3rem;
    flex-shrink: 0;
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

.notification-content h4 {
    margin-bottom: 5px;
    font-size: 1rem;
}

.notification-content p {
    margin-bottom: 8px;
    color: #666;
    font-size: 0.9rem;
}

.notification-meta {
    display: flex;
    gap: 15px;
    font-size: 0.8rem;
    color: #999;
}

.notification-time i {
    margin-right: 3px;
}

.notification-link {
    color: #2E7D32;
    text-decoration: none;
}

.notification-link:hover {
    text-decoration: underline;
}

.mark-read-btn {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #fff;
    border: 1px solid #e0e0e0;
    color: #666;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.mark-read-btn:hover {
    background: #2E7D32;
    color: #fff;
    border-color: #2E7D32;
}

.view-all-link {
    text-align: center;
    margin-top: 20px;
    padding-top: 15px;
    border-top: 1px solid #f0f0f0;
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

/* Empty State */
.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: #999;
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: 15px;
    color: #ddd;
}

.empty-state h4 {
    margin-bottom: 5px;
    color: #666;
}

.empty-state p {
    margin: 0;
}

/* Form Actions */
.form-actions {
    display: flex;
    gap: 15px;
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
    justify-content: center;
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

.btn-large {
    padding: 14px 28px;
    font-size: 1.1rem;
}

/* Alerts */
.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    animation: slideIn 0.3s ease;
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

.alert-info {
    background: #e3f2fd;
    color: #1976d2;
    border-left: 4px solid #1976d2;
}

@keyframes slideIn {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}

/* Responsive */
@media (max-width: 768px) {
    .quiet-hours-fields {
        flex-direction: column;
        gap: 10px;
    }
    
    .alert-types-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .card-header {
        flex-direction: column;
        gap: 10px;
        align-items: flex-start;
    }
    
    .notification-item {
        flex-wrap: wrap;
    }
    
    .mark-read-btn {
        position: absolute;
        top: 10px;
        right: 10px;
    }
}

@media (max-width: 480px) {
    .alert-types-grid {
        grid-template-columns: 1fr;
    }
    
    .conditional-field {
        margin-left: 15px;
        padding: 15px;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
