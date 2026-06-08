<?php
/**
 * Notifications Page
 * FarmTrack - View all user notifications
 */

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Notifications";
$pageDescription = "View all your notifications";

// Include configuration
require_once '../config/config.php';

// Get current user
$currentUser = getCurrentUser($db);

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Filters
$filter_type = isset($_GET['type']) ? sanitize($_GET['type']) : '';
$filter_read = isset($_GET['read']) ? sanitize($_GET['read']) : '';

// Build query conditions
$conditions = ["user_id = :user_id"];
$params = [':user_id' => $_SESSION['user_id']];

if (!empty($filter_type)) {
    $conditions[] = "type = :type";
    $params[':type'] = $filter_type;
}

if ($filter_read === 'read') {
    $conditions[] = "is_read = 1";
} elseif ($filter_read === 'unread') {
    $conditions[] = "is_read = 0";
}

$where_clause = implode(" AND ", $conditions);

// Get total count for pagination
$countQuery = "SELECT COUNT(*) as total FROM notifications WHERE $where_clause";
$stmt = $db->prepare($countQuery);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$total_records = $stmt->fetch()['total'];
$total_pages = ceil($total_records / $perPage);

// Get notifications
$query = "
    SELECT * FROM notifications 
    WHERE $where_clause 
    ORDER BY created_at DESC 
    LIMIT :offset, :perPage
";
$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
$stmt->execute();
$notifications = $stmt->fetchAll();

// Get counts for stats
$stmt = $db->prepare("SELECT COUNT(*) as total FROM notifications WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total_count = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$_SESSION['user_id']]);
$unread_count = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM notifications WHERE user_id = ? AND is_read = 1");
$stmt->execute([$_SESSION['user_id']]);
$read_count = $stmt->fetch()['total'];

// Get counts by type
$stmt = $db->prepare("
    SELECT type, COUNT(*) as count 
    FROM notifications 
    WHERE user_id = ? 
    GROUP BY type
");
$stmt->execute([$_SESSION['user_id']]);
$type_counts = [];
while ($row = $stmt->fetch()) {
    $type_counts[$row['type']] = $row['count'];
}

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <!-- Page Header with Back Button -->
            <div class="page-header">
                <div class="header-left">
                    <button onclick="goBack()" class="btn btn-outline btn-sm back-btn">
                        <i class="fas fa-arrow-left"></i> Back
                    </button>
                    <h1 style="margin-left: 15px;"><i class="fas fa-bell"></i> Notifications</h1>
                </div>
                <div class="header-right">
                    <button class="btn btn-success" onclick="markAllAsRead()">
                        <i class="fas fa-check-double"></i> Mark All as Read
                    </button>
                </div>
            </div>

            <!-- Alternative Simple Back Link (if you prefer this style) -->
            <!-- 
            <div class="back-link">
                <a href="javascript:history.back()" class="back-to-link">
                    <i class="fas fa-arrow-left"></i> Back to Previous Page
                </a>
            </div>
            -->

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $total_count; ?></h3>
                        <p>Total Notifications</p>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-bell"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $unread_count; ?></h3>
                        <p>Unread</p>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-envelope"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $read_count; ?></h3>
                        <p>Read</p>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $type_counts['alert'] ?? 0; ?></h3>
                        <p>Alerts</p>
                    </div>
                    <div class="stat-icon danger">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filters-section">
                <form method="GET" action="" class="filters-form">
                    <div class="filter-group">
                        <select name="type">
                            <option value="">All Types</option>
                            <option value="info" <?php echo $filter_type == 'info' ? 'selected' : ''; ?>>Info</option>
                            <option value="success" <?php echo $filter_type == 'success' ? 'selected' : ''; ?>>Success</option>
                            <option value="warning" <?php echo $filter_type == 'warning' ? 'selected' : ''; ?>>Warning</option>
                            <option value="alert" <?php echo $filter_type == 'alert' ? 'selected' : ''; ?>>Alert</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <select name="read">
                            <option value="">All Status</option>
                            <option value="unread" <?php echo $filter_read == 'unread' ? 'selected' : ''; ?>>Unread</option>
                            <option value="read" <?php echo $filter_read == 'read' ? 'selected' : ''; ?>>Read</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="index.php" class="btn btn-outline">Clear</a>
                </form>
            </div>

            <!-- Notifications List -->
            <div class="notifications-container">
                <?php if (empty($notifications)): ?>
                    <div class="empty-state">
                        <i class="fas fa-bell-slash"></i>
                        <h3>No Notifications Found</h3>
                        <p>You don't have any notifications matching your criteria.</p>
                        <?php if ($filter_type || $filter_read): ?>
                            <a href="index.php" class="btn btn-primary">View All Notifications</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="notifications-list">
                        <?php foreach ($notifications as $notification): ?>
                            <div class="notification-card <?php echo $notification['is_read'] ? 'read' : 'unread'; ?>" 
                                 id="notification-<?php echo $notification['notification_id']; ?>"
                                 onclick="handleNotificationClick(<?php echo $notification['notification_id']; ?>, '<?php echo $notification['link']; ?>')">
                                
                                <div class="notification-icon type-<?php echo $notification['type']; ?>">
                                    <i class="fas fa-<?php 
                                        echo $notification['type'] == 'success' ? 'check-circle' : 
                                            ($notification['type'] == 'warning' ? 'exclamation-triangle' : 
                                            ($notification['type'] == 'alert' ? 'bell' : 'info-circle')); 
                                    ?>"></i>
                                </div>
                                
                                <div class="notification-content">
                                    <h4><?php echo htmlspecialchars($notification['title']); ?></h4>
                                    <p><?php echo htmlspecialchars($notification['message']); ?></p>
                                    <div class="notification-meta">
                                        <span class="notification-time">
                                            <i class="fas fa-clock"></i> <?php echo timeAgo($notification['created_at']); ?>
                                        </span>
                                        <span class="notification-type">
                                            <i class="fas fa-tag"></i> <?php echo ucfirst($notification['type']); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <?php if (!$notification['is_read']): ?>
                                    <button class="mark-read-btn" onclick="event.stopPropagation(); markAsRead(<?php echo $notification['notification_id']; ?>)">
                                        <i class="fas fa-check"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page-1; ?>&type=<?php echo $filter_type; ?>&read=<?php echo $filter_read; ?>" class="page-link">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <a href="?page=<?php echo $i; ?>&type=<?php echo $filter_type; ?>&read=<?php echo $filter_read; ?>" 
                               class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page+1; ?>&type=<?php echo $filter_type; ?>&read=<?php echo $filter_read; ?>" class="page-link">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Back to Top Button (within page) -->
                    <div class="back-to-top-page">
                        <button onclick="window.scrollTo({top: 0, behavior: 'smooth'});" class="btn btn-outline btn-sm">
                            <i class="fas fa-arrow-up"></i> Back to Top
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function goBack() {
    window.history.back();
}

function markAsRead(notificationId) {
    fetch('../api/mark-notification-read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ notification_id: notificationId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const notification = document.getElementById('notification-' + notificationId);
            if (notification) {
                notification.classList.remove('unread');
                notification.classList.add('read');
                const markBtn = notification.querySelector('.mark-read-btn');
                if (markBtn) markBtn.remove();
            }
        }
    });
}

function markAllAsRead() {
    fetch('../api/mark-all-notifications-read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        }
    });
}

function handleNotificationClick(notificationId, link) {
    // Mark as read when clicked
    markAsRead(notificationId);
    
    // Navigate to link if provided
    if (link) {
        window.location.href = link;
    }
}
</script>

<style>
.notifications-container {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

/* Back Button Styles */
.back-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 8px 15px;
    font-size: 0.9rem;
}

.back-btn i {
    font-size: 0.8rem;
}

.back-link {
    margin-bottom: 20px;
}

.back-to-link {
    color: #2E7D32;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 0.95rem;
    transition: color 0.3s;
}

.back-to-link:hover {
    color: #1B5E20;
    text-decoration: underline;
}

.back-to-link i {
    font-size: 0.9rem;
}

.back-to-top-page {
    text-align: center;
    margin-top: 25px;
    padding-top: 15px;
    border-top: 1px solid #e0e0e0;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    flex-wrap: wrap;
    gap: 15px;
}

.header-left {
    display: flex;
    align-items: center;
}

.btn-sm {
    padding: 8px 16px;
    font-size: 0.9rem;
}

.notifications-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.notification-card {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    border-radius: 10px;
    background: #f8f9fa;
    border-left: 4px solid transparent;
    transition: all 0.3s;
    cursor: pointer;
    position: relative;
}

.notification-card:hover {
    background: #e9ecef;
    transform: translateX(5px);
}

.notification-card.unread {
    background: #e8f5e9;
    border-left-color: #2E7D32;
}

.notification-card.read {
    opacity: 0.8;
}

.notification-icon {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    flex-shrink: 0;
}

.notification-icon.type-info {
    background: #e3f2fd;
    color: #1976d2;
}

.notification-icon.type-success {
    background: #e8f5e9;
    color: #2e7d32;
}

.notification-icon.type-warning {
    background: #fff3e0;
    color: #f57c00;
}

.notification-icon.type-alert {
    background: #ffebee;
    color: #c62828;
}

.notification-content {
    flex: 1;
}

.notification-content h4 {
    margin-bottom: 5px;
    font-size: 1rem;
    color: #333;
}

.notification-content p {
    margin-bottom: 8px;
    color: #666;
    font-size: 0.9rem;
    line-height: 1.4;
}

.notification-meta {
    display: flex;
    gap: 15px;
    font-size: 0.8rem;
    color: #999;
}

.notification-meta i {
    margin-right: 3px;
}

.mark-read-btn {
    width: 35px;
    height: 35px;
    border-radius: 50%;
    background: #fff;
    border: 1px solid #e0e0e0;
    color: #666;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.mark-read-btn:hover {
    background: #2E7D32;
    color: #fff;
    border-color: #2E7D32;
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
    background: #2E7D32;
    color: #fff;
}

@media (max-width: 768px) {
    .page-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .header-left {
        width: 100%;
    }
    
    .notification-card {
        flex-wrap: wrap;
    }
    
    .notification-content {
        min-width: 100%;
        order: 1;
    }
    
    .mark-read-btn {
        position: absolute;
        top: 10px;
        right: 10px;
    }
}
</style>

<?php include '../includes/footer.php'; ?>