<?php
/**
 * AI Models Management
 * FarmTrack - View and manage AI models (Dashboard version)
 */

session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "AI Models";
$pageDescription = "Manage AI models and monitor performance";

// Include configuration
require_once '../config/config.php';

// Get current user for sidebar
$currentUser = getCurrentUser($db);

// Sample AI models data (in a real app, this would come from database)
$aiModels = [
    [
        'id' => 1,
        'name' => 'Crop Disease Detection',
        'type' => 'Image Classification',
        'version' => '2.1.0',
        'accuracy' => 94.5,
        'status' => 'active',
        'last_trained' => '2024-03-15',
        'total_predictions' => 12543,
        'description' => 'Detects diseases in crops from uploaded images'
    ],
    [
        'id' => 2,
        'name' => 'Livestock Disease Detection',
        'type' => 'Image Classification',
        'version' => '1.8.2',
        'accuracy' => 89.2,
        'status' => 'active',
        'last_trained' => '2024-03-10',
        'total_predictions' => 8732,
        'description' => 'Identifies diseases in livestock from photos'
    ],
    [
        'id' => 3,
        'name' => 'Yield Prediction',
        'type' => 'Regression',
        'version' => '3.0.1',
        'accuracy' => 87.8,
        'status' => 'active',
        'last_trained' => '2024-03-05',
        'total_predictions' => 5678,
        'description' => 'Predicts crop yields based on historical data'
    ],
    [
        'id' => 4,
        'name' => 'Weather Intelligence',
        'type' => 'Time Series',
        'version' => '1.5.0',
        'accuracy' => 92.1,
        'status' => 'active',
        'last_trained' => '2024-03-01',
        'total_predictions' => 15432,
        'description' => 'Provides weather forecasts and farming recommendations'
    ],
    [
        'id' => 5,
        'name' => 'Price Prediction',
        'type' => 'Regression',
        'version' => '0.9.5',
        'accuracy' => 76.3,
        'status' => 'development',
        'last_trained' => '2024-02-20',
        'total_predictions' => 2341,
        'description' => 'Predicts market prices for crops and livestock'
    ]
];

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-brain"></i> AI Models Management</h1>
                    <p>Monitor and manage artificial intelligence models</p>
                </div>
                <div class="header-right">
                    <button class="btn btn-primary" onclick="trainAllModels()">
                        <i class="fas fa-sync-alt"></i> Retrain All
                    </button>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo count($aiModels); ?></h3>
                        <p>Total Models</p>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-robot"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo array_sum(array_column($aiModels, 'total_predictions')); ?></h3>
                        <p>Total Predictions</p>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo round(array_sum(array_column($aiModels, 'accuracy')) / count($aiModels), 1); ?>%</h3>
                        <p>Avg. Accuracy</p>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-bullseye"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>4</h3>
                        <p>Active Models</p>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
            </div>

            <!-- Models Table -->
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Model Name</th>
                            <th>Type</th>
                            <th>Version</th>
                            <th>Accuracy</th>
                            <th>Status</th>
                            <th>Last Trained</th>
                            <th>Predictions</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($aiModels as $model): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($model['name']); ?></strong>
                                <br><small><?php echo htmlspecialchars($model['description']); ?></small>
                            </td>
                            <td><?php echo $model['type']; ?></td>
                            <td><?php echo $model['version']; ?></td>
                            <td>
                                <div class="accuracy-cell">
                                    <span class="accuracy-value"><?php echo $model['accuracy']; ?>%</span>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo $model['accuracy']; ?>%; 
                                            background-color: <?php echo $model['accuracy'] >= 90 ? '#28a745' : ($model['accuracy'] >= 80 ? '#ffc107' : '#dc3545'); ?>;">
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $model['status']; ?>">
                                    <?php echo ucfirst($model['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('d M Y', strtotime($model['last_trained'])); ?></td>
                            <td><?php echo number_format($model['total_predictions']); ?></td>
                            <td class="actions">
                                <button class="btn-icon" onclick="viewModel(<?php echo $model['id']; ?>)" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn-icon" onclick="trainModel(<?php echo $model['id']; ?>)" title="Retrain Model">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                                <button class="btn-icon" onclick="configureModel(<?php echo $model['id']; ?>)" title="Configure">
                                    <i class="fas fa-cog"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Performance Chart -->
            <div class="chart-card">
                <h3><i class="fas fa-chart-line"></i> Model Performance Trend</h3>
                <div class="chart-container">
                    <canvas id="performanceChart"></canvas>
                </div>
            </div>

            <!-- Training Queue -->
            <div class="queue-card">
                <h3><i class="fas fa-tasks"></i> Training Queue</h3>
                <div class="queue-list">
                    <div class="queue-item">
                        <div class="queue-info">
                            <strong>Price Prediction Model</strong>
                            <span class="queue-status status-pending">Pending</span>
                        </div>
                        <div class="queue-progress">
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: 0%;"></div>
                            </div>
                        </div>
                    </div>
                    <div class="queue-item">
                        <div class="queue-info">
                            <strong>Livestock Disease Detection</strong>
                            <span class="queue-status status-training">Training</span>
                        </div>
                        <div class="queue-progress">
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: 45%; background-color: #ffc107;"></div>
                            </div>
                        </div>
                    </div>
                    <div class="queue-item">
                        <div class="queue-info">
                            <strong>Weather Intelligence</strong>
                            <span class="queue-status status-completed">Completed</span>
                        </div>
                        <div class="queue-progress">
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: 100%; background-color: #28a745;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Performance Chart
const ctx = document.getElementById('performanceChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
        datasets: [
            {
                label: 'Crop Disease Detection',
                data: [91, 92, 93, 94, 94.5, 94.5],
                borderColor: '#28a745',
                backgroundColor: 'rgba(40, 167, 69, 0.1)',
                tension: 0.4
            },
            {
                label: 'Livestock Disease',
                data: [85, 86, 87, 88, 89, 89.2],
                borderColor: '#fd7e14',
                backgroundColor: 'rgba(253, 126, 20, 0.1)',
                tension: 0.4
            },
            {
                label: 'Yield Prediction',
                data: [82, 83, 85, 86, 87, 87.8],
                borderColor: '#17a2b8',
                backgroundColor: 'rgba(23, 162, 184, 0.1)',
                tension: 0.4
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                max: 100,
                ticks: {
                    callback: function(value) {
                        return value + '%';
                    }
                }
            }
        }
    }
});

function viewModel(id) {
    alert('View model details - ID: ' + id);
}

function trainModel(id) {
    if (confirm('Retrain this model? This may take several minutes.')) {
        alert('Training started for model ID: ' + id);
    }
}

function trainAllModels() {
    if (confirm('Retrain all active models? This may take a long time.')) {
        alert('All models added to training queue');
    }
}

function configureModel(id) {
    alert('Configure model - ID: ' + id);
}
</script>

<style>
.accuracy-cell {
    min-width: 120px;
}

.accuracy-value {
    display: block;
    font-weight: 600;
    margin-bottom: 3px;
}

.progress-bar {
    height: 6px;
    background: #e0e0e0;
    border-radius: 3px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    border-radius: 3px;
    transition: width 0.3s;
}

.status-badge {
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 600;
    display: inline-block;
}

.status-active {
    background: #e8f5e9;
    color: #2e7d32;
}

.status-development {
    background: #fff3e0;
    color: #f57c00;
}

.status-deprecated {
    background: #ffebee;
    color: #c62828;
}

.queue-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    margin-top: 25px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.queue-card h3 {
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.queue-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.queue-item {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 15px;
}

.queue-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.queue-status {
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: 600;
}

.status-pending {
    background: #f8f9fa;
    color: #666;
    border: 1px solid #ddd;
}

.status-training {
    background: #fff3e0;
    color: #f57c00;
}

.status-completed {
    background: #e8f5e9;
    color: #2e7d32;
}

.queue-progress .progress-bar {
    height: 8px;
}

.table-container {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    overflow-x: auto;
    margin-bottom: 25px;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1000px;
}

.data-table th {
    text-align: left;
    padding: 15px;
    background: #f8f9fa;
    font-weight: 600;
    color: #333;
    border-bottom: 2px solid #e0e0e0;
}

.data-table td {
    padding: 15px;
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
}

.data-table tbody tr:hover {
    background: #f8f9fa;
}

.actions {
    display: flex;
    gap: 8px;
}

.btn-icon {
    width: 35px;
    height: 35px;
    border-radius: 6px;
    background: #f0f0f0;
    border: none;
    color: #666;
    cursor: pointer;
    transition: all 0.3s;
}

.btn-icon:hover {
    background: #2E7D32;
    color: #fff;
}

.chart-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.chart-container {
    height: 300px;
    position: relative;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 25px;
}

.stat-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.stat-info h3 {
    font-size: 1.8rem;
    margin-bottom: 5px;
    color: #333;
}

.stat-info p {
    margin: 0;
    color: #666;
    font-size: 0.9rem;
}

.stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}

.stat-icon.primary {
    background: #e3f2fd;
    color: #1976d2;
}

.stat-icon.success {
    background: #e8f5e9;
    color: #2e7d32;
}

.stat-icon.warning {
    background: #fff3e0;
    color: #f57c00;
}

.stat-icon.info {
    background: #e0f2f1;
    color: #009688;
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .data-table {
        font-size: 0.85rem;
    }
    
    .actions {
        flex-wrap: wrap;
    }
}
</style>

<?php include '../includes/footer.php'; ?>