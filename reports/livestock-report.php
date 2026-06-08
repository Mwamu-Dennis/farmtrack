 <?php
/**
 * Livestock Report Page
 * FarmTrack - Livestock performance and health analytics
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Livestock Report";

require_once '../config/config.php';

// Get current user
$currentUser = getCurrentUser($db);

// =====================================================
// SUMMARY STATISTICS
// =====================================================

// Total animals
$stmt = $db->prepare("SELECT COUNT(*) as total FROM livestock WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total_animals = $stmt->fetch()['total'];

// Animals by health status
$stmt = $db->prepare("
    SELECT 
        health_status,
        COUNT(*) as count
    FROM livestock 
    WHERE user_id = ?
    GROUP BY health_status
");
$stmt->execute([$_SESSION['user_id']]);
$health_stats = [];
$health_breakdown = [];
while ($row = $stmt->fetch()) {
    $health_stats[$row['health_status']] = $row['count'];
    $health_breakdown[] = $row;
}

$healthy_count = $health_stats['healthy'] ?? 0;
$sick_count = ($health_stats['sick'] ?? 0) + ($health_stats['treatment'] ?? 0);

// Animals by type
$stmt = $db->prepare("
    SELECT 
        animal_type,
        COUNT(*) as count,
        SUM(CASE WHEN health_status = 'healthy' THEN 1 ELSE 0 END) as healthy,
        AVG(CASE WHEN purchase_price IS NOT NULL THEN purchase_price ELSE 0 END) as avg_price
    FROM livestock 
    WHERE user_id = ?
    GROUP BY animal_type
    ORDER BY count DESC
");
$stmt->execute([$_SESSION['user_id']]);
$type_breakdown = $stmt->fetchAll();

// Total value
$stmt = $db->prepare("SELECT SUM(purchase_price) as total_value FROM livestock WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total_value = $stmt->fetch()['total_value'] ?? 0;

// =====================================================
// HEALTH RECORDS ANALYSIS
// =====================================================

// Recent health issues (last 30 days)
$stmt = $db->prepare("
    SELECT COUNT(*) as count
    FROM health_records h
    JOIN livestock l ON h.animal_id = l.animal_id
    WHERE l.user_id = ? AND h.record_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
");
$stmt->execute([$_SESSION['user_id']]);
$recent_health_issues = $stmt->fetch()['count'];

// Most common health issues
$stmt = $db->prepare("
    SELECT 
        diagnosis,
        COUNT(*) as frequency
    FROM health_records h
    JOIN livestock l ON h.animal_id = l.animal_id
    WHERE l.user_id = ? AND diagnosis IS NOT NULL
    GROUP BY diagnosis
    ORDER BY frequency DESC
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id']]);
$common_issues = $stmt->fetchAll();

// =====================================================
// BIRTHS AND DEATHS
// =====================================================

// Births this year
$stmt = $db->prepare("
    SELECT COUNT(*) as count
    FROM livestock 
    WHERE user_id = ? AND birth_date >= DATE_SUB(NOW(), INTERVAL 1 YEAR)
");
$stmt->execute([$_SESSION['user_id']]);
$births_this_year = $stmt->fetch()['count'];

// Deaths this year
$stmt = $db->prepare("
    SELECT COUNT(*) as count
    FROM livestock 
    WHERE user_id = ? AND health_status = 'dead' AND YEAR(created_at) = YEAR(CURDATE())
");
$stmt->execute([$_SESSION['user_id']]);
$deaths_this_year = $stmt->fetch()['count'];

// Mortality rate
$mortality_rate = $total_animals > 0 ? round(($deaths_this_year / $total_animals) * 100, 1) : 0;

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-paw"></i> Livestock Report</h1>
                    <p>Health, population, and value analytics</p>
                </div>
                <div class="header-right">
                    <button onclick="exportToPDF()" class="btn btn-success">
                        <i class="fas fa-download"></i> Export PDF
                    </button>
                    <button onclick="window.print()" class="btn btn-info">
                        <i class="fas fa-print"></i> Print
                    </button>
</div>

            <!-- Summary Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $total_animals; ?></h3>
                        <p>Total Animals</p>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-paw"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $healthy_count; ?></h3>
                        <p>Healthy</p>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-heart"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $sick_count; ?></h3>
                        <p>Need Attention</p>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatCurrency($total_value); ?></h3>
                        <p>Total Value</p>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-coins"></i>
                    </div>
                </div>
            </div>

            <!-- Population by Type -->
            <div class="report-section">
                <h2><i class="fas fa-chart-pie"></i> Population by Animal Type</h2>
                
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Animal Type</th>
                            <th>Total Count</th>
                            <th>Healthy</th>
                            <th>Health Rate</th>
                            <th>Avg Purchase Price</th>
                            <th>Est. Total Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($type_breakdown as $type): 
                            $health_rate = $type['count'] > 0 ? round(($type['healthy'] / $type['count']) * 100, 1) : 0;
                            $type_value = $type['count'] * $type['avg_price'];
                        ?>
                        <tr>
                            <td><strong><?php echo ucfirst($type['animal_type']); ?></strong></td>
                            <td><?php echo $type['count']; ?></td>
                            <td><?php echo $type['healthy']; ?></td>
                            <td>
                                <div class="progress-cell">
                                    <span class="progress-value"><?php echo $health_rate; ?>%</span>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo $health_rate; ?>%"></div>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo formatCurrency($type['avg_price']); ?></td>
                            <td><?php echo formatCurrency($type_value); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Health Overview -->
            <div class="charts-row">
                <!-- Health Status Chart -->
                <div class="chart-card">
                    <h3><i class="fas fa-heartbeat"></i> Health Status Breakdown</h3>
                    <div class="chart-container">
                        <canvas id="healthChart"></canvas>
                    </div>
                </div>

                <!-- Common Health Issues -->
                <div class="chart-card">
                    <h3><i class="fas fa-notes-medical"></i> Most Common Health Issues</h3>
                    <div class="chart-container">
                        <canvas id="issuesChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Vital Statistics -->
            <div class="report-section">
                <h2><i class="fas fa-chart-line"></i> Vital Statistics</h2>
                
                <div class="vital-grid">
                    <div class="vital-card">
                        <div class="vital-icon">
                            <i class="fas fa-baby"></i>
                        </div>
                        <div class="vital-content">
                            <h4>Births This Year</h4>
                            <div class="vital-number"><?php echo $births_this_year; ?></div>
                            <p>New animals added to your farm</p>
                        </div>
                    </div>
                    
                    <div class="vital-card">
                        <div class="vital-icon warning">
                            <i class="fas fa-skull"></i>
                        </div>
                        <div class="vital-content">
                            <h4>Deaths This Year</h4>
                            <div class="vital-number"><?php echo $deaths_this_year; ?></div>
                            <p>Mortality rate: <?php echo $mortality_rate; ?>%</p>
                        </div>
                    </div>
                    
                    <div class="vital-card">
                        <div class="vital-icon info">
                            <i class="fas fa-notes-medical"></i>
                        </div>
                        <div class="vital-content">
                            <h4>Health Incidents</h4>
                            <div class="vital-number"><?php echo $recent_health_issues; ?></div>
                            <p>In the last 30 days</p>
                        </div>
                    </div>
                    
                    <div class="vital-card">
                        <div class="vital-icon success">
                            <i class="fas fa-percentage"></i>
                        </div>
                        <div class="vital-content">
                            <h4>Overall Health Rate</h4>
                            <div class="vital-number"><?php echo $total_animals > 0 ? round(($healthy_count / $total_animals) * 100, 1) : 0; ?>%</div>
                            <p><?php echo $healthy_count; ?> healthy out of <?php echo $total_animals; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recommendations -->
            <div class="recommendations-section">
                <h3><i class="fas fa-lightbulb"></i> Livestock Management Recommendations</h3>
                <ul class="recommendations-list">
                    <?php
                    $recs = [];
                    
                    if ($sick_count > 0) {
                        $recs[] = "You have $sick_count animals needing attention. Schedule veterinary visits soon.";
                    }
                    
                    if ($mortality_rate > 5) {
                        $recs[] = "Your mortality rate ({$mortality_rate}%) is high. Review housing, nutrition, and disease prevention.";
                    }
                    
                    if (!empty($common_issues)) {
                        $recs[] = "Most common issue: {$common_issues[0]['diagnosis']}. Consider preventive measures.";
                    }
                    
                    if ($births_this_year < 2 && $total_animals > 5) {
                        $recs[] = "Low birth rate. Review breeding program and consider introducing new breeding stock.";
                    }
                    
                    if (empty($recs)) {
                        $recs[] = "Your livestock operation looks healthy! Keep up the good management.";
                        $recs[] = "Consider expanding your herd with high-value breeds.";
                    }
                    
                    foreach ($recs as $rec):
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
    buttons.forEach(btn => btn.remove());
    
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
        filename: 'livestock-report.pdf',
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
<script>
// Health Status Chart
const healthCtx = document.getElementById('healthChart').getContext('2d');
new Chart(healthCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_column($health_breakdown, 'health_status')); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($health_breakdown, 'count')); ?>,
            backgroundColor: [
                '#28a745',
                '#ffc107',
                '#dc3545',
                '#6c757d'
            ],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        },
        cutout: '70%'
    }
});

// Common Issues Chart
<?php if (!empty($common_issues)): ?>
const issuesCtx = document.getElementById('issuesChart').getContext('2d');
new Chart(issuesCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_map(function($issue) {
            return strlen($issue['diagnosis']) > 20 ? substr($issue['diagnosis'], 0, 20) . '...' : $issue['diagnosis'];
        }, $common_issues)); ?>,
        datasets: [{
            label: 'Frequency',
            data: <?php echo json_encode(array_column($common_issues, 'frequency')); ?>,
            backgroundColor: '#dc3545',
            borderRadius: 6
        }]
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
<?php endif; ?>
</script>

<style>
/* Report Section */
.report-section {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 30px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
}

.report-section h2 {
    font-size: 1.3rem;
    margin-bottom: 20px;
    color: #333;
    display: flex;
    align-items: center;
    gap: 10px;
}

.report-section h2 i {
    color: #2E7D32;
}

/* Report Table Styling */
.report-table-container {
    overflow-x: auto;
    border-radius: 8px;
}

.report-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px;
}

.report-table thead {
    background: linear-gradient(135deg, #2E7D32 0%, #1B5E20 100%);
    color: white;
    position: sticky;
    top: 0;
}

.report-table th {
    padding: 14px 12px;
    text-align: left;
    font-weight: 600;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    white-space: nowrap;
    border-bottom: 2px solid #1B5E20;
}

.report-table th:first-child {
    border-radius: 8px 0 0 0;
    padding-left: 16px;
}

.report-table th:last-child {
    border-radius: 0 8px 0 0;
    text-align: center;
}

.report-table td {
    padding: 14px 12px;
    border-bottom: 1px solid #e8e8e8;
    vertical-align: middle;
    font-size: 0.9rem;
}

.report-table tbody tr {
    transition: background-color 0.2s;
}

.report-table tbody tr:hover {
    background-color: #f8fbf8;
}

.report-table td:last-child {
    text-align: center;
}

/* Progress Cell */
.progress-cell {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 120px;
}

.progress-value {
    font-size: 0.85rem;
    font-weight: 600;
    min-width: 45px;
}

.progress-cell .progress-bar {
    flex: 1;
    height: 8px;
    background: #e0e0e0;
    border-radius: 4px;
    overflow: hidden;
}

.progress-cell .progress-fill {
    height: 100%;
    background: #2E7D32;
    border-radius: 4px;
}

/* Charts Row */
.charts-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 25px;
    margin-bottom: 30px;
}

.chart-card {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
}

.chart-card h3 {
    font-size: 1.1rem;
    margin-bottom: 20px;
    color: #333;
    display: flex;
    align-items: center;
    gap: 10px;
}

.chart-card h3 i {
    color: #2E7D32;
}

.chart-container {
    height: 250px;
    position: relative;
}

/* Vital Grid */
.vital-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.vital-card {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 20px;
    transition: transform 0.3s;
}

.vital-card:hover {
    transform: translateY(-3px);
    box-shadow: var(--card-shadow);
}

.vital-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    background: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    color: #28a745;
}

.vital-icon.warning {
    color: #ffc107;
}

.vital-icon.info {
    color: #17a2b8;
}

.vital-icon.success {
    color: #28a745;
}

.vital-content {
    flex: 1;
}

.vital-content h4 {
    margin-bottom: 5px;
    font-size: 0.9rem;
    color: #666;
}

.vital-number {
    font-size: 1.8rem;
    font-weight: 700;
    color: #333;
    margin-bottom: 5px;
}

.vital-content p {
    margin: 0;
    color: #666;
    font-size: 0.85rem;
}

/* Recommendations Section */
.recommendations-section {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
}

.recommendations-section h3 {
    font-size: 1.2rem;
    margin-bottom: 20px;
    color: #333;
    display: flex;
    align-items: center;
    gap: 10px;
}

.recommendations-section h3 i {
    color: #ffc107;
}

.recommendations-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.recommendations-list li {
    padding: 12px 15px;
    margin-bottom: 10px;
    background: #f8f9fa;
    border-radius: 8px;
    display: flex;
    align-items: flex-start;
    gap: 12px;
    font-size: 0.95rem;
    color: #555;
}

.recommendations-list li i {
    color: #2E7D32;
    margin-top: 3px;
}

.recommendations-list li:last-child {
    margin-bottom: 0;
}

/* Responsive */
@media (max-width: 768px) {
    .charts-row {
        grid-template-columns: 1fr;
    }
    
    .report-section {
        padding: 15px;
    }
    
    .report-table th,
    .report-table td {
        padding: 10px 8px;
        font-size: 0.85rem;
    }
    
    .vital-grid {
        grid-template-columns: 1fr;
    }
    
    .recommendations-section {
        padding: 15px;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
