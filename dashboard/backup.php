<?php
/**
 * Backup & Restore Page
 * FarmTrack - Database backup and restore (Dashboard version)
 */

session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Backup & Restore";
$pageDescription = "Manage database backups and restoration";

// Include configuration
require_once '../config/config.php';

// Get current user for sidebar
$currentUser = getCurrentUser($db);

// Handle actions
$message = '';
$error = '';

// Get list of existing backups
$backupDir = APP_ROOT . '/backups/';
if (!file_exists($backupDir)) {
    mkdir($backupDir, 0777, true);
}

$backups = [];
$files = glob($backupDir . '*.sql');
if ($files) {
    foreach ($files as $file) {
        $backups[] = [
            'filename' => basename($file),
            'path' => $file,
            'size' => filesize($file),
            'date' => filemtime($file)
        ];
    }
    // Sort by date descending (newest first)
    usort($backups, function($a, $b) {
        return $b['date'] - $a['date'];
    });
}

// Handle backup creation
if (isset($_GET['action']) && $_GET['action'] == 'create') {
    // Verify CSRF token
    if (!isset($_GET['token']) || !verifyCSRFToken($_GET['token'])) {
        $error = "Invalid security token";
    } else {
        try {
            $filename = 'backup_' . date('Y-m-d_His') . '.sql';
            $filepath = $backupDir . $filename;
            
            // Create backup command
            $command = sprintf(
                'mysqldump --user=%s --password=%s --host=%s %s > %s',
                escapeshellarg(DB_USER),
                escapeshellarg(DB_PASS),
                escapeshellarg(DB_HOST),
                escapeshellarg(DB_NAME),
                escapeshellarg($filepath)
            );
            
            system($command, $output);
            
            if (file_exists($filepath) && filesize($filepath) > 0) {
                $message = "Backup created successfully: " . $filename;
                logActivity($db, $_SESSION['user_id'], 'backup', "Created database backup: $filename");
            } else {
                $error = "Failed to create backup. Please check database permissions.";
            }
        } catch (Exception $e) {
            $error = "Error creating backup: " . $e->getMessage();
        }
        
        // Refresh the page to show new backup
        header("Location: backup.php");
        exit();
    }
}

// Handle backup download
if (isset($_GET['action']) && $_GET['action'] == 'download' && isset($_GET['file'])) {
    $filename = basename($_GET['file']);
    $filepath = $backupDir . $filename;
    
    if (file_exists($filepath)) {
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($filepath));
        readfile($filepath);
        logActivity($db, $_SESSION['user_id'], 'download', "Downloaded backup: $filename");
        exit();
    } else {
        $error = "Backup file not found";
    }
}

// Handle backup delete
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['file'])) {
    // Verify CSRF token
    if (!isset($_GET['token']) || !verifyCSRFToken($_GET['token'])) {
        $error = "Invalid security token";
    } else {
        $filename = basename($_GET['file']);
        $filepath = $backupDir . $filename;
        
        if (file_exists($filepath)) {
            if (unlink($filepath)) {
                $message = "Backup deleted successfully: " . $filename;
                logActivity($db, $_SESSION['user_id'], 'delete', "Deleted backup: $filename");
            } else {
                $error = "Failed to delete backup file";
            }
        } else {
            $error = "Backup file not found";
        }
        
        header("Location: backup.php");
        exit();
    }
}

// Handle restore
if (isset($_POST['action']) && $_POST['action'] == 'restore') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid security token";
    } else {
        $filename = basename($_POST['backup_file']);
        $filepath = $backupDir . $filename;
        
        if (file_exists($filepath)) {
            try {
                // Create restore command
                $command = sprintf(
                    'mysql --user=%s --password=%s --host=%s %s < %s',
                    escapeshellarg(DB_USER),
                    escapeshellarg(DB_PASS),
                    escapeshellarg(DB_HOST),
                    escapeshellarg(DB_NAME),
                    escapeshellarg($filepath)
                );
                
                system($command, $output);
                
                $message = "Database restored successfully from: " . $filename;
                logActivity($db, $_SESSION['user_id'], 'restore', "Restored database from backup: $filename");
            } catch (Exception $e) {
                $error = "Error restoring backup: " . $e->getMessage();
            }
        } else {
            $error = "Backup file not found";
        }
    }
}

// Generate CSRF token
$csrf_token = generateCSRFToken();

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-database"></i> Backup & Restore</h1>
                    <p>Manage database backups and restoration</p>
                </div>
                <div class="header-right">
                    <a href="?action=create&token=<?php echo $csrf_token; ?>" class="btn btn-primary" onclick="return confirm('Create a new backup?')">
                        <i class="fas fa-plus"></i> Create New Backup
                    </a>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Database Info Card -->
            <div class="info-card">
                <div class="info-header">
                    <i class="fas fa-info-circle"></i>
                    <h3>Database Information</h3>
                </div>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Database Name:</span>
                        <span class="info-value"><?php echo DB_NAME; ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Host:</span>
                        <span class="info-value"><?php echo DB_HOST; ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Backup Location:</span>
                        <span class="info-value"><?php echo $backupDir; ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Total Backups:</span>
                        <span class="info-value"><?php echo count($backups); ?></span>
                    </div>
                </div>
            </div>

            <!-- Backup Statistics -->
            <div class="stats-grid">
                <?php
                $totalSize = array_sum(array_column($backups, 'size'));
                $latestBackup = !empty($backups) ? $backups[0]['date'] : null;
                $oldestBackup = !empty($backups) ? end($backups)['date'] : null;
                ?>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo count($backups); ?></h3>
                        <p>Total Backups</p>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-copy"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatBytes($totalSize); ?></h3>
                        <p>Total Size</p>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-hdd"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $latestBackup ? date('d M Y', $latestBackup) : 'N/A'; ?></h3>
                        <p>Latest Backup</p>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $oldestBackup ? date('d M Y', $oldestBackup) : 'N/A'; ?></h3>
                        <p>Oldest Backup</p>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                </div>
            </div>

            <!-- Restore Form -->
            <div class="restore-card">
                <h3><i class="fas fa-undo-alt"></i> Restore Database</h3>
                <p class="text-warning">Warning: Restoring will overwrite your current database. This action cannot be undone.</p>
                
                <form method="POST" action="" class="restore-form" onsubmit="return confirmRestore()">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="action" value="restore">
                    
                    <div class="form-group">
                        <label for="backup_file">Select Backup File:</label>
                        <select id="backup_file" name="backup_file" required class="form-control" <?php echo empty($backups) ? 'disabled' : ''; ?>>
                            <option value="">-- Select a backup --</option>
                            <?php foreach ($backups as $backup): ?>
                                <option value="<?php echo $backup['filename']; ?>">
                                    <?php echo $backup['filename']; ?> 
                                    (<?php echo formatBytes($backup['size']); ?>) - 
                                    <?php echo date('d M Y H:i:s', $backup['date']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-warning" <?php echo empty($backups) ? 'disabled' : ''; ?>>
                        <i class="fas fa-undo-alt"></i> Restore Database
                    </button>
                </form>
            </div>

            <!-- Backups List -->
            <div class="backups-card">
                <h3><i class="fas fa-list"></i> Available Backups</h3>
                
                <?php if (empty($backups)): ?>
                    <div class="empty-state">
                        <i class="fas fa-database"></i>
                        <h3>No Backups Found</h3>
                        <p>Create your first backup to get started.</p>
                        <a href="?action=create&token=<?php echo $csrf_token; ?>" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Create Backup
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="backups-table">
                            <thead>
                                <tr>
                                    <th>Filename</th>
                                    <th>Size</th>
                                    <th>Date Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($backups as $backup): ?>
                                <tr>
                                    <td>
                                        <i class="fas fa-database"></i>
                                        <?php echo $backup['filename']; ?>
                                    </td>
                                    <td><?php echo formatBytes($backup['size']); ?></td>
                                    <td><?php echo date('d M Y H:i:s', $backup['date']); ?></td>
                                    <td class="actions">
                                        <a href="?action=download&file=<?php echo urlencode($backup['filename']); ?>" 
                                           class="btn-icon" 
                                           title="Download">
                                            <i class="fas fa-download"></i>
                                        </a>
                                        <a href="?action=delete&file=<?php echo urlencode($backup['filename']); ?>&token=<?php echo $csrf_token; ?>" 
                                           class="btn-icon text-danger" 
                                           title="Delete"
                                           onclick="return confirm('Delete this backup?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Settings Card -->
            <div class="settings-card">
                <h3><i class="fas fa-cog"></i> Backup Settings</h3>
                
                <form method="POST" action="" class="settings-form">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="form-group">
                        <label for="auto_backup">Automatic Backup Frequency</label>
                        <select id="auto_backup" name="auto_backup" class="form-control">
                            <option value="daily">Daily</option>
                            <option value="weekly" selected>Weekly</option>
                            <option value="monthly">Monthly</option>
                            <option value="never">Never</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="backup_time">Backup Time (24h)</label>
                        <input type="time" id="backup_time" name="backup_time" value="02:00" class="form-control">
                    </div>

                    <div class="form-group">
                        <label for="max_backups">Maximum Backups to Keep</label>
                        <input type="number" id="max_backups" name="max_backups" value="10" min="1" max="100" class="form-control">
                    </div>

                    <div class="checkbox-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="compress_backups" checked>
                            <span>Compress backups (GZIP)</span>
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Settings
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function confirmRestore() {
    return confirm('WARNING: This will completely replace your current database with the selected backup. This action cannot be undone. Are you sure you want to continue?');
}
</script>

<style>
.info-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 25px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.info-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
}

.info-header i {
    font-size: 1.5rem;
    color: #2E7D32;
}

.info-header h3 {
    margin: 0;
    color: #333;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
}

.info-item {
    display: flex;
    flex-direction: column;
    padding: 10px;
    background: #f8f9fa;
    border-radius: 8px;
}

.info-label {
    font-size: 0.85rem;
    color: #666;
    margin-bottom: 3px;
}

.info-value {
    font-size: 1.1rem;
    font-weight: 600;
    color: #333;
    word-break: break-all;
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

.stat-icon.info {
    background: #e0f2f1;
    color: #009688;
}

.stat-icon.warning {
    background: #fff3e0;
    color: #f57c00;
}

.restore-card {
    background: #fff3e0;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 25px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    border-left: 4px solid #f57c00;
}

.restore-card h3 {
    margin-bottom: 10px;
    color: #f57c00;
    display: flex;
    align-items: center;
    gap: 8px;
}

.text-warning {
    color: #f57c00;
    font-size: 0.95rem;
    margin-bottom: 20px;
}

.backups-card {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 25px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.backups-card h3 {
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 8px;
    color: #333;
}

.table-responsive {
    overflow-x: auto;
}

.backups-table {
    width: 100%;
    border-collapse: collapse;
}

.backups-table th {
    text-align: left;
    padding: 15px;
    background: #f8f9fa;
    font-weight: 600;
    color: #333;
    border-bottom: 2px solid #e0e0e0;
}

.backups-table td {
    padding: 15px;
    border-bottom: 1px solid #f0f0f0;
    vertical-align: middle;
}

.backups-table tbody tr:hover {
    background: #f8f9fa;
}

.backups-table i {
    margin-right: 8px;
    color: #2E7D32;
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
    background: #2E7D32;
    color: #fff;
}

.btn-icon.text-danger:hover {
    background: #dc3545;
    color: #fff;
}

.settings-card {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.settings-card h3 {
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 8px;
    color: #333;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #555;
    font-weight: 500;
}

.form-control {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #e0e0e0;
    border-radius: 6px;
    font-size: 0.95rem;
}

.form-control:focus {
    outline: none;
    border-color: #2E7D32;
    box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
}

.checkbox-group {
    margin-bottom: 20px;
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

.btn {
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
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

.btn-warning {
    background: #f57c00;
    color: #fff;
}

.btn-warning:hover {
    background: #e65100;
    transform: translateY(-2px);
}

.btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.alert-success {
    background: #e8f5e9;
    color: #2e7d32;
    border-left: 4px solid #2e7d32;
}

.alert-error {
    background: #ffebee;
    color: #c62828;
    border-left: 4px solid #c62828;
}

.empty-state {
    text-align: center;
    padding: 40px 20px;
}

.empty-state i {
    font-size: 3rem;
    color: #ddd;
    margin-bottom: 15px;
}

.empty-state h3 {
    margin-bottom: 10px;
    color: #333;
}

.empty-state p {
    color: #666;
    margin-bottom: 20px;
}

@media (max-width: 768px) {
    .info-grid {
        grid-template-columns: 1fr;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .backups-table {
        font-size: 0.9rem;
    }
    
    .actions {
        flex-wrap: wrap;
    }
}
</style>

<?php
// Helper function to format bytes
function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    
    $bytes /= pow(1024, $pow);
    
    return round($bytes, $precision) . ' ' . $units[$pow];
}

include '../includes/footer.php'; 
?>