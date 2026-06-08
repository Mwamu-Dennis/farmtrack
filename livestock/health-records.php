 <?php
/**
 * Health Records Page
 * FarmTrack - View animal health records
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Health Records";

require_once '../config/config.php';

$animal_id = isset($_GET['animal']) ? (int)$_GET['animal'] : 0;

if (!$animal_id) {
    $_SESSION['error'] = "Invalid animal ID";
    header("Location: index.php");
    exit();
}

// Get animal details
$stmt = $db->prepare("SELECT * FROM livestock WHERE animal_id = ? AND user_id = ?");
$stmt->execute([$animal_id, $_SESSION['user_id']]);
$animal = $stmt->fetch();

if (!$animal) {
    $_SESSION['error'] = "Animal not found";
    header("Location: index.php");
    exit();
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = ITEMS_PER_PAGE;
$offset = ($page - 1) * $perPage;

// Get health records
$stmt = $db->prepare("
    SELECT COUNT(*) as total FROM health_records WHERE animal_id = ?
");
$stmt->execute([$animal_id]);
$total = $stmt->fetch()['total'];
$totalPages = ceil($total / $perPage);

$stmt = $db->prepare("
    SELECT * FROM health_records 
    WHERE animal_id = ? 
    ORDER BY record_date DESC 
    LIMIT ? OFFSET ?
");
$stmt->bindValue(1, $animal_id, PDO::PARAM_INT);
$stmt->bindValue(2, $perPage, PDO::PARAM_INT);
$stmt->bindValue(3, $offset, PDO::PARAM_INT);
$stmt->execute();
$healthRecords = $stmt->fetchAll();

// Calculate statistics
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as total_visits,
        SUM(CASE WHEN record_type = 'vaccination' THEN 1 ELSE 0 END) as total_vaccinations,
        SUM(CASE WHEN record_type = 'treatment' THEN 1 ELSE 0 END) as total_treatments,
        SUM(cost) as total_costs
    FROM health_records 
    WHERE animal_id = ?
");
$stmt->execute([$animal_id]);
$stats = $stmt->fetch();

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-notes-medical"></i> Health Records</h1>
                    <p><?php echo ucfirst($animal['animal_type']); ?> - <?php echo htmlspecialchars($animal['tag_number']); ?></p>
                </div>
                <div class="header-right">
                    <a href="add-health-record.php?animal=<?php echo $animal_id; ?>" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Record
                    </a>
                    <a href="view.php?id=<?php echo $animal_id; ?>" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Animal
                    </a>
                </div>
            </div>
            
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $stats['total_visits'] ?? 0; ?></h3>
                        <p>Total Visits</p>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $stats['total_vaccinations'] ?? 0; ?></h3>
                        <p>Vaccinations</p>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-syringe"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo $stats['total_treatments'] ?? 0; ?></h3>
                        <p>Treatments</p>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-pills"></i>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo formatCurrency($stats['total_costs'] ?? 0); ?></h3>
                        <p>Total Costs</p>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-coins"></i>
                    </div>
                </div>
            </div>
            
            <!-- Health Records Timeline -->
            <div class="timeline-container">
                <?php if (empty($healthRecords)): ?>
                    <div class="empty-state">
                        <i class="fas fa-notes-medical"></i>
                        <h3>No Health Records</h3>
                        <p>Start tracking your animal's health by adding the first record.</p>
                        <a href="add-health-record.php?animal=<?php echo $animal_id; ?>" class="btn btn-primary">
                            Add First Record
                        </a>
                    </div>
                <?php else: ?>
                    <div class="timeline">
                        <?php foreach ($healthRecords as $record): ?>
                        <div class="timeline-item">
                            <div class="timeline-marker marker-<?php echo $record['record_type']; ?>">
                                <i class="fas fa-<?php 
                                    echo $record['record_type'] == 'vaccination' ? 'syringe' : 
                                        ($record['record_type'] == 'treatment' ? 'pills' : 'stethoscope'); 
                                ?>"></i>
                            </div>
                            <div class="timeline-content">
                                <div class="timeline-header">
                                    <h4><?php echo ucfirst($record['record_type']); ?></h4>
                                    <span class="timeline-date"><?php echo formatDate($record['record_date']); ?></span>
                                </div>
                                
                                <?php if ($record['diagnosis']): ?>
                                <div class="timeline-field">
                                    <strong>Diagnosis:</strong> <?php echo htmlspecialchars($record['diagnosis']); ?>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($record['treatment']): ?>
                                <div class="timeline-field">
                                    <strong>Treatment:</strong> <?php echo nl2br(htmlspecialchars($record['treatment'])); ?>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($record['veterinarian']): ?>
                                <div class="timeline-field">
                                    <strong>Veterinarian:</strong> <?php echo htmlspecialchars($record['veterinarian']); ?>
                                </div>
                                <?php endif; ?>
                                
                                <div class="timeline-footer">
                                    <?php if ($record['cost']): ?>
                                    <span class="record-cost">
                                        <i class="fas fa-money-bill"></i> <?php echo formatCurrency($record['cost']); ?>
                                    </span>
                                    <?php endif; ?>
                                    
                                    <?php if ($record['next_visit']): ?>
                                    <span class="next-visit">
                                        <i class="fas fa-calendar"></i> Next: <?php echo formatDate($record['next_visit']); ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if ($record['notes']): ?>
                                <div class="timeline-notes">
                                    <small><?php echo nl2br(htmlspecialchars($record['notes'])); ?></small>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?animal=<?php echo $animal_id; ?>&page=<?php echo $page-1; ?>" class="page-link">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?animal=<?php echo $animal_id; ?>&page=<?php echo $i; ?>" 
                               class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?animal=<?php echo $animal_id; ?>&page=<?php echo $page+1; ?>" class="page-link">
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

<style>
.timeline-container {
    background: #fff;
    border-radius: 12px;
    padding: 30px;
    box-shadow: var(--card-shadow);
}

.timeline {
    position: relative;
    padding: 20px 0;
}

.timeline::before {
    content: '';
    position: absolute;
    left: 30px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #e0e0e0;
}

.timeline-item {
    position: relative;
    padding-left: 80px;
    margin-bottom: 30px;
}

.timeline-item:last-child {
    margin-bottom: 0;
}

.timeline-marker {
    position: absolute;
    left: 0;
    top: 0;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: #f0f0f0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    z-index: 2;
}

.timeline-marker.marker-checkup {
    background: #e3f2fd;
    color: #1976d2;
}

.timeline-marker.marker-vaccination {
    background: #e8f5e9;
    color: #2e7d32;
}

.timeline-marker.marker-treatment {
    background: #fff3e0;
    color: #f57c00;
}

.timeline-content {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 20px;
    box-shadow: var(--card-shadow);
}

.timeline-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.timeline-header h4 {
    margin: 0;
    font-size: 1.1rem;
}

.timeline-date {
    color: #666;
    font-size: 0.9rem;
}

.timeline-field {
    margin-bottom: 10px;
    line-height: 1.6;
}

.timeline-footer {
    display: flex;
    gap: 20px;
    margin-top: 15px;
    padding-top: 15px;
    border-top: 1px solid #e0e0e0;
}

.record-cost {
    color: var(--success);
    font-weight: 600;
}

.next-visit {
    color: var(--info);
}

.timeline-notes {
    margin-top: 10px;
    padding: 10px;
    background: #fff;
    border-radius: 6px;
    color: #666;
    font-style: italic;
}

@media (max-width: 768px) {
    .timeline::before {
        left: 20px;
    }
    
    .timeline-item {
        padding-left: 60px;
    }
    
    .timeline-marker {
        width: 40px;
        height: 40px;
        font-size: 1rem;
    }
    
    .timeline-footer {
        flex-direction: column;
        gap: 10px;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
