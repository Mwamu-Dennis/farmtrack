<?php
/**
 * User Management Page
 * FarmTrack - Admin user management
 * Complete working version
 */

// Start session
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Set page title
$pageTitle = "User Management";
$pageDescription = "Manage system users and permissions";

// Include configuration
require_once '../config/config.php';

// Verify database connection
if (!isset($db) || !($db instanceof PDO)) {
    // Try to reconnect if database object exists
    if (isset($database) && method_exists($database, 'connect')) {
        $db = $database->connect();
    }
    
    // If still not connected, show error
    if (!isset($db) || !($db instanceof PDO)) {
        die("Database connection failed. Please check your configuration.");
    }
}

// Get current user for sidebar
$currentUser = null;
if (function_exists('getCurrentUser')) {
    $currentUser = getCurrentUser($db);
}

// Pagination settings
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 15;
$offset = ($page - 1) * $perPage;

// Filter settings
$role = isset($_GET['role']) ? sanitize($_GET['role']) : '';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// Build query with filters
$query = "SELECT * FROM users WHERE 1=1";
$countQuery = "SELECT COUNT(*) as total FROM users WHERE 1=1";
$params = [];

// Add search filter
if (!empty($search)) {
    $query .= " AND (full_name LIKE :search OR email LIKE :search OR farm_name LIKE :search)";
    $countQuery .= " AND (full_name LIKE :search OR email LIKE :search OR farm_name LIKE :search)";
    $params[':search'] = "%$search%";
}

// Add role filter
if (!empty($role)) {
    $query .= " AND role = :role";
    $countQuery .= " AND role = :role";
    $params[':role'] = $role;
}

try {
    // Get total count for pagination
    $stmt = $db->prepare($countQuery);
    $stmt->execute($params);
    $total = $stmt->fetch()['total'];
    $totalPages = ceil($total / $perPage);

    // Get users for current page
    $query .= " ORDER BY created_at DESC LIMIT :offset, :perPage";
    $stmt = $db->prepare($query);
    
    // Bind parameters
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
    
    $stmt->execute();
    $users = $stmt->fetchAll();
    
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Include header (this already includes the navbar)
include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">
        <!-- Navbar is already in header.php, no need to include it again -->
        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-users-cog"></i> User Management</h1>
                    <p>Manage system users and permissions</p>
                </div>
                <div class="header-right">
                    <button class="btn btn-success" onclick="exportUsers()">
                        <i class="fas fa-download"></i> Export CSV
                    </button>
                </div>
            </div>

            <!-- Filters Section -->
            <div class="filters-section">
                <form method="GET" action="" class="filters-form">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" 
                               name="search" 
                               placeholder="Search users by name, email or farm..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <select name="role">
                            <option value="">All Roles</option>
                            <option value="farmer" <?php echo $role == 'farmer' ? 'selected' : ''; ?>>Farmer</option>
                            <option value="worker" <?php echo $role == 'worker' ? 'selected' : ''; ?>>Worker</option>
                            <option value="admin" <?php echo $role == 'admin' ? 'selected' : ''; ?>>Admin</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="users.php" class="btn btn-outline">Clear</a>
                </form>
            </div>

            <!-- Users Table -->
            <div class="table-container">
                <?php if (empty($users)): ?>
                    <div class="empty-state">
                        <i class="fas fa-users-slash"></i>
                        <h3>No Users Found</h3>
                        <p>No users match your search criteria.</p>
                        <a href="users.php" class="btn btn-primary">View All Users</a>
                    </div>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User</th>
                                <th>Email</th>
                                <th>Farm</th>
                                <th>Role</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td>#<?php echo str_pad($user['user_id'], 3, '0', STR_PAD_LEFT); ?></td>
                                <td>
                                    <div class="user-info">
                                        <?php if (!empty($user['profile_image'])): ?>
                                            <img src="../assets/uploads/profiles/<?php echo $user['profile_image']; ?>" 
                                                 alt="<?php echo htmlspecialchars($user['full_name']); ?>" 
                                                 class="user-avatar-small">
                                        <?php else: ?>
                                            <div class="user-avatar-placeholder small">
                                                <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                                            </div>
                                        <?php endif; ?>
                                        <span class="user-name"><?php echo htmlspecialchars($user['full_name']); ?></span>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars($user['farm_name'] ?? '-'); ?></td>
                                <td>
                                    <span class="role-badge role-<?php echo $user['role']; ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td><?php echo formatDate($user['created_at']); ?></td>
                                <td class="actions">
                                    <a href="user-view.php?id=<?php echo $user['user_id']; ?>" 
                                       class="btn-icon" 
                                       title="View User Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="user-edit.php?id=<?php echo $user['user_id']; ?>" 
                                       class="btn-icon" 
                                       title="Edit User">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php if ($user['user_id'] != $_SESSION['user_id']): ?>
                                    <button onclick="deleteUser(<?php echo $user['user_id']; ?>, '<?php echo htmlspecialchars($user['full_name']); ?>')" 
                                            class="btn-icon text-danger" 
                                            title="Delete User">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page-1; ?>&role=<?php echo $role; ?>&search=<?php echo urlencode($search); ?>" 
                               class="page-link">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php
                        // Show limited page numbers
                        $start = max(1, $page - 2);
                        $end = min($totalPages, $page + 2);
                        
                        for ($i = $start; $i <= $end; $i++):
                        ?>
                            <a href="?page=<?php echo $i; ?>&role=<?php echo $role; ?>&search=<?php echo urlencode($search); ?>" 
                               class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page+1; ?>&role=<?php echo $role; ?>&search=<?php echo urlencode($search); ?>" 
                               class="page-link">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Summary -->
                    <div class="table-footer">
                        <p>Showing <?php echo count($users); ?> of <?php echo $total; ?> users</p>
                    </div>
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
            <button class="close-modal" onclick="closeDeleteModal()">&times;</button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to delete user <strong id="deleteUserName"></strong>?</p>
            <p class="text-danger">This action cannot be undone. All data associated with this user will be permanently removed.</p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeDeleteModal()">Cancel</button>
            <button class="btn btn-danger" id="confirmDelete">Delete User</button>
        </div>
    </div>
</div>

<script>
let userIdToDelete = null;

function deleteUser(id, name) {
    userIdToDelete = id;
    document.getElementById('deleteUserName').textContent = name;
    document.getElementById('deleteModal').style.display = 'flex';
}

function closeDeleteModal() {
    document.getElementById('deleteModal').style.display = 'none';
    userIdToDelete = null;
}

document.getElementById('confirmDelete').addEventListener('click', function() {
    if (userIdToDelete) {
        window.location.href = 'user-delete.php?id=' + userIdToDelete;
    }
});

// Close modal when clicking outside
window.addEventListener('click', function(e) {
    const modal = document.getElementById('deleteModal');
    if (e.target === modal) {
        closeDeleteModal();
    }
});

function exportUsers() {
    // Create CSV content
    let csv = "ID,Name,Email,Farm,Role,Joined\n";
    
    <?php foreach ($users as $user): ?>
    csv += "<?php echo $user['user_id']; ?>,"
        + "<?php echo addslashes($user['full_name']); ?>,"
        + "<?php echo $user['email']; ?>,"
        + "<?php echo addslashes($user['farm_name'] ?? ''); ?>,"
        + "<?php echo $user['role']; ?>,"
        + "<?php echo $user['created_at']; ?>\n";
    <?php endforeach; ?>
    
    // Create download link
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'users_export.csv';
    a.click();
    window.URL.revokeObjectURL(url);
}
</script>

<style>
/* User info styles */
.user-info {
    display: flex;
    align-items: center;
    gap: 12px;
}

.user-avatar-small {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #e0e0e0;
}

.user-avatar-placeholder.small {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: linear-gradient(135deg, #2E7D32 0%, #1B5E20 100%);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 1.2rem;
    border: 2px solid #e0e0e0;
}

.user-name {
    font-weight: 500;
    color: #333;
}

/* Role badges */
.role-badge {
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 600;
    display: inline-block;
    text-align: center;
    min-width: 70px;
}

.role-farmer {
    background: #e8f5e9;
    color: #2e7d32;
    border: 1px solid #a5d6a7;
}

.role-worker {
    background: #e3f2fd;
    color: #1976d2;
    border: 1px solid #90caf9;
}

.role-admin {
    background: #ffebee;
    color: #c62828;
    border: 1px solid #ef9a9a;
}

/* Table container */
.table-container {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    overflow-x: auto;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 800px;
}

.data-table th {
    text-align: left;
    padding: 15px;
    background: #f8f9fa;
    font-weight: 600;
    color: #333;
    font-size: 0.9rem;
    border-bottom: 2px solid #e0e0e0;
}

.data-table td {
    padding: 15px;
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
}

.data-table tbody tr:hover {
    background: #f5f5f5;
}

/* Actions */
.actions {
    display: flex;
    gap: 8px;
}

.btn-icon {
    width: 36px;
    height: 36px;
    border-radius: 6px;
    background: #f0f0f0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #666;
    text-decoration: none;
    transition: all 0.3s;
    border: none;
    cursor: pointer;
    font-size: 1rem;
}

.btn-icon:hover {
    background: #2E7D32;
    color: #fff;
    transform: translateY(-2px);
}

.btn-icon.text-danger:hover {
    background: #dc3545;
    color: #fff;
}

/* Pagination */
.pagination {
    display: flex;
    justify-content: center;
    gap: 5px;
    margin-top: 25px;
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

/* Table footer */
.table-footer {
    margin-top: 15px;
    text-align: right;
    color: #666;
    font-size: 0.9rem;
}

/* Empty state */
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

/* Modal */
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
    max-width: 400px;
    animation: modalSlideIn 0.3s ease;
}

@keyframes modalSlideIn {
    from {
        transform: translateY(-50px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.modal-header {
    padding: 20px;
    border-bottom: 1px solid #e0e0e0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #f8f9fa;
}

.modal-header h3 {
    margin: 0;
    color: #333;
}

.close-modal {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: #999;
    transition: color 0.3s;
}

.close-modal:hover {
    color: #333;
}

.modal-body {
    padding: 20px;
}

.modal-body p {
    margin-bottom: 10px;
    color: #666;
}

.modal-body .text-danger {
    color: #dc3545;
    font-size: 0.9rem;
}

.modal-footer {
    padding: 20px;
    border-top: 1px solid #e0e0e0;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

/* Buttons */
.btn {
    padding: 8px 16px;
    border: none;
    border-radius: 6px;
    font-size: 0.9rem;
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

.btn-danger {
    background: #dc3545;
    color: #fff;
}

.btn-danger:hover {
    background: #c82333;
}

/* Filters section */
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

.search-box {
    flex: 1;
    min-width: 250px;
    position: relative;
}

.search-box i {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #999;
}

.search-box input {
    width: 100%;
    padding: 10px 15px 10px 40px;
    border: 1px solid #e0e0e0;
    border-radius: 6px;
    font-size: 0.95rem;
}

.search-box input:focus {
    outline: none;
    border-color: #2E7D32;
    box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
}

.filter-group select {
    padding: 10px 30px 10px 15px;
    border: 1px solid #e0e0e0;
    border-radius: 6px;
    font-size: 0.95rem;
    background: white;
    cursor: pointer;
}

.filter-group select:focus {
    outline: none;
    border-color: #2E7D32;
    box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
}

/* Responsive */
@media (max-width: 768px) {
    .filters-form {
        flex-direction: column;
    }
    
    .search-box {
        width: 100%;
    }
    
    .filter-group {
        width: 100%;
    }
    
    .filter-group select {
        width: 100%;
    }
    
    .modal-footer {
        flex-direction: column;
    }
    
    .modal-footer .btn {
        width: 100%;
    }
}
</style>

<?php include '../includes/footer.php'; ?>