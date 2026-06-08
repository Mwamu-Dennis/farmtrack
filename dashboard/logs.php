<?php
/**
 * System Logs Page
 * FarmTrack - View system activity logs (Dashboard version)
 */

session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "System Logs";
$pageDescription = "View user activity and system events";

// Include configuration
require_once '../config/config.php';

// Get current user for sidebar
$currentUser = getCurrentUser($db);

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 30;
$offset = ($page - 1) * $perPage;

// Filters
$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$action = isset($_GET['action']) ? sanitize($_GET['action']) : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query
$query = "SELECT a.*, u.full_name, u.email FROM activity_logs a LEFT JOIN users u ON a.user_id = u.user_id WHERE 1=1";
$countQuery = "SELECT COUNT(*) as total FROM activity_logs WHERE 1=1";
$params = [];

if ($user_id > 0) {
    $query .= " AND a.user_id = :user_id";
    $countQuery .= " AND user_id = :user_id";
    $params[':user_id'] = $user_id;
}

if (!empty($action)) {
    $query .= " AND a.action = :action";
    $countQuery .= " AND action = :action";
    $params[':action'] = $action;
}

if (!empty($date_from)) {
    $query .= " AND DATE(a.created_at) >= :date_from";
    $countQuery .= " AND DATE(created_at) >= :date_from";
    $params[':date_from'] = $date_from;
}

if (!empty($date_to)) {
    $query .= " AND DATE(a.created_at) <= :date_to";
    $countQuery .= " AND DATE(created_at) <= :date_to";
    $params[':date_to'] = $date_to;
}

// Get total count
$stmt = $db->prepare($countQuery);
$stmt->execute($params);
$total = $stmt->fetch()['total'];
$totalPages = ceil($total / $perPage);

// Get logs
$query .= " ORDER BY a.created_at DESC LIMIT :offset, :perPage";
$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll();

// Get users for filter dropdown
$stmt = $db->query("SELECT user_id, full_name FROM users ORDER BY full_name");
$users = $stmt->fetchAll();

// Get unique actions for filter dropdown
$stmt = $db->query("SELECT DISTINCT action FROM activity_logs ORDER BY action");
$actions = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">
        <!-- Navbar is in header.php -->
        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-history"></i> System Logs</h1>
                    <p>View user activity and system events</p>
                </div>
                <div class="header-right">
                    <button class="btn btn-outline" onclick="refreshLogs()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                    <button class="btn btn-success" onclick="exportLogs()">
                        <i class="fas fa-download"></i> Export CSV
                    </button>
                </div>
            </div>

            <!-- Filters -->
            <div class="filters-section">
                <form method="GET" action="" class="filters-form">
                    <div class="filter-group">
                        <select name="user_id">
                            <option value="">All Users</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['user_id']; ?>" <?php echo $user_id == $user['user_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($user['full_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <select name="action">
                            <option value="">All Actions</option>
                            <?php foreach ($actions as $act): ?>
                                <option value="<?php echo $act['action']; ?>" <?php echo $action == $act['action'] ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($act['action']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <input type="date" name="date_from" value="<?php echo $date_from; ?>" placeholder="From Date">
                    </div>
                    
                    <div class="filter-group">
                        <input type="date" name="date_to" value="<?php echo $date_to; ?>" placeholder="To Date">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                    <a href="logs.php" class="btn btn-outline">Clear Filters</a>
                </form>
            </div>

            <!-- Summary Cards -->
            <div class="stats-grid">
                <?php
                // Get summary stats
                $stmt = $db->query("SELECT COUNT(*) as total FROM activity_logs");
                $total_logs = $stmt->fetch()['total'];
                
                $stmt = $db->query("SELECT COUNT(*) as total FROM activity_logs WHERE DATE(created_at) = CURDATE()");
                $today_logs = $stmt->fetch()['total'];
                
                $stmt = $db->query("SELECT COUNT(DISTINCT user_id) as total FROM activity_logs");
                $active_users = $stmt->fetch()['total'];
                ?>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo number_format($total_logs); ?></h3>
                        <p>Total Log Entries</p>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-database"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo number_format($today_logs); ?></h3>
                        <p>Today's Activity</p>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $active_users; ?></h3>
                        <p>Active Users</p>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>

            <!-- Logs Table -->
            <div class="table-container">
                <?php if (empty($logs)): ?>
                    <div class="empty-state">
                        <i class="fas fa-history"></i>
                        <h3>No Logs Found</h3>
                        <p>No activity logs match your filter criteria.</p>
                        <a href="logs.php" class="btn btn-primary">View All Logs</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Date & Time</th>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>Description</th>
                                    <th>IP Address</th>
                                    <th>User Agent</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td class="nowrap"><?php echo formatDate($log['created_at'], 'd M Y H:i:s'); ?></td>
                                    <td>
                                        <?php if ($log['full_name']): ?>
                                            <strong><?php echo htmlspecialchars($log['full_name']); ?></strong>
                                            <br><small><?php echo htmlspecialchars($log['email']); ?></small>
                                        <?php else: ?>
                                            <em>System</em>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="action-badge action-<?php echo $log['action']; ?>">
                                            <?php echo ucfirst($log['action']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($log['description']); ?></td>
                                    <td><code class="ip-address"><?php echo htmlspecialchars($log['ip_address'] ?? 'N/A'); ?></code></td>
                                    <td class="user-agent" title="<?php echo htmlspecialchars($log['user_agent'] ?? ''); ?>">
                                        <?php 
                                        $ua = $log['user_agent'] ?? '';
                                        echo strlen($ua) > 40 ? substr($ua, 0, 40) . '...' : ($ua ?: 'N/A');
                                        ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page-1; ?>&user_id=<?php echo $user_id; ?>&action=<?php echo $action; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="page-link">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php
                        // Show limited page numbers
                        $start = max(1, $page - 2);
                        $end = min($totalPages, $page + 2);
                        
                        for ($i = $start; $i <= $end; $i++):
                        ?>
                            <a href="?page=<?php echo $i; ?>&user_id=<?php echo $user_id; ?>&action=<?php echo $action; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" 
                               class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page+1; ?>&user_id=<?php echo $user_id; ?>&action=<?php echo $action; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="page-link">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Summary -->
                    <div class="table-footer">
                        <p>Showing <strong><?php echo count($logs); ?></strong> of <strong><?php echo number_format($total); ?></strong> log entries</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Export Logs Script -->
<script>
function refreshLogs() {
    location.reload();
}

function exportLogs() {
    // Get current filter values
    const urlParams = new URLSearchParams(window.location.search);
    const params = {
        user_id: urlParams.get('user_id') || '',
        action: urlParams.get('action') || '',
        date_from: urlParams.get('date_from') || '',
        date_to: urlParams.get('date_to') || ''
    };
    
    // Build export URL
    let exportUrl = 'export-logs.php?' + new URLSearchParams(params);
    window.location.href = exportUrl;
}

// Optional: Auto-refresh every 60 seconds
// setInterval(refreshLogs, 60000);
</script>

<style>
/* Stats Cards */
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
    transition: transform 0.3s;
}

.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(0,0,0,0.15);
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

.stat-icon.info {
    background: #e0f2f1;
    color: #009688;
}

/* Filters Section */
.filters-section {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 25px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.filters-form {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    align-items: center;
}

.filter-group {
    min-width: 150px;
    flex: 1;
}

.filter-group select,
.filter-group input {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #e0e0e0;
    border-radius: 6px;
    font-size: 0.95rem;
    background: #fff;
}

.filter-group select:focus,
.filter-group input:focus {
    outline: none;
    border-color: #2E7D32;
    box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
}

/* Table Styles */
.table-container {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    overflow-x: auto;
}

.table-responsive {
    overflow-x: auto;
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
    font-size: 0.9rem;
    border-bottom: 2px solid #e0e0e0;
    white-space: nowrap;
}

.data-table td {
    padding: 15px;
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
}

.data-table tbody tr:hover {
    background: #f8f9fa;
}

.data-table .nowrap {
    white-space: nowrap;
}

/* Action Badges */
.action-badge {
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    display: inline-block;
    text-align: center;
    min-width: 70px;
}

.action-login {
    background: #e3f2fd;
    color: #1976d2;
    border: 1px solid #90caf9;
}

.action-logout {
    background: #f5f5f5;
    color: #616161;
    border: 1px solid #bdbdbd;
}

.action-add {
    background: #e8f5e9;
    color: #2e7d32;
    border: 1px solid #a5d6a7;
}

.action-update {
    background: #fff3e0;
    color: #f57c00;
    border: 1px solid #ffcc80;
}

.action-delete {
    background: #ffebee;
    color: #c62828;
    border: 1px solid #ef9a9a;
}

/* IP Address */
.ip-address {
    background: #f8f9fa;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.85rem;
    font-family: 'Courier New', monospace;
    color: #333;
}

/* User Agent */
.user-agent {
    font-size: 0.8rem;
    color: #666;
    max-width: 200px;
    cursor: help;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Table Footer */
.table-footer {
    margin-top: 15px;
    text-align: right;
    color: #666;
    font-size: 0.9rem;
}

/* Empty State */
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

/* Buttons */
.btn {
    padding: 10px 20px;
    border: none;
    border-radius: 6px;
    font-size: 0.95rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
    text-decoration: none;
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

.btn-success {
    background: #28a745;
    color: #fff;
}

.btn-success:hover {
    background: #218838;
    transform: translateY(-2px);
}

.btn-outline {
    background: transparent;
    border: 1px solid #2E7D32;
    color: #2E7D32;
}

.btn-outline:hover {
    background: #2E7D32;
    color: #fff;
}

/* Pagination */
.pagination {
    display: flex;
    justify-content: center;
    gap: 5px;
    margin-top: 25px;
    flex-wrap: wrap;
}

.page-link {
    padding: 8px 14px;
    border-radius: 6px;
    background: #f0f0f0;
    color: #666;
    text-decoration: none;
    transition: all 0.3s;
    border: 1px solid transparent;
}

.page-link:hover {
    background: #2E7D32;
    color: #fff;
    border-color: #2E7D32;
}

.page-link.active {
    background: #2E7D32;
    color: #fff;
    border-color: #2E7D32;
}

/* Responsive */
@media (max-width: 768px) {
    .filters-form {
        flex-direction: column;
    }
    
    .filter-group {
        width: 100%;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .data-table {
        font-size: 0.85rem;
    }
    
    .data-table td {
        padding: 10px;
    }
}
</style>

<?php include '../includes/footer.php'; ?>