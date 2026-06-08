<?php
/**
 * System Logs Page
 * FarmTrack - View system activity logs
 */

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "System Logs";

require_once '../config/config.php';

$currentUser = getCurrentUser($db);

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 30;
$offset = ($page - 1) * $perPage;

// Filters
$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$action = isset($_GET['action']) ? sanitize($_GET['action']) : '';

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

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-history"></i> System Logs</h1>
                    <p>View user activity and system events</p>
                </div>
                <div class="header-right">
                    <button class="btn btn-outline" onclick="refreshLogs()">
                        <i class="fas fa-sync-alt"></i> Refresh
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
                            <option value="login" <?php echo $action == 'login' ? 'selected' : ''; ?>>Login</option>
                            <option value="logout" <?php echo $action == 'logout' ? 'selected' : ''; ?>>Logout</option>
                            <option value="add" <?php echo $action == 'add' ? 'selected' : ''; ?>>Add</option>
                            <option value="update" <?php echo $action == 'update' ? 'selected' : ''; ?>>Update</option>
                            <option value="delete" <?php echo $action == 'delete' ? 'selected' : ''; ?>>Delete</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="logs.php" class="btn btn-outline">Clear</a>
                </form>
            </div>

            <!-- Logs Table -->
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Description</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?php echo formatDate($log['created_at'], 'd M Y H:i:s'); ?></td>
                            <td>
                                <?php if ($log['full_name']): ?>
                                    <strong><?php echo htmlspecialchars($log['full_name']); ?></strong><br>
                                    <small><?php echo htmlspecialchars($log['email']); ?></small>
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
                            <td><code><?php echo htmlspecialchars($log['ip_address'] ?? 'N/A'); ?></code></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page-1; ?>&user_id=<?php echo $user_id; ?>&action=<?php echo $action; ?>" class="page-link">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>&user_id=<?php echo $user_id; ?>&action=<?php echo $action; ?>" 
                           class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page+1; ?>&user_id=<?php echo $user_id; ?>&action=<?php echo $action; ?>" class="page-link">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function refreshLogs() {
    location.reload();
}
</script>

<style>
.action-badge {
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: 600;
}

.action-login {
    background: #e3f2fd;
    color: #1976d2;
}

.action-logout {
    background: #f5f5f5;
    color: #616161;
}

.action-add {
    background: #e8f5e9;
    color: #2e7d32;
}

.action-update {
    background: #fff3e0;
    color: #f57c00;
}

.action-delete {
    background: #ffebee;
    color: #c62828;
}

code {
    background: #f8f9fa;
    padding: 3px 6px;
    border-radius: 4px;
    font-size: 0.85rem;
}
</style>

<?php include '../includes/footer.php'; ?>