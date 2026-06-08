<?php
/**
 * Working User Management Page
 * Uses direct PDO connection
 */
session_start();
if (!isset(\['user_id']) || \['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
\ = "User Management";
// Direct database connection
try {
    \ = new PDO("mysql:host=localhost;dbname=farmtrack_db", "root", "");
    \->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException \) {
    die("Database connection failed: " . \->getMessage());
}
// Get users
\ = \->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
// Get current user for sidebar
\ = null;
if (isset(\['user_id'])) {
    \ = \->prepare("SELECT * FROM users WHERE user_id = ?");
    \->execute([\['user_id']]);
    \ = \->fetch();
}
include '../includes/header.php';
?>
<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    <div class="dashboard-main">
        <?php include '../includes/navbar.php'; ?>
        <div class="dashboard-content">
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-users-cog"></i> User Management</h1>
                    <p>Manage system users and permissions</p>
                </div>
            </div>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Farm</th>
                            <th>Role</th>
                            <th>Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (\ as \): ?>
                        <tr>
                            <td>#<?php echo \['user_id']; ?></td>
                            <td><?php echo htmlspecialchars(\['full_name']); ?></td>
                            <td><?php echo htmlspecialchars(\['email']); ?></td>
                            <td><?php echo htmlspecialchars(\['farm_name'] ?? '-'); ?></td>
                            <td>
                                <span class="role-badge role-<?php echo \['role']; ?>">
                                    <?php echo ucfirst(\['role']); ?>
                                </span>
                            </td>
                            <td><?php echo date('d M Y', strtotime(\['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<style>
.role-badge {
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 0.75rem;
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
.table-container {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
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
}
.data-table td {
    padding: 15px;
    border-bottom: 1px solid #f0f0f0;
}
</style>
<?php include '../includes/footer.php'; ?>
