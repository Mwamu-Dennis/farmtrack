<?php
/**
 * Delete User Confirmation Page
 * FarmTrack - Confirm before deleting user
 */

session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Delete User - Confirm";
$pageDescription = "Confirm user deletion";

// Include configuration
require_once '../config/config.php';

// Get current user for sidebar
$currentUser = getCurrentUser($db);

// Check if user ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "No user ID provided";
    header("Location: users.php");
    exit();
}

$user_id = (int)$_GET['id'];

// Prevent admin from deleting themselves
if ($user_id == $_SESSION['user_id']) {
    $_SESSION['error'] = "You cannot delete your own account";
    header("Location: users.php");
    exit();
}

// Get user details
$stmt = $db->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION['error'] = "User not found";
    header("Location: users.php");
    exit();
}

// Get user statistics for warning
$stats = [];

// Count user's data
$tables = [
    'crops' => 'crops',
    'livestock' => 'livestock',
    'inventory' => 'inventory',
    'financial_transactions' => 'financial transactions',
    'tasks' => 'tasks',
    'activity_logs' => 'activity logs'
];

foreach ($tables as $table => $label) {
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM $table WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $stats[$table] = $stmt->fetch()['count'];
}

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
                    <h1><i class="fas fa-user-times"></i> Delete User</h1>
                    <p>Confirm user deletion</p>
                </div>
                <div class="header-right">
                    <a href="users.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Users
                    </a>
                </div>
            </div>

            <div class="confirm-container" style="max-width: 700px; margin: 0 auto;">
                <!-- Warning Alert -->
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Warning!</strong> This action cannot be undone.
                </div>

                <!-- User Details Card -->
                <div class="user-details-card">
                    <h3>User to Delete:</h3>
                    
                    <div class="user-profile">
                        <div class="user-avatar-large">
                            <?php if (!empty($user['profile_image'])): ?>
                                <img src="../assets/uploads/profiles/<?php echo $user['profile_image']; ?>" alt="Profile">
                            <?php else: ?>
                                <div class="avatar-placeholder-large">
                                    <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="user-info-large">
                            <h2><?php echo htmlspecialchars($user['full_name']); ?></h2>
                            <p class="user-email"><?php echo htmlspecialchars($user['email']); ?></p>
                            <span class="role-badge role-<?php echo $user['role']; ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </div>
                    </div>

                    <table class="details-table">
                        <tr>
                            <th>Farm Name:</th>
                            <td><?php echo htmlspecialchars($user['farm_name'] ?? 'Not set'); ?></td>
                        </tr>
                        <tr>
                            <th>Farm Location:</th>
                            <td><?php echo htmlspecialchars($user['farm_location'] ?? 'Not set'); ?></td>
                        </tr>
                        <tr>
                            <th>Member Since:</th>
                            <td><?php echo formatDate($user['created_at']); ?></td>
                        </tr>
                        <tr>
                            <th>Last Updated:</th>
                            <td><?php echo $user['updated_at'] ? timeAgo($user['updated_at']) : 'Never'; ?></td>
                        </tr>
                    </table>

                    <!-- Data that will be deleted -->
                    <div class="delete-warning">
                        <h4><i class="fas fa-database"></i> This will permanently delete:</h4>
                        
                        <div class="data-grid">
                            <div class="data-item">
                                <span class="data-label">User Account</span>
                                <span class="data-value">1</span>
                            </div>
                            <div class="data-item">
                                <span class="data-label">Crops</span>
                                <span class="data-value <?php echo $stats['crops'] > 0 ? 'text-danger' : ''; ?>">
                                    <?php echo $stats['crops']; ?>
                                </span>
                            </div>
                            <div class="data-item">
                                <span class="data-label">Livestock</span>
                                <span class="data-value <?php echo $stats['livestock'] > 0 ? 'text-danger' : ''; ?>">
                                    <?php echo $stats['livestock']; ?>
                                </span>
                            </div>
                            <div class="data-item">
                                <span class="data-label">Inventory Items</span>
                                <span class="data-value <?php echo $stats['inventory'] > 0 ? 'text-danger' : ''; ?>">
                                    <?php echo $stats['inventory']; ?>
                                </span>
                            </div>
                            <div class="data-item">
                                <span class="data-label">Financial Transactions</span>
                                <span class="data-value <?php echo $stats['financial_transactions'] > 0 ? 'text-danger' : ''; ?>">
                                    <?php echo $stats['financial_transactions']; ?>
                                </span>
                            </div>
                            <div class="data-item">
                                <span class="data-label">Tasks</span>
                                <span class="data-value <?php echo $stats['tasks'] > 0 ? 'text-danger' : ''; ?>">
                                    <?php echo $stats['tasks']; ?>
                                </span>
                            </div>
                            <div class="data-item">
                                <span class="data-label">Activity Logs</span>
                                <span class="data-value <?php echo $stats['activity_logs'] > 0 ? 'text-danger' : ''; ?>">
                                    <?php echo $stats['activity_logs']; ?>
                                </span>
                            </div>
                        </div>

                        <?php if (array_sum($stats) > 0): ?>
                            <div class="total-summary">
                                <strong>Total records to delete:</strong> 
                                <span class="total-count"><?php echo array_sum($stats); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Confirmation Checkbox -->
                    <div class="confirmation-section">
                        <label class="checkbox-label">
                            <input type="checkbox" id="confirmCheck">
                            <span>I understand that this action is permanent and cannot be undone</span>
                        </label>
                    </div>

                    <!-- Action Buttons -->
                    <div class="form-actions">
                        <a href="user-delete.php?id=<?php echo $user_id; ?>" 
                           class="btn btn-danger" 
                           id="deleteBtn"
                           onclick="return validateDelete()">
                            <i class="fas fa-trash"></i> Permanently Delete User
                        </a>
                        <a href="users.php" class="btn btn-outline">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function validateDelete() {
    const confirmCheck = document.getElementById('confirmCheck');
    
    if (!confirmCheck.checked) {
        alert('Please confirm that you understand this action is permanent.');
        return false;
    }
    
    return confirm('Are you absolutely sure? This will permanently delete all user data and cannot be recovered!');
}

// Enable/disable delete button based on checkbox
document.getElementById('confirmCheck').addEventListener('change', function() {
    const deleteBtn = document.getElementById('deleteBtn');
    if (this.checked) {
        deleteBtn.classList.remove('disabled');
    } else {
        deleteBtn.classList.add('disabled');
    }
});

// Initial state
document.getElementById('deleteBtn').classList.add('disabled');
</script>

<style>
.confirm-container {
    animation: fadeIn 0.5s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.user-details-card {
    background: #fff;
    border-radius: 12px;
    padding: 30px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}

.user-details-card h3 {
    margin-bottom: 20px;
    color: #333;
    font-size: 1.2rem;
}

.user-profile {
    display: flex;
    align-items: center;
    gap: 25px;
    margin-bottom: 25px;
    padding-bottom: 20px;
    border-bottom: 1px solid #f0f0f0;
}

.user-avatar-large {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    overflow: hidden;
    border: 3px solid #2E7D32;
}

.user-avatar-large img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.avatar-placeholder-large {
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, #2E7D32 0%, #1B5E20 100%);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.5rem;
    font-weight: 600;
}

.user-info-large h2 {
    margin-bottom: 5px;
    color: #333;
}

.user-email {
    color: #666;
    margin-bottom: 8px;
}

.role-badge {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
    display: inline-block;
}

.role-farmer {
    background: #e8f5e9;
    color: #2e7d32;
}

.role-worker {
    background: #e3f2fd;
    color: #1976d2;
}

.role-admin {
    background: #ffebee;
    color: #c62828;
}

.details-table {
    width: 100%;
    margin: 20px 0;
}

.details-table tr {
    border-bottom: 1px solid #f0f0f0;
}

.details-table tr:last-child {
    border-bottom: none;
}

.details-table th {
    text-align: left;
    padding: 12px 0;
    color: #666;
    font-weight: 500;
    width: 140px;
}

.details-table td {
    padding: 12px 0;
    color: #333;
}

.delete-warning {
    background: #fff3e0;
    border-left: 4px solid #f57c00;
    padding: 20px;
    border-radius: 8px;
    margin: 25px 0;
}

.delete-warning h4 {
    color: #f57c00;
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.data-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 15px;
}

.data-item {
    background: rgba(255,255,255,0.5);
    padding: 12px;
    border-radius: 6px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.data-label {
    color: #666;
    font-size: 0.9rem;
}

.data-value {
    font-weight: 600;
    font-size: 1.1rem;
}

.text-danger {
    color: #dc3545;
    font-weight: 700;
}

.total-summary {
    margin-top: 15px;
    padding-top: 15px;
    border-top: 1px solid rgba(245, 124, 0, 0.2);
    text-align: right;
    font-size: 1.1rem;
}

.total-count {
    color: #dc3545;
    font-weight: 700;
    font-size: 1.3rem;
    margin-left: 8px;
}

.confirmation-section {
    margin: 25px 0;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    color: #333;
}

.checkbox-label input[type="checkbox"] {
    width: 18px;
    height: 18px;
    cursor: pointer;
}

.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.alert-danger {
    background: #ffebee;
    color: #c62828;
    border-left: 4px solid #c62828;
}

.form-actions {
    display: flex;
    gap: 15px;
    margin-top: 25px;
}

.btn {
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    flex: 1;
}

.btn-danger {
    background: #dc3545;
    color: #fff;
}

.btn-danger:hover:not(.disabled) {
    background: #c82333;
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(220,53,69,0.3);
}

.btn-danger.disabled {
    opacity: 0.5;
    cursor: not-allowed;
    pointer-events: none;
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

@media (max-width: 768px) {
    .user-profile {
        flex-direction: column;
        text-align: center;
    }
    
    .data-grid {
        grid-template-columns: 1fr;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
    }
    
    .details-table th {
        width: 100px;
    }
}
</style>

<?php include '../includes/footer.php'; ?>