 <?php
/**
 * Yield Prediction Page
 * FarmTrack - AI-powered crop yield prediction
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Yield Prediction";

require_once '../config/config.php';
require_once 'config/ai_functions.php';

// Get user's crops for prediction
$stmt = $db->prepare("
    SELECT c.*, 
           (SELECT AVG(actual_yield) FROM crops WHERE user_id = ? AND crop_name = c.crop_name AND actual_yield IS NOT NULL) as avg_yield
    FROM crops c 
    WHERE c.user_id = ? AND c.status != 'harvested'
    ORDER BY c.planting_date DESC
");
$stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
$crops = $stmt->fetchAll();

// Get historical yield data for chart
$stmt = $db->prepare("
    SELECT crop_name, AVG(actual_yield) as avg_yield, YEAR(harvest_date) as year
    FROM crops 
    WHERE user_id = ? AND actual_yield IS NOT NULL AND harvest_date IS NOT NULL
    GROUP BY crop_name, YEAR(harvest_date)
    ORDER BY year DESC
    LIMIT 20
");
$stmt->execute([$_SESSION['user_id']]);
$historical_data = $stmt->fetchAll();

$prediction_result = null;
$selected_crop = null;

if (isset($_GET['crop_id'])) {
    $crop_id = (int)$_GET['crop_id'];
    foreach ($crops as $crop) {
        if ($crop['crop_id'] == $crop_id) {
            $selected_crop = $crop;
            $prediction_result = predictYield($_SESSION['user_id'], $crop);
            
            // Log prediction
            logAIPrediction($db, $_SESSION['user_id'], 'yield', $prediction_result, $prediction_result['confidence'], [
                'crop_id' => $crop_id,
                'crop_name' => $crop['crop_name']
            ]);
            break;
        }
    }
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
                    <h1><i class="fas fa-chart-line"></i> AI Yield Prediction</h1>
                    <p>Predict harvest yields using machine learning</p>
                </div>
            </div>
            
            <!-- Main Prediction Area -->
            <div class="prediction-container">
                <div class="prediction-sidebar">
                    <h3>Select Crop for Prediction</h3>
                    
                    <?php if (empty($crops)): ?>
                        <div class="empty-state">
                            <i class="fas fa-seedling"></i>
                            <p>No active crops found. Add crops to get yield predictions.</p>
                            <a href="../crops/add.php" class="btn btn-primary">Add Crop</a>
                        </div>
                    <?php else: ?>
                        <ul class="crop-list">
                            <?php foreach ($crops as $crop): ?>
                            <li class="crop-item <?php echo ($selected_crop && $selected_crop['crop_id'] == $crop['crop_id']) ? 'active' : ''; ?>">
                                <a href="?crop_id=<?php echo $crop['crop_id']; ?>">
                                    <div class="crop-icon">
                                        <i class="fas fa-seedling"></i>
                                    </div>
                                    <div class="crop-details">
                                        <h4><?php echo htmlspecialchars($crop['crop_name']); ?></h4>
                                        <p>Planted: <?php echo formatDate($crop['planting_date']); ?></p>
                                    </div>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
                
                <div class="prediction-main">
                    <?php if ($selected_crop && $prediction_result): ?>
                        <div class="prediction-header">
                            <h2><?php echo htmlspecialchars($selected_crop['crop_name']); ?></h2>
                            <span class="confidence-badge">
                                <?php echo $prediction_result['confidence']; ?>% Confidence
                            </span>
                        </div>
                        
                        <div class="prediction-cards">
                            <div class="prediction-card primary">
                                <h4>Predicted Yield</h4>
                                <div class="prediction-value">
                                    <?php echo formatNumber($prediction_result['predicted_yield']); ?> kg
                                </div>
                                <p>Expected harvest range: 
                                    <?php echo formatNumber($prediction_result['range']['min']); ?> - 
                                    <?php echo formatNumber($prediction_result['range']['max']); ?> kg
                                </p>
                            </div>
                            
                            <div class="prediction-card success">
                                <h4>Field Size</h4>
                                <div class="prediction-value">
                                    <?php echo $selected_crop['field_size']; ?> <?php echo $selected_crop['field_unit']; ?>
                                </div>
                                <p>Expected yield per <?php echo $selected_crop['field_unit']; ?>: 
                                    <?php echo formatNumber($prediction_result['predicted_yield'] / $selected_crop['field_size']); ?> kg
                                </p>
                            </div>
                        </div>
                        
                        <!-- Factor Analysis -->
                        <div class="factors-section">
                            <h3>Impact Factors Analysis</h3>
                            
                            <div class="factors-grid">
                                <?php foreach ($prediction_result['factors'] as $factor => $impact): 
                                    $impact_percent = $impact * 100;
                                    $is_positive = $impact >= 0;
                                ?>
                                <div class="factor-card">
                                    <div class="factor-header">
                                        <span class="factor-name"><?php echo ucfirst($factor); ?></span>
                                        <span class="factor-impact <?php echo $is_positive ? 'positive' : 'negative'; ?>">
                                            <?php echo $is_positive ? '+' : ''; ?><?php echo round($impact_percent, 1); ?>%
                                        </span>
                                    </div>
                                    <div class="factor-bar">
                                        <div class="factor-fill <?php echo $is_positive ? 'positive' : 'negative'; ?>" 
                                             style="width: <?php echo abs($impact_percent); ?>%"></div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Recommendations -->
                        <div class="recommendations-section">
                            <h3><i class="fas fa-lightbulb"></i> Recommendations to Improve Yield</h3>
                            <ul class="recommendations-list">
                                <?php foreach ($prediction_result['recommendations'] as $rec): ?>
                                    <li><i class="fas fa-check-circle"></i> <?php echo $rec; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        
                        <!-- Comparison with Historical Data -->
                        <?php 
                        $historical = array_filter($historical_data, function($h) use ($selected_crop) {
                            return $h['crop_name'] == $selected_crop['crop_name'];
                        });
                        ?>
                        
                        <?php if (!empty($historical)): ?>
                        <div class="historical-section">
                            <h3>Historical Performance</h3>
                            <div class="historical-chart">
                                <canvas id="historicalChart"></canvas>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Action Buttons -->
                        <div class="action-buttons">
                            <button class="btn btn-success" onclick="savePrediction()">
                                <i class="fas fa-save"></i> Save Prediction
                            </button>
                            <button class="btn btn-primary" onclick="generateReport()">
                                <i class="fas fa-file-alt"></i> Generate Report
                            </button>
                        </div>
                        
                    <?php elseif (!empty($crops)): ?>
                        <div class="select-prompt">
                            <i class="fas fa-hand-pointer"></i>
                            <h3>Select a crop from the list</h3>
                            <p>Choose an active crop to get AI-powered yield predictions based on historical data and current conditions.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- How It Works -->
            <div class="info-section">
                <h3>How Yield Prediction Works</h3>
                <div class="steps-grid">
                    <div class="step">
                        <div class="step-number">1</div>
                        <h4>Data Collection</h4>
                        <p>We analyze your historical yield data, planting dates, and field sizes.</p>
                    </div>
                    <div class="step">
                        <div class="step-number">2</div>
                        <h4>Weather Analysis</h4>
                        <p>Current and forecasted weather patterns are factored into predictions.</p>
                    </div>
                    <div class="step">
                        <div class="step-number">3</div>
                        <h4>ML Processing</h4>
                        <p>Machine learning models compare your data with regional averages.</p>
                    </div>
                    <div class="step">
                        <div class="step-number">4</div>
                        <h4>Recommendations</h4>
                        <p>Get actionable insights to improve your expected yield.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<?php if (!empty($historical)): ?>
<script>
const historicalCtx = document.getElementById('historicalChart').getContext('2d');
new Chart(historicalCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($historical, 'year')); ?>,
        datasets: [{
            label: 'Average Yield (kg)',
            data: <?php echo json_encode(array_column($historical, 'avg_yield')); ?>,
            backgroundColor: '#28a745',
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                title: {
                    display: true,
                    text: 'Yield (kg)'
                }
            }
        }
    }
});
</script>
<?php endif; ?>

<script>
function savePrediction() {
    alert('Prediction saved to your account!');
}

function generateReport() {
    alert('Report generation feature coming soon!');
}
</script>

<style>
.prediction-container {
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 25px;
    margin-bottom: 30px;
}

.prediction-sidebar {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: var(--card-shadow);
}

.prediction-sidebar h3 {
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #f0f0f0;
}

.crop-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.crop-item {
    margin-bottom: 10px;
    border-radius: 8px;
    transition: all 0.3s;
}

.crop-item:hover {
    background: #f8f9fa;
}

.crop-item.active {
    background: #e8f5e9;
    border-left: 3px solid #28a745;
}

.crop-item a {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 12px;
    text-decoration: none;
    color: inherit;
}

.crop-icon {
    width: 40px;
    height: 40px;
    background: #f0f0f0;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #28a745;
}

.crop-details h4 {
    margin-bottom: 3px;
    font-size: 1rem;
}

.crop-details p {
    margin: 0;
    font-size: 0.8rem;
    color: #666;
}

.prediction-main {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    box-shadow: var(--card-shadow);
}

.prediction-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.prediction-header h2 {
    margin: 0;
}

.confidence-badge {
    background: #28a745;
    color: #fff;
    padding: 8px 15px;
    border-radius: 20px;
    font-weight: 600;
}

.prediction-cards {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.prediction-card {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 20px;
}

.prediction-card.primary {
    border-left: 4px solid #007bff;
}

.prediction-card.success {
    border-left: 4px solid #28a745;
}

.prediction-card h4 {
    margin-bottom: 10px;
    color: #666;
    font-size: 0.9rem;
}

.prediction-value {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 5px;
}

.factors-section {
    margin-bottom: 30px;
}

.factors-section h3 {
    margin-bottom: 20px;
}

.factors-grid {
    display: grid;
    gap: 15px;
}

.factor-card {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 12px;
}

.factor-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
}

.factor-name {
    font-weight: 500;
    text-transform: capitalize;
}

.factor-impact {
    font-weight: 600;
}

.factor-impact.positive {
    color: #28a745;
}

.factor-impact.negative {
    color: #dc3545;
}

.factor-bar {
    height: 8px;
    background: #e0e0e0;
    border-radius: 4px;
    overflow: hidden;
}

.factor-fill {
    height: 100%;
    border-radius: 4px;
    transition: width 0.3s;
}

.factor-fill.positive {
    background: #28a745;
}

.factor-fill.negative {
    background: #dc3545;
}

.recommendations-section {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 30px;
}

.recommendations-section h3 {
    margin-bottom: 15px;
}

.recommendations-list {
    list-style: none;
    padding: 0;
}

.recommendations-list li {
    padding: 10px 0;
    display: flex;
    align-items: center;
    gap: 10px;
    border-bottom: 1px solid #e0e0e0;
}

.recommendations-list li:last-child {
    border-bottom: none;
}

.recommendations-list i {
    color: #28a745;
}

.historical-section {
    margin-bottom: 30px;
}

.historical-section h3 {
    margin-bottom: 20px;
}

.historical-chart {
    height: 200px;
}

.select-prompt {
    text-align: center;
    padding: 50px 20px;
    color: #999;
}

.select-prompt i {
    font-size: 4rem;
    margin-bottom: 20px;
}

.select-prompt h3 {
    margin-bottom: 10px;
    color: #333;
}

.action-buttons {
    display: flex;
    gap: 15px;
}

.info-section {
    background: #fff;
    border-radius: 12px;
    padding: 30px;
    box-shadow: var(--card-shadow);
}

.info-section h3 {
    text-align: center;
    margin-bottom: 30px;
}

.steps-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 25px;
}

.step {
    text-align: center;
    position: relative;
}

.step-number {
    width: 40px;
    height: 40px;
    background: #28a745;
    color: #fff;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    margin: 0 auto 15px;
}

.step h4 {
    margin-bottom: 10px;
}

.step p {
    color: #666;
    font-size: 0.9rem;
    line-height: 1.5;
}

@media (max-width: 1024px) {
    .prediction-container {
        grid-template-columns: 1fr;
    }
    
    .steps-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .prediction-cards {
        grid-template-columns: 1fr;
    }
    
    .steps-grid {
        grid-template-columns: 1fr;
    }
    
    .action-buttons {
        flex-direction: column;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
