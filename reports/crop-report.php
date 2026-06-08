 <?php
/**
 * Crop Report Page
 * FarmTrack - Detailed crop performance analytics
 */

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Crop Performance Report";
$pageDescription = "Analyze your crop yields and performance";

// Include configuration
require_once '../config/config.php';

// Get current user
$currentUser = getCurrentUser($db);

// Date range filter
$year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$season = isset($_GET['season']) ? $_GET['season'] : 'all';

// =====================================================
// SUMMARY STATISTICS
// =====================================================

// Total crops planted this year
$stmt = $db->prepare("
    SELECT COUNT(*) as total 
    FROM crops 
    WHERE user_id = ? AND YEAR(planting_date) = ?
");
$stmt->execute([$_SESSION['user_id'], $year]);
$total_crops = $stmt->fetch()['total'];

// Harvested crops this year
$stmt = $db->prepare("
    SELECT COUNT(*) as total 
    FROM crops 
    WHERE user_id = ? AND status = 'harvested' AND YEAR(harvest_date) = ?
");
$stmt->execute([$_SESSION['user_id'], $year]);
$harvested_crops = $stmt->fetch()['total'];

// Total yield this year
$stmt = $db->prepare("
    SELECT SUM(actual_yield) as total_yield 
    FROM crops 
    WHERE user_id = ? AND status = 'harvested' AND YEAR(harvest_date) = ?
");
$stmt->execute([$_SESSION['user_id'], $year]);
$total_yield = $stmt->fetch()['total_yield'] ?? 0;

// Average yield per crop
$stmt = $db->prepare("
    SELECT AVG(actual_yield) as avg_yield 
    FROM crops 
    WHERE user_id = ? AND status = 'harvested' AND YEAR(harvest_date) = ?
");
$stmt->execute([$_SESSION['user_id'], $year]);
$avg_yield = $stmt->fetch()['avg_yield'] ?? 0;

// Success rate (harvested vs planted)
$success_rate = $total_crops > 0 ? round(($harvested_crops / $total_crops) * 100, 1) : 0;

// =====================================================
// CROP PERFORMANCE BY TYPE
// =====================================================

$stmt = $db->prepare("
    SELECT 
        crop_name,
        COUNT(*) as times_planted,
        SUM(CASE WHEN status = 'harvested' THEN 1 ELSE 0 END) as times_harvested,
        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as times_failed,
        AVG(expected_yield) as avg_expected,
        AVG(actual_yield) as avg_actual,
        SUM(actual_yield) as total_yield,
        AVG(actual_yield / NULLIF(expected_yield, 0)) * 100 as yield_ratio
    FROM crops 
    WHERE user_id = ? AND YEAR(planting_date) = ?
    GROUP BY crop_name
    ORDER BY total_yield DESC
");
$stmt->execute([$_SESSION['user_id'], $year]);
$crop_performance = $stmt->fetchAll();

// =====================================================
// MONTHLY PLANTING/HARVEST TRENDS
// =====================================================

$monthly_data = [];
for ($m = 1; $m <= 12; $m++) {
    $month_name = date('F', mktime(0, 0, 0, $m, 1));
    
    // Plantings in this month
    $stmt = $db->prepare("
        SELECT COUNT(*) as count 
        FROM crops 
        WHERE user_id = ? AND MONTH(planting_date) = ? AND YEAR(planting_date) = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $m, $year]);
    $plantings = $stmt->fetch()['count'];
    
    // Harvests in this month
    $stmt = $db->prepare("
        SELECT COUNT(*) as count 
        FROM crops 
        WHERE user_id = ? AND MONTH(harvest_date) = ? AND YEAR(harvest_date) = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $m, $year]);
    $harvests = $stmt->fetch()['count'];
    
    $monthly_data[] = [
        'month' => $month_name,
        'plantings' => $plantings,
        'harvests' => $harvests
    ];
}

// =====================================================
// TOP PERFORMING CROPS
// =====================================================

$stmt = $db->prepare("
    SELECT 
        crop_name,
        AVG(actual_yield) as avg_yield,
        COUNT(*) as plantings,
        SUM(actual_yield) as total_yield
    FROM crops 
    WHERE user_id = ? AND status = 'harvested'
    GROUP BY crop_name
    HAVING COUNT(*) >= 2
    ORDER BY avg_yield DESC
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id']]);
$top_crops = $stmt->fetchAll();

// =====================================================
// SEASONAL COMPARISON (if we have previous years)
// =====================================================

$previous_year = $year - 1;
$stmt = $db->prepare("
    SELECT 
        YEAR(harvest_date) as year,
        SUM(actual_yield) as total_yield,
        COUNT(*) as harvests
    FROM crops 
    WHERE user_id = ? AND status = 'harvested' AND YEAR(harvest_date) IN (?, ?)
    GROUP BY YEAR(harvest_date)
");
$stmt->execute([$_SESSION['user_id'], $previous_year, $year]);
$yearly_comparison = $stmt->fetchAll();

$previous_yield = 0;
$current_yield = 0;
foreach ($yearly_comparison as $data) {
    if ($data['year'] == $previous_year) {
        $previous_yield = $data['total_yield'];
    } elseif ($data['year'] == $year) {
        $current_yield = $data['total_yield'];
    }
}

$yield_change = $previous_yield > 0 ? round((($current_yield - $previous_yield) / $previous_yield) * 100, 1) : 0;

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-chart-bar"></i> Crop Performance Report</h1>
                    <p>Analyze your crop yields and farming efficiency</p>
                </div>
                <div class="header-right">
                    <button onclick="exportToPDF()" class="btn btn-success">
                        <i class="fas fa-download"></i> Export PDF
                    </button>
                    <button onclick="window.print()" class="btn btn-info">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </div>

            <!-- Report Filters -->
            <div class="filters-section">
                <form method="GET" action="" class="filters-form">
                    <div class="filter-group">
                        <label for="year">Select Year:</label>
                        <select name="year" id="year" onchange="this.form.submit()">
                            <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                                <option value="<?php echo $y; ?>" <?php echo $year == $y ? 'selected' : ''; ?>>
                                    <?php echo $y; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="season">Season:</label>
                        <select name="season" id="season" onchange="this.form.submit()">
                            <option value="all" <?php echo $season == 'all' ? 'selected' : ''; ?>>All Seasons</option>
                            <option value="long_rains" <?php echo $season == 'long_rains' ? 'selected' : ''; ?>>Long Rains (Mar-May)</option>
                            <option value="short_rains" <?php echo $season == 'short_rains' ? 'selected' : ''; ?>>Short Rains (Oct-Dec)</option>
                            <option value="dry" <?php echo $season == 'dry' ? 'selected' : ''; ?>>Dry Season (Jun-Sep)</option>
                        </select>
                    </div>
                </form>
            </div>

            <!-- Summary Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $total_crops; ?></h3>
                        <p>Total Crops Planted</p>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-seedling"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $harvested_crops; ?></h3>
                        <p>Successfully Harvested</p>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatNumber($total_yield); ?> kg</h3>
                        <p>Total Yield</p>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-weight"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $success_rate; ?>%</h3>
                        <p>Success Rate</p>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
            </div>

            <!-- Year Comparison Banner -->
            <?php if ($previous_yield > 0): ?>
            <div class="comparison-banner <?php echo $yield_change >= 0 ? 'positive' : 'negative'; ?>">
                <div class="comparison-icon">
                    <i class="fas fa-<?php echo $yield_change >= 0 ? 'arrow-up' : 'arrow-down'; ?>"></i>
                </div>
                <div class="comparison-content">
                    <h3>
                        <?php echo $yield_change >= 0 ? '+' : ''; ?><?php echo $yield_change; ?>% 
                        <?php echo $yield_change >= 0 ? 'increase' : 'decrease'; ?> from <?php echo $previous_year; ?>
                    </h3>
                    <p>Total yield: <?php echo formatNumber($current_yield); ?> kg vs <?php echo formatNumber($previous_yield); ?> kg last year</p>
                </div>
            </div>
            <?php endif; ?>

            <!-- Crop Performance Table -->
            <div class="report-section">
                <h2><i class="fas fa-table"></i> Crop Performance Details</h2>
                
                <?php if (empty($crop_performance)): ?>
                    <div class="empty-state">
                        <i class="fas fa-seedling"></i>
                        <h3>No Crop Data Available</h3>
                        <p>Start planting crops to see performance reports.</p>
                        <a href="../crops/add.php" class="btn btn-primary">Add Your First Crop</a>
                    </div>
                <?php else: ?>
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th>Crop</th>
                                <th>Times Planted</th>
                                <th>Harvested</th>
                                <th>Failed</th>
                                <th>Avg Expected (kg)</th>
                                <th>Avg Actual (kg)</th>
                                <th>Total Yield (kg)</th>
                                <th>Success Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($crop_performance as $crop): 
                                $crop_success_rate = $crop['times_planted'] > 0 ? round(($crop['times_harvested'] / $crop['times_planted']) * 100, 1) : 0;
                            ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($crop['crop_name']); ?></strong></td>
                                <td><?php echo $crop['times_planted']; ?></td>
                                <td><?php echo $crop['times_harvested']; ?></td>
                                <td><?php echo $crop['times_failed']; ?></td>
                                <td><?php echo formatNumber($crop['avg_expected']); ?></td>
                                <td><?php echo formatNumber($crop['avg_actual']); ?></td>
                                <td><strong><?php echo formatNumber($crop['total_yield']); ?></strong></td>
                                <td>
                                    <div class="progress-cell">
                                        <span class="progress-value"><?php echo $crop_success_rate; ?>%</span>
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo $crop_success_rate; ?>%"></div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <!-- Charts Row -->
            <div class="charts-row">
                <!-- Monthly Trends Chart -->
                <div class="chart-card">
                    <h3><i class="fas fa-calendar-alt"></i> Monthly Planting & Harvesting Trends</h3>
                    <div class="chart-container">
                        <canvas id="monthlyChart"></canvas>
                    </div>
                </div>

                <!-- Top Crops Chart -->
                <?php if (!empty($top_crops)): ?>
                <div class="chart-card">
                    <h3><i class="fas fa-trophy"></i> Top Performing Crops</h3>
                    <div class="chart-container">
                        <canvas id="topCropsChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Yield Analysis -->
            <div class="report-section">
                <h2><i class="fas fa-chart-line"></i> Yield Analysis</h2>
                
                <div class="analysis-grid">
                    <div class="analysis-card">
                        <h4>Average Yield per Crop</h4>
                        <div class="analysis-value"><?php echo formatNumber($avg_yield); ?> kg</div>
                        <p>Across all harvested crops</p>
                    </div>
                    
                    <div class="analysis-card">
                        <h4>Most Productive Crop</h4>
                        <?php if (!empty($top_crops)): ?>
                            <div class="analysis-value"><?php echo $top_crops[0]['crop_name']; ?></div>
                            <p><?php echo formatNumber($top_crops[0]['avg_yield']); ?> kg average</p>
                        <?php else: ?>
                            <div class="analysis-value">-</div>
                            <p>No data available</p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="analysis-card">
                        <h4>Yield vs Expected</h4>
                        <?php 
                        $yield_ratio_avg = 0;
                        $count = 0;
                        foreach ($crop_performance as $crop) {
                            if ($crop['yield_ratio'] > 0) {
                                $yield_ratio_avg += $crop['yield_ratio'];
                                $count++;
                            }
                        }
                        $avg_ratio = $count > 0 ? round($yield_ratio_avg / $count, 1) : 0;
                        ?>
                        <div class="analysis-value"><?php echo $avg_ratio; ?>%</div>
                        <p>of expected yield achieved</p>
                    </div>
                </div>
            </div>

            <!-- Recommendations -->
            <div class="recommendations-section">
                <h3><i class="fas fa-lightbulb"></i> Recommendations</h3>
                <ul class="recommendations-list">
                    <?php
                    $recommendations = [];
                    
                    // Success rate recommendation
                    if ($success_rate < 70) {
                        $recommendations[] = "Your crop success rate is {$success_rate}%. Consider reviewing your farming practices, soil health, and pest control measures.";
                    }
                    
                    // Yield ratio recommendation
                    if ($avg_ratio < 80) {
                        $recommendations[] = "You're achieving only {$avg_ratio}% of expected yields. Consider soil testing and optimizing fertilizer application.";
                    }
                    
                    // Top crop recommendation
                    if (!empty($top_crops)) {
                        $recommendations[] = "{$top_crops[0]['crop_name']} is your best performer. Consider allocating more area to this crop next season.";
                    }
                    
                    // Diversity recommendation
                    if (count($crop_performance) < 3) {
                        $recommendations[] = "You're planting few crop varieties. Consider diversifying to spread risk and improve soil health through rotation.";
                    }
                    
                    // If no specific recommendations
                    if (empty($recommendations)) {
                        $recommendations[] = "Your crop performance looks good! Keep up the excellent work.";
                        $recommendations[] = "Consider experimenting with new high-value crops to increase profitability.";
                    }
                    
                    foreach ($recommendations as $rec):
                    ?>
                        <li><i class="fas fa-check-circle"></i> <?php echo $rec; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
// Monthly Trends Chart
const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
new Chart(monthlyCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($monthly_data, 'month')); ?>,
        datasets: [
            {
                label: 'Plantings',
                data: <?php echo json_encode(array_column($monthly_data, 'plantings')); ?>,
                borderColor: '#28a745',
                backgroundColor: 'rgba(40, 167, 69, 0.1)',
                tension: 0.4,
                fill: true
            },
            {
                label: 'Harvests',
                data: <?php echo json_encode(array_column($monthly_data, 'harvests')); ?>,
                borderColor: '#ffc107',
                backgroundColor: 'rgba(255, 193, 7, 0.1)',
                tension: 0.4,
                fill: true
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        }
    }
});

<?php if (!empty($top_crops)): ?>
// Top Crops Chart
const topCropsCtx = document.getElementById('topCropsChart').getContext('2d');
new Chart(topCropsCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($top_crops, 'crop_name')); ?>,
        datasets: [{
            label: 'Average Yield (kg)',
            data: <?php echo json_encode(array_column($top_crops, 'avg_yield')); ?>,
            backgroundColor: [
                '#28a745',
                '#17a2b8',
                '#ffc107',
                '#dc3545',
                '#6610f2'
            ],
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
<?php endif; ?>

function exportToPDF() {
    const btn = event.target;
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
    btn.disabled = true;
    
    // Get the dashboard content element
    const element = document.querySelector('.dashboard-content');
    
    // Clone the element to modify it for PDF
    const clone = element.cloneNode(true);
    
    // Remove buttons from the clone
    const buttons = clone.querySelectorAll('.btn');
    buttons.forEach(b => b.remove());
    
    // Create a temporary container
    const container = document.createElement('div');
    container.appendChild(clone);
    container.style.width = '1200px';
    container.style.padding = '20px';
    container.style.background = '#fff';
    document.body.appendChild(container);
    
    // PDF generation options
    const opt = {
        margin: 10,
        filename: 'crop-report.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2, useCORS: true },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
    };
    
    // Generate PDF
    html2pdf().set(opt).from(container).save().then(() => {
        document.body.removeChild(container);
        btn.innerHTML = originalText;
        btn.disabled = false;
    }).catch(err => {
        console.error('PDF generation failed:', err);
        alert('Failed to generate PDF. Please try again.');
        document.body.removeChild(container);
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
}
</script>

<style>
.report-section {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 30px;
    box-shadow: var(--card-shadow);
}

.report-section h2 {
    margin-bottom: 20px;
    font-size: 1.3rem;
    display: flex;
    align-items: center;
    gap: 10px;
}

.report-table {
    width: 100%;
    border-collapse: collapse;
}

.report-table th {
    text-align: left;
    padding: 15px;
    background: #f8f9fa;
    font-weight: 600;
    color: #333;
    font-size: 0.9rem;
}

.report-table td {
    padding: 15px;
    border-bottom: 1px solid #f0f0f0;
}

.report-table tr:hover {
    background: #f8f9fa;
}

.progress-cell {
    display: flex;
    flex-direction: column;
    gap: 5px;
    min-width: 100px;
}

.progress-value {
    font-size: 0.9rem;
    font-weight: 600;
}

.progress-bar {
    height: 6px;
    background: #e0e0e0;
    border-radius: 3px;
    overflow: hidden;
    width: 100px;
}

.progress-fill {
    height: 100%;
    background: #28a745;
    border-radius: 3px;
}

.comparison-banner {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 30px;
    box-shadow: var(--card-shadow);
    display: flex;
    align-items: center;
    gap: 25px;
    border-left: 5px solid;
}

.comparison-banner.positive {
    border-left-color: #28a745;
    background: linear-gradient(to right, #f0fff4, #fff);
}

.comparison-banner.negative {
    border-left-color: #dc3545;
    background: linear-gradient(to right, #fff5f5, #fff);
}

.comparison-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: #f8f9fa;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
}

.positive .comparison-icon {
    color: #28a745;
}

.negative .comparison-icon {
    color: #dc3545;
}

.comparison-content h3 {
    margin-bottom: 5px;
}

.comparison-content p {
    margin: 0;
    color: #666;
}

.analysis-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
}

.analysis-card {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 20px;
    text-align: center;
}

.analysis-card h4 {
    color: #666;
    font-size: 0.9rem;
    margin-bottom: 10px;
}

.analysis-value {
    font-size: 1.8rem;
    font-weight: 700;
    color: #333;
    margin-bottom: 5px;
}

.analysis-card p {
    margin: 0;
    color: #666;
    font-size: 0.85rem;
}

.recommendations-section {
    background: #fff3cd;
    border-radius: 12px;
    padding: 25px;
    margin-top: 30px;
    border-left: 4px solid #ffc107;
}

.recommendations-section h3 {
    color: #856404;
    margin-bottom: 15px;
}

.recommendations-list {
    list-style: none;
    padding: 0;
}

.recommendations-list li {
    padding: 10px 0;
    color: #856404;
    display: flex;
    align-items: center;
    gap: 10px;
    border-bottom: 1px solid rgba(255, 193, 7, 0.3);
}

.recommendations-list li:last-child {
    border-bottom: none;
}

.recommendations-list i {
    color: #28a745;
}

@media (max-width: 768px) {
    .report-table {
        display: block;
        overflow-x: auto;
    }
    
    .analysis-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
