 <?php
/**
 * Crops Listing Page
 * FarmTrack - View and manage all crops
 */

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Crop Management";
$pageDescription = "Manage your crops and harvests";

// Include configuration
require_once '../config/config.php';

// Get current user
$currentUser = getCurrentUser($db);

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = ITEMS_PER_PAGE;
$offset = ($page - 1) * $perPage;

// Search and filter
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$status = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$sort = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'planting_date';
$order = isset($_GET['order']) ? sanitize($_GET['order']) : 'DESC';

// Build query
$query = "SELECT c.*, 
          (SELECT COUNT(*) FROM tasks WHERE reference_id = c.crop_id AND category = 'crop' AND status != 'completed') as pending_tasks
          FROM crops c 
          WHERE c.user_id = :user_id";
$countQuery = "SELECT COUNT(*) as total FROM crops WHERE user_id = :user_id";

$params = [':user_id' => $_SESSION['user_id']];

if (!empty($search)) {
    $query .= " AND (c.crop_name LIKE :search OR c.variety LIKE :search)";
    $countQuery .= " AND (crop_name LIKE :search OR variety LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($status)) {
    $query .= " AND c.status = :status";
    $countQuery .= " AND status = :status";
    $params[':status'] = $status;
}

// Get total count for pagination
$stmt = $db->prepare($countQuery);
$stmt->execute($params);
$total = $stmt->fetch()['total'];
$totalPages = ceil($total / $perPage);

// Add sorting and pagination
$query .= " ORDER BY c.$sort $order LIMIT :offset, :perPage";
$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
$stmt->execute();
$crops = $stmt->fetchAll();

// Get statistics
$stats = [];

// Total crops
$stmt = $db->prepare("SELECT COUNT(*) as total FROM crops WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$stats['total'] = $stmt->fetch()['total'];

// Active crops
$stmt = $db->prepare("SELECT COUNT(*) as total FROM crops WHERE user_id = ? AND status IN ('planted', 'growing')");
$stmt->execute([$_SESSION['user_id']]);
$stats['active'] = $stmt->fetch()['total'];

// Harvested this season
$stmt = $db->prepare("
    SELECT COUNT(*) as total, SUM(actual_yield) as total_yield 
    FROM crops 
    WHERE user_id = ? AND status = 'harvested' 
    AND harvest_date >= DATE_SUB(NOW(), INTERVAL 3 MONTH)
");
$stmt->execute([$_SESSION['user_id']]);
$harvestData = $stmt->fetch();
$stats['recent_harvests'] = $harvestData['total'] ?? 0;
$stats['total_yield'] = $harvestData['total_yield'] ?? 0;

// Status counts for filter
$stmt = $db->prepare("
    SELECT status, COUNT(*) as count 
    FROM crops 
    WHERE user_id = ? 
    GROUP BY status
");
$stmt->execute([$_SESSION['user_id']]);
$statusCounts = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-seedling"></i> Crop Management</h1>
                    <p>Manage your crops, track growth, and record harvests</p>
                </div>
                <div class="header-right">
                    <a href="add.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add New Crop
                    </a>
                </div>
            </div>
            
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $stats['total']; ?></h3>
                        <p>Total Crops</p>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-seedling"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $stats['active']; ?></h3>
                        <p>Active Crops</p>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-leaf"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $stats['recent_harvests']; ?></h3>
                        <p>Harvested (3 months)</p>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-tractor"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatNumber($stats['total_yield']); ?> kg</h3>
                        <p>Total Yield</p>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-weight"></i>
                    </div>
                </div>
            </div>
            
            <!-- Filters and Search -->
            <div class="filters-section">
                <form method="GET" action="" class="filters-form">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" 
                               name="search" 
                               placeholder="Search crops..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <select name="status">
                            <option value="">All Status</option>
                            <option value="planted" <?php echo $status == 'planted' ? 'selected' : ''; ?>>Planted</option>
                            <option value="growing" <?php echo $status == 'growing' ? 'selected' : ''; ?>>Growing</option>
                            <option value="harvested" <?php echo $status == 'harvested' ? 'selected' : ''; ?>>Harvested</option>
                            <option value="failed" <?php echo $status == 'failed' ? 'selected' : ''; ?>>Failed</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <select name="sort">
                            <option value="planting_date" <?php echo $sort == 'planting_date' ? 'selected' : ''; ?>>Planting Date</option>
                            <option value="crop_name" <?php echo $sort == 'crop_name' ? 'selected' : ''; ?>>Crop Name</option>
                            <option value="harvest_date" <?php echo $sort == 'harvest_date' ? 'selected' : ''; ?>>Harvest Date</option>
                            <option value="expected_yield" <?php echo $sort == 'expected_yield' ? 'selected' : ''; ?>>Expected Yield</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <select name="order">
                            <option value="DESC" <?php echo $order == 'DESC' ? 'selected' : ''; ?>>Descending</option>
                            <option value="ASC" <?php echo $order == 'ASC' ? 'selected' : ''; ?>>Ascending</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                    <a href="index.php" class="btn btn-outline">Clear</a>
                </form>
            </div>
            
            <!-- Crops Table -->
            <div class="table-container">
                <?php if (empty($crops)): ?>
                    <div class="empty-state">
                        <i class="fas fa-seedling"></i>
                        <h3>No Crops Found</h3>
                        <p>Get started by adding your first crop to track.</p>
                        <a href="add.php" class="btn btn-primary">Add Your First Crop</a>
                    </div>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Crop</th>
                                <th>Variety</th>
                                <th>Field Size</th>
                                <th>Planting Date</th>
                                <th>Expected Harvest</th>
                                <th>Status</th>
                                <th>Yield</th>
                                <th>Tasks</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($crops as $crop): ?>
                            <tr>
                                <td>
                                    <div class="crop-info">
                                        <strong><?php echo htmlspecialchars($crop['crop_name']); ?></strong>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($crop['variety'] ?? '-'); ?></td>
                                <td><?php echo $crop['field_size'] . ' ' . $crop['field_unit']; ?></td>
                                <td><?php echo formatDate($crop['planting_date']); ?></td>
                                <td><?php echo $crop['harvest_date'] ? formatDate($crop['harvest_date']) : '-'; ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $crop['status']; ?>">
                                        <?php echo ucfirst($crop['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($crop['actual_yield']): ?>
                                        <?php echo formatNumber($crop['actual_yield']); ?> kg
                                    <?php elseif ($crop['expected_yield']): ?>
                                        <span class="text-muted">Est: <?php echo formatNumber($crop['expected_yield']); ?> kg</span>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($crop['pending_tasks'] > 0): ?>
                                        <span class="task-badge"><?php echo $crop['pending_tasks']; ?> pending</span>
                                    <?php else: ?>
                                        <span class="text-muted">No tasks</span>
                                    <?php endif; ?>
                                </td>
                                <td class="actions">
                                    <a href="view.php?id=<?php echo $crop['crop_id']; ?>" class="btn-icon" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="edit.php?id=<?php echo $crop['crop_id']; ?>" class="btn-icon" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php if ($crop['status'] != 'harvested'): ?>
                                    <a href="harvest.php?id=<?php echo $crop['crop_id']; ?>" class="btn-icon" title="Record Harvest">
                                        <i class="fas fa-tractor"></i>
                                    </a>
                                    <?php endif; ?>
                                    <button onclick="deleteCrop(<?php echo $crop['crop_id']; ?>)" class="btn-icon text-danger" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>&sort=<?php echo $sort; ?>&order=<?php echo $order; ?>" class="page-link">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>&sort=<?php echo $sort; ?>&order=<?php echo $order; ?>" 
                               class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>&sort=<?php echo $sort; ?>&order=<?php echo $order; ?>" class="page-link">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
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
            <p>Are you sure you want to delete this crop? This action cannot be undone.</p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeDeleteModal()">Cancel</button>
            <button class="btn btn-danger" id="confirmDelete">Delete</button>
        </div>
    </div>
</div>

<script>
let cropToDelete = null;

function deleteCrop(cropId) {
    cropToDelete = cropId;
    document.getElementById('deleteModal').style.display = 'flex';
}

function closeDeleteModal() {
    document.getElementById('deleteModal').style.display = 'none';
    cropToDelete = null;
}

document.getElementById('confirmDelete').addEventListener('click', function() {
    if (cropToDelete) {
        window.location.href = 'delete.php?id=' + cropToDelete;
    }
});

// Close modal when clicking outside
window.addEventListener('click', function(e) {
    const modal = document.getElementById('deleteModal');
    if (e.target === modal) {
        closeDeleteModal();
    }
});
</script>

<style>
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.header-left h1 {
    margin-bottom: 5px;
}

.header-left p {
    color: #666;
    margin: 0;
}

.filters-section {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 25px;
    box-shadow: var(--card-shadow);
}

.filters-form {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    align-items: center;
}

.filters-form .search-box {
    flex: 1;
    min-width: 250px;
}

.filter-group {
    min-width: 150px;
}

.filter-group select {
    width: 100%;
    padding: 10px;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    font-size: 0.9rem;
}

.table-container {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: var(--card-shadow);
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
    color: #666;
    font-size: 0.9rem;
}

.data-table td {
    padding: 15px;
    border-bottom: 1px solid #f0f0f0;
}

.data-table tr:last-child td {
    border-bottom: none;
}

.data-table tr:hover {
    background: #f8f9fa;
}

.crop-info {
    display: flex;
    align-items: center;
    gap: 10px;
}

.crop-avatar {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    background: var(--primary-soft);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary);
}

.status-badge {
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 500;
    display: inline-block;
}

.status-planted {
    background: #e3f2fd;
    color: #1976d2;
}

.status-growing {
    background: #e8f5e9;
    color: #2e7d32;
}

.status-harvested {
    background: #fff3e0;
    color: #f57c00;
}

.status-failed {
    background: #ffebee;
    color: #c62828;
}

.task-badge {
    background: #e8f5e9;
    color: #2e7d32;
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 0.8rem;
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
    background: var(--danger);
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

.modal.show {
    display: flex;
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
    background: var(--danger);
    color: #fff;
    border: none;
}

.btn-danger:hover {
    background: #c0392b;
}
</style>

<?php include '../includes/footer.php'; ?>
