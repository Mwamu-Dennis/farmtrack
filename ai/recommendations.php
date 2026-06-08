 <?php
/**
 * AI Recommendations Page
 * FarmTrack - Personalized smart recommendations
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "AI Recommendations";

require_once '../config/config.php';
require_once 'config/ai_functions.php';

// Get AI recommendations
$recommendations = getAIRecommendations($_SESSION['user_id']);

// Get user preferences
$currentUser = getCurrentUser($db);
$ai_preferences = json_decode($currentUser['ai_preferences'] ?? '{}', true);

// Update preferences
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_preferences'])) {
    $preferences = [
        'enable_alerts' => isset($_POST['enable_alerts']),
        'enable_disease' => isset($_POST['enable_disease']),
        'enable_yield' => isset($_POST['enable_yield']),
        'enable_weather' => isset($_POST['enable_weather']),
        'notification_frequency' => $_POST['notification_frequency'] ?? 'daily'
    ];
    
    $stmt = $db->prepare("UPDATE users SET ai_preferences = ? WHERE user_id = ?");
    $stmt->execute([json_encode($preferences), $_SESSION['user_id']]);
    
    $_SESSION['success'] = "Preferences updated successfully";
    header("Location: recommendations.php");
    exit();
}

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-robot"></i> AI Recommendations</h1>
                    <p>Personalized insights for your farm</p>
                </div>
                <div class="header-right">
                    <button class="btn btn-primary" onclick="refreshRecommendations()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
            </div>
            
            <!-- Priority Recommendations -->
            <div class="priority-section">
                <h2><i class="fas fa-exclamation-triangle text-warning"></i> High Priority</h2>
                <div class="recommendations-list">
                    <?php 
                    $high_priority = array_filter($recommendations, function($r) { 
                        return $r['priority'] == 'high'; 
                    });
                    
                    if (empty($high_priority)): 
                    ?>
                        <div class="empty-state small">
                            <i class="fas fa-check-circle text-success"></i>
                            <p>No high priority items. Everything looks good!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($high_priority as $rec): ?>
                            <div class="recommendation-item priority-high">
                                <div class="rec-icon">
                                    <i class="fas <?php echo $rec['icon']; ?>"></i>
                                </div>
                                <div class="rec-content">
                                    <h4><?php echo $rec['title']; ?></h4>
                                    <p><?php echo $rec['message']; ?></p>
                                </div>
                                <div class="rec-action">
                                    <a href="<?php echo $rec['action']; ?>" class="btn btn-sm btn-primary">
                                        View
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Medium Priority -->
            <div class="priority-section">
                <h2><i class="fas fa-exclamation-circle text-info"></i> For Your Attention</h2>
                <div class="recommendations-list">
                    <?php 
                    $medium_priority = array_filter($recommendations, function($r) { 
                        return $r['priority'] == 'medium'; 
                    });
                    
                    if (empty($medium_priority)): 
                    ?>
                        <div class="empty-state small">
                            <i class="fas fa-check-circle text-success"></i>
                            <p>No items need your attention right now.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($medium_priority as $rec): ?>
                            <div class="recommendation-item priority-medium">
                                <div class="rec-icon">
                                    <i class="fas <?php echo $rec['icon']; ?>"></i>
                                </div>
                                <div class="rec-content">
                                    <h4><?php echo $rec['title']; ?></h4>
                                    <p><?php echo $rec['message']; ?></p>
                                </div>
                                <div class="rec-action">
                                    <a href="<?php echo $rec['action']; ?>" class="btn btn-sm btn-outline">
                                        View
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Smart Insights -->
            <div class="insights-section">
                <h2><i class="fas fa-lightbulb text-warning"></i> Smart Insights</h2>
                <div class="insights-grid">
                    <!-- Crop Rotation Suggestion -->
                    <div class="insight-card">
                        <i class="fas fa-sync-alt insight-icon"></i>
                        <h4>Crop Rotation</h4>
                        <?php
                        // Get last crops planted
                        $stmt = $db->prepare("
                            SELECT crop_name, COUNT(*) as count 
                            FROM crops 
                            WHERE user_id = ? 
                            GROUP BY crop_name 
                            ORDER BY COUNT(*) DESC 
                            LIMIT 1
                        ");
                        $stmt->execute([$_SESSION['user_id']]);
                        $top_crop = $stmt->fetch();
                        ?>
                        <p>Consider rotating <?php echo $top_crop['crop_name'] ?? 'your crops'; ?> with legumes to improve soil nitrogen.</p>
                    </div>
                    
                    <!-- Soil Health -->
                    <div class="insight-card">
                        <i class="fas fa-mountain insight-icon"></i>
                        <h4>Soil Health</h4>
                        <p>Based on your crop history, consider adding organic matter to maintain soil structure.</p>
                    </div>
                    
                    <!-- Market Timing -->
                    <div class="insight-card">
                        <i class="fas fa-chart-line insight-icon"></i>
                        <h4>Market Timing</h4>
                        <p>Prices for maize typically peak in March. Plan your harvest accordingly.</p>
                    </div>
                    
                    <!-- Efficiency Tip -->
                    <div class="insight-card">
                        <i class="fas fa-clock insight-icon"></i>
                        <h4>Efficiency Tip</h4>
                        <p>Group similar tasks together to save time and resources.</p>
                    </div>
                </div>
            </div>
            
            <!-- AI Preferences -->
            <div class="preferences-section">
                <h2><i class="fas fa-cog"></i> AI Preferences</h2>
                <form method="POST" action="" class="preferences-form">
                    <div class="preferences-grid">
                        <label class="preference-item">
                            <input type="checkbox" name="enable_alerts" <?php echo ($ai_preferences['enable_alerts'] ?? true) ? 'checked' : ''; ?>>
                            <span class="preference-text">
                                <strong>Enable Alerts</strong>
                                <small>Receive notifications for important updates</small>
                            </span>
                        </label>
                        
                        <label class="preference-item">
                            <input type="checkbox" name="enable_disease" <?php echo ($ai_preferences['enable_disease'] ?? true) ? 'checked' : ''; ?>>
                            <span class="preference-text">
                                <strong>Disease Detection</strong>
                                <small>Get alerts about potential disease risks</small>
                            </span>
                        </label>
                        
                        <label class="preference-item">
                            <input type="checkbox" name="enable_yield" <?php echo ($ai_preferences['enable_yield'] ?? true) ? 'checked' : ''; ?>>
                            <span class="preference-text">
                                <strong>Yield Predictions</strong>
                                <small>Receive yield forecasts for your crops</small>
                            </span>
                        </label>
                        
                        <label class="preference-item">
                            <input type="checkbox" name="enable_weather" <?php echo ($ai_preferences['enable_weather'] ?? true) ? 'checked' : ''; ?>>
                            <span class="preference-text">
                                <strong>Weather Alerts</strong>
                                <small>Get notified about severe weather</small>
                            </span>
                        </label>
                    </div>
                    
                    <div class="form-group">
                        <label for="notification_frequency">Notification Frequency</label>
                        <select id="notification_frequency" name="notification_frequency">
                            <option value="instant" <?php echo ($ai_preferences['notification_frequency'] ?? 'daily') == 'instant' ? 'selected' : ''; ?>>Instant</option>
                            <option value="daily" <?php echo ($ai_preferences['notification_frequency'] ?? 'daily') == 'daily' ? 'selected' : ''; ?>>Daily Digest</option>
                            <option value="weekly" <?php echo ($ai_preferences['notification_frequency'] ?? 'daily') == 'weekly' ? 'selected' : ''; ?>>Weekly Summary</option>
                        </select>
                    </div>
                    
                    <button type="submit" name="update_preferences" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Preferences
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function refreshRecommendations() {
    location.reload();
}

// Auto-refresh every 5 minutes
setTimeout(function() {
    location.reload();
}, 5 * 60 * 1000);
</script>

<style>
.priority-section {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 25px;
    box-shadow: var(--card-shadow);
}

.priority-section h2 {
    font-size: 1.3rem;
    margin-bottom: 20px;
}

.recommendations-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.recommendation-item {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 20px;
    border-radius: 8px;
    background: #f8f9fa;
    border-left: 4px solid;
}

.recommendation-item.priority-high {
    border-left-color: #dc3545;
}

.recommendation-item.priority-medium {
    border-left-color: #ffc107;
}

.rec-icon {
    width: 50px;
    height: 50px;
    border-radius: 8px;
    background: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}

.priority-high .rec-icon {
    color: #dc3545;
}

.priority-medium .rec-icon {
    color: #ffc107;
}

.rec-content {
    flex: 1;
}

.rec-content h4 {
    margin-bottom: 5px;
}

.rec-content p {
    margin: 0;
    color: #666;
}

.empty-state.small {
    padding: 30px;
    text-align: center;
    background: #f8f9fa;
    border-radius: 8px;
}

.empty-state.small i {
    font-size: 2rem;
    margin-bottom: 10px;
}

.insights-section {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 25px;
    box-shadow: var(--card-shadow);
}

.insights-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.insight-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    border-radius: 12px;
    padding: 20px;
}

.insight-icon {
    font-size: 2rem;
    margin-bottom: 15px;
    opacity: 0.9;
}

.insight-card h4 {
    margin-bottom: 10px;
    font-size: 1.1rem;
}

.insight-card p {
    margin: 0;
    opacity: 0.9;
    font-size: 0.9rem;
    line-height: 1.5;
}

.preferences-section {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    box-shadow: var(--card-shadow);
}

.preferences-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin: 20px 0;
}

.preference-item {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
    cursor: pointer;
}

.preference-item input[type="checkbox"] {
    margin-top: 3px;
    width: 18px;
    height: 18px;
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
    font-size: 0.8rem;
}

.btn-sm {
    padding: 6px 12px;
    font-size: 0.9rem;
}

@media (max-width: 768px) {
    .recommendation-item {
        flex-direction: column;
        text-align: center;
    }
    
    .preferences-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
