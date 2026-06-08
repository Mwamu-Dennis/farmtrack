<?php
/**
 * Weather Advice Page
 * FarmTrack - Weather-based farming recommendations with REAL OpenWeatherMap API
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Weather Advice";

require_once '../config/config.php';
require_once 'config/ai_functions.php';

$currentUser = getCurrentUser($db);
$location = $currentUser['farm_location'] ?? 'Nairobi,KE';

// Get weather data from API
$weather = getWeatherData($location);

// Check if there was an API error
$api_error = isset($weather['error']) && $weather['error'] === true;

// Get planting advice based on weather
$planting_advice = $api_error ? ['Unable to fetch weather data. Please check your internet connection.'] : getPlantingAdvice($weather, 'general');

// Get user's crops for specific advice
$stmt = $db->prepare("SELECT DISTINCT crop_name FROM crops WHERE user_id = ? AND status != 'harvested' LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$user_crops = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-cloud-sun-rain"></i> Weather Intelligence</h1>
                    <p>Real-time weather forecasts and farming recommendations</p>
                </div>
                <div class="header-right">
                    <div class="location-selector">
                        <i class="fas fa-map-marker-alt"></i>
                        <span><?php echo htmlspecialchars($location); ?></span>
                        <button class="btn-icon" onclick="changeLocation()" title="Change Location">
                            <i class="fas fa-pen"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- API Error Message (if any) -->
            <?php if ($api_error): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong>Weather data unavailable</strong><br>
                    <?php echo $weather['message'] ?? 'Unable to fetch weather data. Please check your internet connection and location.' ?>
                </div>
                <button onclick="location.reload()" class="btn btn-sm btn-outline">Retry</button>
            </div>
            <?php endif; ?>

            <?php if (!$api_error && $weather['current']): ?>
            <!-- Current Weather -->
            <div class="weather-current">
                <div class="weather-main">
                    <?php if (isset($weather['current']['icon'])): ?>
                        <img src="https://openweathermap.org/img/wn/<?php echo $weather['current']['icon']; ?>@4x.png" 
                             alt="<?php echo $weather['current']['condition']; ?>" 
                             class="weather-icon-img">
                    <?php else: ?>
                        <div class="weather-icon">
                            <i class="fas fa-<?php 
                                $condition = strtolower($weather['current']['condition']);
                                if (strpos($condition, 'sun') !== false) echo 'sun';
                                elseif (strpos($condition, 'cloud') !== false) echo 'cloud';
                                elseif (strpos($condition, 'rain') !== false) echo 'cloud-rain';
                                elseif (strpos($condition, 'thunder') !== false) echo 'cloud-bolt';
                                else echo 'cloud-sun';
                            ?>"></i>
                        </div>
                    <?php endif; ?>
                    <div class="weather-temp">
                        <?php echo round($weather['current']['temperature']); ?>°C
                    </div>
                    <div class="weather-condition">
                        <?php echo ucfirst($weather['current']['condition']); ?>
                    </div>
                    <?php if (isset($weather['current']['city'])): ?>
                        <div class="weather-location">
                            <i class="fas fa-map-marker-alt"></i>
                            <?php echo $weather['current']['city']; ?>, <?php echo $weather['current']['country']; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="weather-details">
                    <div class="weather-detail">
                        <i class="fas fa-tint"></i>
                        <div>
                            <span class="detail-label">Humidity</span>
                            <span class="detail-value"><?php echo $weather['current']['humidity']; ?>%</span>
                        </div>
                    </div>
                    <div class="weather-detail">
                        <i class="fas fa-wind"></i>
                        <div>
                            <span class="detail-label">Wind Speed</span>
                            <span class="detail-value"><?php echo round($weather['current']['wind_speed']); ?> km/h</span>
                        </div>
                    </div>
                    <div class="weather-detail">
                        <i class="fas fa-thermometer-half"></i>
                        <div>
                            <span class="detail-label">Feels Like</span>
                            <span class="detail-value"><?php echo round($weather['current']['feels_like'] ?? $weather['current']['temperature']); ?>°C</span>
                        </div>
                    </div>
                    <div class="weather-detail">
                        <i class="fas fa-cloud-rain"></i>
                        <div>
                            <span class="detail-label">Rainfall</span>
                            <span class="detail-value"><?php echo $weather['current']['rainfall']; ?> mm</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- 5-Day Forecast (OpenWeatherMap provides 5-day, 3-hour data, which we group by day) -->
            <div class="forecast-section">
                <h3><i class="fas fa-calendar-week"></i> 5-Day Forecast</h3>
                <?php if (empty($weather['forecast'])): ?>
                    <p class="text-muted">Forecast data not available.</p>
                <?php else: ?>
                <div class="forecast-grid">
                    <?php foreach ($weather['forecast'] as $day): ?>
                    <div class="forecast-card">
                        <div class="forecast-day"><?php echo date('D', strtotime($day['day'])); ?></div>
                        <div class="forecast-date"><?php echo date('M j', strtotime($day['day'])); ?></div>
                        <?php if (isset($day['icon'])): ?>
                            <img src="https://openweathermap.org/img/wn/<?php echo $day['icon']; ?>.png" alt="Weather icon" class="forecast-icon">
                        <?php else: ?>
                            <i class="fas fa-<?php 
                                $cond = strtolower($day['condition']);
                                if (strpos($cond, 'sun') !== false) echo 'sun';
                                elseif (strpos($cond, 'cloud') !== false) echo 'cloud';
                                elseif (strpos($cond, 'rain') !== false) echo 'cloud-rain';
                                else echo 'cloud-sun';
                            ?>"></i>
                        <?php endif; ?>
                        <div class="forecast-temp">
                            <span class="temp-max"><?php echo round($day['temp_max']); ?>°</span>
                            <span class="temp-min"><?php echo round($day['temp_min']); ?>°</span>
                        </div>
                        <div class="forecast-rain">Rain: <?php echo $day['rain_probability']; ?>%</div>
                        <div class="forecast-condition"><?php echo ucfirst($day['condition']); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
            </div>
            <?php endif; ?>
            
            <!-- Farming Recommendations (shown even if API fails, using cached or default advice) -->
            <div class="recommendations-section">
                <h3><i class="fas fa-tractor"></i> Farming Recommendations</h3>
                
                <div class="recommendations-grid">
                    <!-- General Advice -->
                    <div class="recommendation-card">
                        <h4><i class="fas fa-leaf"></i> General Advice</h4>
                        <ul>
                            <?php foreach ($planting_advice as $advice): ?>
                                <li><i class="fas fa-check-circle"></i> <?php echo $advice; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    
                    <!-- Crop-Specific Advice -->
                    <?php if (!empty($user_crops) && !$api_error): ?>
                    <div class="recommendation-card">
                        <h4><i class="fas fa-seedling"></i> Your Crops</h4>
                        <ul>
                            <?php foreach ($user_crops as $crop): 
                                $crop_advice = getPlantingAdvice($weather, strtolower($crop['crop_name']));
                            ?>
                                <li><strong><?php echo $crop['crop_name']; ?>:</strong> 
                                    <?php echo $crop_advice[array_rand($crop_advice)]; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Livestock Advice -->
                    <?php if (!$api_error): ?>
                    <div class="recommendation-card">
                        <h4><i class="fas fa-cow"></i> Livestock Care</h4>
                        <ul>
                            <?php if ($weather['current']['temperature'] > 30): ?>
                                <li><i class="fas fa-exclamation-triangle"></i> Provide shade and plenty of water</li>
                                <li><i class="fas fa-check-circle"></i> Avoid working animals during peak heat</li>
                            <?php elseif ($weather['current']['temperature'] < 15): ?>
                                <li><i class="fas fa-exclamation-triangle"></i> Provide shelter from cold</li>
                                <li><i class="fas fa-check-circle"></i> Increase feed for energy</li>
                            <?php endif; ?>
                            
                            <?php if ($weather['current']['humidity'] > 80): ?>
                                <li><i class="fas fa-exclamation-triangle"></i> High risk of respiratory issues</li>
                                <li><i class="fas fa-check-circle"></i> Ensure proper ventilation</li>
                            <?php endif; ?>
                            
                            <?php if (strpos(strtolower($weather['current']['condition']), 'rain') !== false): ?>
                                <li><i class="fas fa-check-circle"></i> Move animals to higher ground if heavy rain</li>
                                <li><i class="fas fa-check-circle"></i> Check for standing water in pastures</li>
                            <?php endif; ?>
                            
                            <li><i class="fas fa-check-circle"></i> Ensure clean water is always available</li>
                        </ul>
                    </div>
                    
                    <!-- Irrigation Advice -->
                    <div class="recommendation-card">
                        <h4><i class="fas fa-water"></i> Irrigation Needs</h4>
                        <ul>
                            <?php 
                            $rainfall = $weather['current']['rainfall'];
                            $temp = $weather['current']['temperature'];
                            
                            if ($rainfall < 1 && $temp > 25): ?>
                                <li><i class="fas fa-exclamation-triangle"></i> High irrigation need - no significant rain</li>
                                <li><i class="fas fa-check-circle"></i> Irrigate crops today</li>
                            <?php elseif ($rainfall < 5): ?>
                                <li><i class="fas fa-check-circle"></i> Moderate irrigation recommended</li>
                                <li><i class="fas fa-check-circle"></i> Check soil moisture before watering</li>
                            <?php else: ?>
                                <li><i class="fas fa-check-circle"></i> Natural rainfall sufficient</li>
                                <li><i class="fas fa-check-circle"></i> Monitor for waterlogging</li>
                            <?php endif; ?>
                            
                            <?php if ($weather['current']['humidity'] < 40): ?>
                                <li><i class="fas fa-exclamation-triangle"></i> Low humidity - increase irrigation frequency</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                    <?php else: ?>
                    <div class="recommendation-card">
                        <h4><i class="fas fa-info-circle"></i> Weather Data Unavailable</h4>
                        <ul>
                            <li><i class="fas fa-exclamation-triangle"></i> Please check your internet connection</li>
                            <li><i class="fas fa-check-circle"></i> Ensure location is correct (e.g., Nairobi,KE)</li>
                            <li><i class="fas fa-sync-alt"></i> Click refresh to try again</li>
                        </ul>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Weather Alerts -->
            <?php if (!$api_error): ?>
            <?php 
            $has_alerts = false;
            $alerts = [];
            
            if ($weather['current']['temperature'] > 35) {
                $has_alerts = true;
                $alerts[] = 'Extreme heat warning! Protect crops and livestock. Provide plenty of water.';
            }
            
            if ($weather['current']['temperature'] < 10) {
                $has_alerts = true;
                $alerts[] = 'Cold warning! Protect sensitive crops. Provide shelter for livestock.';
            }
            
            if ($weather['current']['rainfall'] > 20) {
                $has_alerts = true;
                $alerts[] = 'Heavy rainfall alert! Check drainage systems. Avoid working in fields.';
            }
            
            if ($weather['current']['wind_speed'] > 30) {
                $has_alerts = true;
                $alerts[] = 'Strong winds! Secure structures and protect young plants.';
            }
            
            // Check forecast for upcoming rain
            if (!empty($weather['forecast'])) {
                foreach ($weather['forecast'] as $day) {
                    if ($day['rain_probability'] > 70) {
                        $has_alerts = true;
                        $alerts[] = 'High chance of rain on ' . date('l', strtotime($day['day'])) . '. Plan accordingly.';
                        break;
                    }
                }
            }
            ?>
            
            <?php if ($has_alerts): ?>
            <div class="alerts-section">
                <h3><i class="fas fa-exclamation-triangle"></i> Weather Alerts</h3>
                <div class="alerts-list">
                    <?php foreach ($alerts as $alert): ?>
                        <div class="alert-item warning">
                            <i class="fas fa-exclamation-circle"></i>
                            <?php echo $alert; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function changeLocation() {
    const newLocation = prompt('Enter your farm location (e.g., Nairobi,KE or London,UK):', '<?php echo $location; ?>');
    if (newLocation && newLocation.trim()) {
        window.location.href = '?location=' + encodeURIComponent(newLocation.trim());
    }
}

// Auto-refresh weather every 30 minutes
setTimeout(function() {
    location.reload();
}, 30 * 60 * 1000);
</script>

<style>
/* Additional styles for real weather API */
.weather-icon-img {
    width: 80px;
    height: 80px;
}

.weather-location {
    font-size: 0.9rem;
    opacity: 0.9;
    margin-top: 5px;
}

.forecast-icon {
    width: 40px;
    height: 40px;
    margin: 10px auto;
}

.forecast-condition {
    font-size: 0.75rem;
    color: #666;
    margin-top: 5px;
}

.forecast-note {
    text-align: center;
    margin-top: 15px;
    color: #999;
    font-size: 0.75rem;
}

.alert-warning {
    background: #fff3e0;
    color: #f57c00;
    border-left: 4px solid #f57c00;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 15px 20px;
    margin-bottom: 20px;
    border-radius: 8px;
}

.alert-warning .btn-sm {
    padding: 5px 12px;
    font-size: 0.8rem;
}

.weather-current {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 12px;
    padding: 30px;
    margin-bottom: 30px;
    color: #fff;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
}

.weather-main {
    display: flex;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
}

.weather-icon i {
    font-size: 4rem;
}

.weather-temp {
    font-size: 3.5rem;
    font-weight: 700;
}

.weather-condition {
    font-size: 1.2rem;
    opacity: 0.9;
}

.weather-details {
    display: flex;
    gap: 30px;
    flex-wrap: wrap;
}

.weather-detail {
    display: flex;
    align-items: center;
    gap: 10px;
}

.weather-detail i {
    font-size: 1.5rem;
    opacity: 0.9;
}

.detail-label {
    display: block;
    font-size: 0.8rem;
    opacity: 0.8;
}

.detail-value {
    display: block;
    font-size: 1.2rem;
    font-weight: 600;
}

.forecast-section {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 30px;
    box-shadow: var(--card-shadow);
}

.forecast-section h3 {
    margin-bottom: 20px;
}

.forecast-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 15px;
}

.forecast-card {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 15px;
    text-align: center;
}

.forecast-card i {
    font-size: 2rem;
    color: #666;
    margin: 10px 0;
}

.forecast-day {
    font-weight: 600;
    color: #333;
}

.forecast-date {
    font-size: 0.8rem;
    color: #666;
    margin-bottom: 5px;
}

.forecast-temp {
    display: flex;
    justify-content: center;
    gap: 10px;
    margin: 5px 0;
}

.temp-max {
    color: #dc3545;
    font-weight: 600;
}

.temp-min {
    color: #007bff;
}

.forecast-rain {
    font-size: 0.8rem;
    color: #666;
}

.recommendations-section {
    margin-bottom: 30px;
}

.recommendations-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.recommendation-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: var(--card-shadow);
}

.recommendation-card h4 {
    margin-bottom: 15px;
    color: #333;
}

.recommendation-card h4 i {
    color: #28a745;
    margin-right: 8px;
}

.recommendation-card ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.recommendation-card li {
    padding: 8px 0;
    color: #666;
    display: flex;
    align-items: center;
    gap: 10px;
    border-bottom: 1px solid #f0f0f0;
}

.recommendation-card li:last-child {
    border-bottom: none;
}

.recommendation-card li i {
    color: #28a745;
    font-size: 0.9rem;
}

.recommendation-card li i.fa-exclamation-triangle {
    color: #ffc107;
}

.alerts-section {
    background: #fff3cd;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 30px;
    border-left: 4px solid #ffc107;
}

.alerts-section h3 {
    color: #856404;
    margin-bottom: 15px;
}

.alerts-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.alert-item {
    padding: 10px 15px;
    background: rgba(255,255,255,0.5);
    border-radius: 8px;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #856404;
}

.location-selector {
    background: #fff;
    padding: 10px 20px;
    border-radius: 8px;
    box-shadow: var(--card-shadow);
    display: flex;
    align-items: center;
    gap: 10px;
}

.location-selector i {
    color: #dc3545;
}

.btn-icon {
    width: 30px;
    height: 30px;
    border-radius: 6px;
    background: #f0f0f0;
    border: none;
    color: #666;
    cursor: pointer;
    transition: all 0.3s;
}

.btn-icon:hover {
    background: var(--primary);
    color: #fff;
}

.btn-sm {
    padding: 5px 12px;
    font-size: 0.8rem;
}

.btn-outline {
    background: transparent;
    border: 1px solid currentColor;
}

@media (max-width: 1024px) {
    .forecast-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 768px) {
    .weather-current {
        flex-direction: column;
        text-align: center;
    }
    
    .weather-main {
        flex-direction: column;
        justify-content: center;
    }
    
    .weather-details {
        justify-content: center;
    }
    
    .forecast-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .recommendations-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .forecast-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include '../includes/footer.php'; ?>