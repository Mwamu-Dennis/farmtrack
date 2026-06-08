<?php
/**
 * Disease Detection History Page
 * FarmTrack - View history of all disease detections (crops and livestock)
 */

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Detection History";
$pageDescription = "View your crop and livestock disease detection history";

// Include configuration
require_once '../config/config.php';
require_once 'config/ai_functions.php';

// Get current user
$currentUser = getCurrentUser($db);

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Filters
$filter_type = isset($_GET['type']) ? sanitize($_GET['type']) : '';
$filter_status = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$filter_severity = isset($_GET['severity']) ? sanitize($_GET['severity']) : '';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// =====================================================
// FIXED: Build query conditions with table aliases
// =====================================================
$conditions = ["d.user_id = :user_id"];  // Added d. prefix
$params = [':user_id' => $_SESSION['user_id']];

if (!empty($filter_type)) {
    $conditions[] = "d.detection_type = :type";  // Added d. prefix
    $params[':type'] = $filter_type;
}

if (!empty($filter_status)) {
    $conditions[] = "d.status = :status";  // Added d. prefix
    $params[':status'] = $filter_status;
}

if (!empty($search)) {
    $conditions[] = "(d.detected_disease LIKE :search OR d.symptoms LIKE :search)";  // Added d. prefix
    $params[':search'] = "%$search%";
}

$where_clause = implode(" AND ", $conditions);

// Get total count for pagination - FIXED: Added table alias
$countQuery = "SELECT COUNT(*) as total FROM disease_detections d WHERE $where_clause";
$stmt = $db->prepare($countQuery);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$total_records = $stmt->fetch()['total'];
$total_pages = ceil($total_records / $perPage);

// Get detection history - This query already uses aliases correctly
$query = "
    SELECT d.*, 
           c.crop_name,
           CONCAT(l.animal_type, ' - ', l.tag_number) as animal_name,
           l.animal_type
    FROM disease_detections d
    LEFT JOIN crops c ON d.crop_id = c.crop_id
    LEFT JOIN livestock l ON d.animal_id = l.animal_id
    WHERE $where_clause
    ORDER BY d.created_at DESC
    LIMIT :offset, :perPage
";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
$stmt->execute();
$detections = $stmt->fetchAll();

// Get statistics
$stats = [];

// Total detections
$stmt = $db->prepare("SELECT COUNT(*) as total FROM disease_detections WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$stats['total'] = $stmt->fetch()['total'];

// Crop vs Livestock
$stmt = $db->prepare("
    SELECT detection_type, COUNT(*) as count 
    FROM disease_detections 
    WHERE user_id = ? 
    GROUP BY detection_type
");
$stmt->execute([$_SESSION['user_id']]);
$type_stats = $stmt->fetchAll();
$stats['crops'] = 0;
$stats['livestock'] = 0;
foreach ($type_stats as $stat) {
    if ($stat['detection_type'] == 'crop') {
        $stats['crops'] = $stat['count'];
    } else {
        $stats['livestock'] = $stat['count'];
    }
}

// Detections this year
$stmt = $db->prepare("
    SELECT COUNT(*) as count 
    FROM disease_detections 
    WHERE user_id = ? AND YEAR(created_at) = YEAR(CURDATE())
");
$stmt->execute([$_SESSION['user_id']]);
$stats['this_year'] = $stmt->fetch()['count'];

// Recent detections (last 30 days)
$stmt = $db->prepare("
    SELECT COUNT(*) as count 
    FROM disease_detections 
    WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
");
$stmt->execute([$_SESSION['user_id']]);
$stats['recent'] = $stmt->fetch()['count'];

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-history"></i> Disease Detection History</h1>
                    <p>View all your crop and livestock disease detection records</p>
                </div>
                <div class="header-right">
                    <a href="disease-detection.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> New Detection
                    </a>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $stats['total']; ?></h3>
                        <p>Total Detections</p>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-microscope"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $stats['crops']; ?></h3>
                        <p>Crop Diseases</p>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-seedling"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $stats['livestock']; ?></h3>
                        <p>Livestock Diseases</p>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-paw"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $stats['recent']; ?></h3>
                        <p>Last 30 Days</p>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filters-section">
                <form method="GET" action="" class="filters-form">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" 
                               name="search" 
                               placeholder="Search diseases..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <select name="type">
                            <option value="">All Types</option>
                            <option value="crop" <?php echo $filter_type == 'crop' ? 'selected' : ''; ?>>Crops</option>
                            <option value="livestock" <?php echo $filter_type == 'livestock' ? 'selected' : ''; ?>>Livestock</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <select name="status">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo $filter_status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="confirmed" <?php echo $filter_status == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                            <option value="treated" <?php echo $filter_status == 'treated' ? 'selected' : ''; ?>>Treated</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="history.php" class="btn btn-outline">Clear</a>
                </form>
            </div>

            <!-- Detections Table -->
            <div class="table-container">
                <?php if (empty($detections)): ?>
                    <div class="empty-state">
                        <i class="fas fa-microscope"></i>
                        <h3>No Detection History</h3>
                        <p>You haven't performed any disease detections yet.</p>
                        <a href="disease-detection.php" class="btn btn-primary">Start First Detection</a>
                    </div>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Disease Detected</th>
                                <th>Species</th>
                                <th>Confidence</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($detections as $detection): 
                                $confidence_class = $detection['confidence'] >= 0.8 ? 'high' : ($detection['confidence'] >= 0.6 ? 'medium' : 'low');
                            ?>
                            <tr>
                                <td><?php echo formatDate($detection['created_at'], 'd M Y'); ?></td>
                                <td>
                                    <span class="type-badge type-<?php echo $detection['detection_type']; ?>">
                                        <i class="fas fa-<?php echo $detection['detection_type'] == 'crop' ? 'seedling' : 'paw'; ?>"></i>
                                        <?php echo ucfirst($detection['detection_type']); ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($detection['detected_disease']); ?></strong>
                                </td>
                                <td>
                                    <?php if ($detection['detection_type'] == 'crop'): ?>
                                        <?php echo htmlspecialchars($detection['crop_name'] ?? 'Unknown'); ?>
                                    <?php else: ?>
                                        <?php echo htmlspecialchars($detection['animal_name'] ?? $detection['animal_type'] ?? 'Unknown'); ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="confidence-badge confidence-<?php echo $confidence_class; ?>">
                                        <?php echo round($detection['confidence'] * 100); ?>%
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $detection['status'] ?? 'pending'; ?>">
                                        <?php echo ucfirst($detection['status'] ?? 'pending'); ?>
                                    </span>
                                </td>
                                <td class="actions">
                                    <a href="view-detection.php?id=<?php echo $detection['detection_id']; ?>" class="btn-icon" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if ($detection['detection_type'] == 'livestock' && !empty($detection['animal_id'])): ?>
                                        <a href="../livestock/add-health-record.php?animal=<?php echo $detection['animal_id']; ?>" class="btn-icon" title="Add Health Record">
                                            <i class="fas fa-notes-medical"></i>
                                        </a>
                                    <?php endif; ?>
                                    <button onclick="deleteDetection(<?php echo $detection['detection_id']; ?>)" class="btn-icon text-danger" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page-1; ?>&type=<?php echo $filter_type; ?>&status=<?php echo $filter_status; ?>&search=<?php echo urlencode($search); ?>" class="page-link">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <a href="?page=<?php echo $i; ?>&type=<?php echo $filter_type; ?>&status=<?php echo $filter_status; ?>&search=<?php echo urlencode($search); ?>" 
                               class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page+1; ?>&type=<?php echo $filter_type; ?>&status=<?php echo $filter_status; ?>&search=<?php echo urlencode($search); ?>" class="page-link">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Charts Section -->
            <?php if ($stats['total'] > 0): ?>
            <div class="charts-row">
                <!-- Detections by Type Chart -->
                <div class="chart-card">
                    <h3><i class="fas fa-chart-pie"></i> Detections by Type</h3>
                    <div class="chart-container">
                        <canvas id="typeChart"></canvas>
                    </div>
                </div>

                <!-- Monthly Trend Chart -->
                <div class="chart-card">
                    <h3><i class="fas fa-chart-line"></i> Monthly Trend</h3>
                    <div class="chart-container">
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal" id="deleteModal">
    <div class="modal-content" style="max-width: 400px;">
        <div class="modal-header">
            <h3>Confirm Delete</h3>
            <button class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to delete this detection record? This action cannot be undone.</p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeDeleteModal()">Cancel</button>
            <button class="btn btn-danger" id="confirmDelete">Delete</button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
let detectionToDelete = null;

function deleteDetection(id) {
    detectionToDelete = id;
    document.getElementById('deleteModal').style.display = 'flex';
}

function closeDeleteModal() {
    document.getElementById('deleteModal').style.display = 'none';
    detectionToDelete = null;
}

document.getElementById('confirmDelete').addEventListener('click', function() {
    if (detectionToDelete) {
        window.location.href = 'delete-detection.php?id=' + detectionToDelete;
    }
});

// Close modal when clicking outside
window.addEventListener('click', function(e) {
    const modal = document.getElementById('deleteModal');
    if (e.target === modal) {
        closeDeleteModal();
    }
});

// Charts
<?php if ($stats['total'] > 0): 
    // Get monthly data for trend chart
    $monthly_data = [];
    for ($i = 5; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i months"));
        $month_name = date('M', strtotime("-$i months"));
        
        $stmt = $db->prepare("
            SELECT COUNT(*) as count 
            FROM disease_detections 
            WHERE user_id = ? AND DATE_FORMAT(created_at, '%Y-%m') = ?
        ");
        $stmt->execute([$_SESSION['user_id'], $month]);
        $monthly_data[] = [
            'month' => $month_name,
            'count' => $stmt->fetch()['count']
        ];
    }
?>

// Type Chart
const typeCtx = document.getElementById('typeChart').getContext('2d');
new Chart(typeCtx, {
    type: 'doughnut',
    data: {
        labels: ['Crops', 'Livestock'],
        datasets: [{
            data: [<?php echo $stats['crops']; ?>, <?php echo $stats['livestock']; ?>],
            backgroundColor: ['#28a745', '#fd7e14'],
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

// Trend Chart
const trendCtx = document.getElementById('trendChart').getContext('2d');
new Chart(trendCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($monthly_data, 'month')); ?>,
        datasets: [{
            label: 'Detections',
            data: <?php echo json_encode(array_column($monthly_data, 'count')); ?>,
            borderColor: '#2E7D32',
            backgroundColor: 'rgba(46,125,50,0.1)',
            tension: 0.4,
            fill: true,
            pointBackgroundColor: '#2E7D32',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 5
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
.type-badge {
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.type-crop {
    background: #e8f5e9;
    color: #2e7d32;
}

.type-livestock {
    background: #fff3e0;
    color: #f57c00;
}

.confidence-badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 600;
}

.confidence-high {
    background: #e8f5e9;
    color: #2e7d32;
}

.confidence-medium {
    background: #fff3e0;
    color: #f57c00;
}

.confidence-low {
    background: #ffebee;
    color: #c62828;
}

.status-badge {
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 500;
}

.status-pending {
    background: #fff3e0;
    color: #f57c00;
}

.status-confirmed {
    background: #e3f2fd;
    color: #1976d2;
}

.status-treated {
    background: #e8f5e9;
    color: #2e7d32;
}

.table-container {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    margin-bottom: 25px;
    overflow-x: auto;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
}

.data-table th {
    text-align: left;
    padding: 15px;
    background: #f8f9fa;
    font-weight: 600;
    color: #333;
    font-size: 0.9rem;
}

.data-table td {
    padding: 15px;
    border-bottom: 1px solid #f0f0f0;
}

.data-table tr:hover {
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
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #666;
    text-decoration: none;
    transition: all 0.3s;
}

.btn-icon:hover {
    background: var(--primary);
    color: #fff;
}

.btn-icon.text-danger:hover {
    background: #dc3545;
    color: #fff;
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
}

.empty-state i {
    font-size: 4rem;
    color: #ddd;
    margin-bottom: 20px;
}

.empty-state h3 {
    margin-bottom: 10px;
    color: #333;
}

.empty-state p {
    color: #666;
    margin-bottom: 20px;
}

.charts-row {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 25px;
    margin-top: 25px;
}

.chart-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.chart-card h3 {
    margin-bottom: 15px;
    font-size: 1.1rem;
    display: flex;
    align-items: center;
    gap: 8px;
}

.chart-container {
    height: 250px;
    position: relative;
}

/* Modal styles */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    align-items: center;
    justify-content: center;
    z-index: 2000;
}

.modal-content {
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
    width: 90%;
}

.modal-header {
    padding: 20px;
    border-bottom: 1px solid #e0e0e0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h3 {
    margin: 0;
}

.close-modal {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: #999;
}

.modal-body {
    padding: 20px;
}

.modal-footer {
    padding: 20px;
    border-top: 1px solid #e0e0e0;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

.btn-danger {
    background: #dc3545;
    color: #fff;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    cursor: pointer;
}

.btn-danger:hover {
    background: #c82333;
}

.pagination {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin-top: 25px;
}

.page-link {
    padding: 8px 14px;
    border-radius: 6px;
    background: #f0f0f0;
    color: #666;
    text-decoration: none;
    transition: all 0.3s;
}

.page-link:hover,
.page-link.active {
    background: var(--primary);
    color: #fff;
}

@media (max-width: 768px) {
    .charts-row {
        grid-template-columns: 1fr;
    }
    
    .data-table {
        display: block;
        overflow-x: auto;
    }
}
</style>

<?php include '../includes/footer.php'; ?>