<?php
/**
 * View Detection Details
 * FarmTrack - View detailed disease detection information
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Detection Details";

require_once '../config/config.php';

$detection_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$detection_id) {
    $_SESSION['error'] = "Invalid detection ID";
    header("Location: history.php");
    exit();
}

// Get detection details
$stmt = $db->prepare("
    SELECT d.*, 
           c.crop_name,
           l.animal_type, l.tag_number, l.breed
    FROM disease_detections d
    LEFT JOIN crops c ON d.crop_id = c.crop_id
    LEFT JOIN livestock l ON d.animal_id = l.animal_id
    WHERE d.detection_id = ? AND d.user_id = ?
");
$stmt->execute([$detection_id, $_SESSION['user_id']]);
$detection = $stmt->fetch();

if (!$detection) {
    $_SESSION['error'] = "Detection record not found";
    header("Location: history.php");
    exit();
}

// Parse recommendations if stored as JSON
$recommendations = [];
if (!empty($detection['recommendations'])) {
    $recommendations = json_decode($detection['recommendations'], true);
    if (!is_array($recommendations)) {
        $recommendations = [];
    }
}

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-microscope"></i> Detection Details</h1>
                    <p><?php echo formatDate($detection['created_at'], 'F j, Y \a\t g:i A'); ?></p>
                </div>
                <div class="header-right">
                    <a href="history.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to History
                    </a>
                    <?php if ($detection['detection_type'] == 'livestock' && !empty($detection['animal_id'])): ?>
                        <a href="../livestock/add-health-record.php?animal=<?php echo $detection['animal_id']; ?>" class="btn btn-primary">
                            <i class="fas fa-notes-medical"></i> Add Health Record
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Detection Result Card -->
            <div class="result-card <?php echo $detection['detection_type']; ?>">
                <div class="result-header">
                    <div class="type-indicator">
                        <span class="type-badge type-<?php echo $detection['detection_type']; ?>">
                            <i class="fas fa-<?php echo $detection['detection_type'] == 'crop' ? 'seedling' : 'paw'; ?>"></i>
                            <?php echo ucfirst($detection['detection_type']); ?> Detection
                        </span>
                        <span class="detection-id">#<?php echo str_pad($detection['detection_id'], 5, '0', STR_PAD_LEFT); ?></span>
                    </div>
                    <div class="status-section">
                        <span class="status-badge status-<?php echo $detection['status'] ?? 'pending'; ?>">
                            <?php echo ucfirst($detection['status'] ?? 'pending'); ?>
                        </span>
                    </div>
                </div>

                <div class="result-body">
                    <div class="result-image-section">
                        <?php if (!empty($detection['image_path']) && file_exists('../assets/uploads/disease_detection/' . $detection['image_path'])): ?>
                            <img src="../assets/uploads/disease_detection/<?php echo $detection['image_path']; ?>" 
                                 alt="Detection Image" class="detection-image">
                        <?php else: ?>
                            <div class="no-image">
                                <i class="fas fa-image"></i>
                                <p>No image available</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="result-details">
                        <h2 class="disease-name"><?php echo htmlspecialchars($detection['detected_disease']); ?></h2>
                        
                        <div class="confidence-meter">
                            <div class="confidence-label">
                                <span>Confidence Level</span>
                                <span class="confidence-percent"><?php echo round($detection['confidence'] * 100); ?>%</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $detection['confidence'] * 100; ?>%; 
                                    background-color: <?php 
                                        echo $detection['confidence'] >= 0.8 ? '#28a745' : 
                                            ($detection['confidence'] >= 0.6 ? '#ffc107' : '#dc3545'); 
                                    ?>;">
                                </div>
                            </div>
                        </div>

                        <?php if ($detection['detection_type'] == 'livestock'): ?>
                            <div class="animal-info">
                                <h4><i class="fas fa-paw"></i> Animal Information</h4>
                                <p><strong>Type:</strong> <?php echo ucfirst($detection['animal_type'] ?? 'Unknown'); ?></p>
                                <?php if (!empty($detection['tag_number'])): ?>
                                    <p><strong>Tag:</strong> <?php echo htmlspecialchars($detection['tag_number']); ?></p>
                                <?php endif; ?>
                                <?php if (!empty($detection['breed'])): ?>
                                    <p><strong>Breed:</strong> <?php echo htmlspecialchars($detection['breed']); ?></p>
                                <?php endif; ?>
                            </div>

                            <?php if (isset($detection['contagious']) && $detection['contagious']): ?>
                                <div class="alert-warning">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <strong>Contagious!</strong> Isolate affected animal immediately.
                                </div>
                            <?php endif; ?>

                            <?php if (isset($detection['quarantine_required']) && $detection['quarantine_required']): ?>
                                <div class="alert-danger">
                                    <i class="fas fa-ban"></i>
                                    <strong>Quarantine Required!</strong> Restrict movement of affected animals.
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="crop-info">
                                <h4><i class="fas fa-seedling"></i> Crop Information</h4>
                                <p><strong>Crop:</strong> <?php echo htmlspecialchars($detection['crop_name'] ?? 'Unknown'); ?></p>
                            </div>
                        <?php endif; ?>

                        <div class="info-section">
                            <h4><i class="fas fa-notes-medical"></i> Symptoms</h4>
                            <p><?php echo nl2br(htmlspecialchars($detection['symptoms'] ?? 'No symptoms recorded')); ?></p>
                        </div>

                        <div class="info-section">
                            <h4><i class="fas fa-pills"></i> Recommended Treatment</h4>
                            <p><?php echo nl2br(htmlspecialchars($detection['treatment'] ?? 'No treatment information available')); ?></p>
                        </div>

                        <?php if (!empty($recommendations)): ?>
                            <div class="info-section">
                                <h4><i class="fas fa-check-circle"></i> Recommendations</h4>
                                <ul class="recommendations-list">
                                    <?php foreach ($recommendations as $rec): ?>
                                        <li><i class="fas fa-chevron-right"></i> <?php echo htmlspecialchars($rec); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="action-buttons">
                <button class="btn btn-outline" onclick="window.print()">
                    <i class="fas fa-print"></i> Print Report
                </button>
                <button class="btn btn-danger" onclick="deleteDetection(<?php echo $detection_id; ?>)">
                    <i class="fas fa-trash"></i> Delete Record
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function deleteDetection(id) {
    if (confirm('Are you sure you want to delete this detection record? This action cannot be undone.')) {
        window.location.href = 'delete-detection.php?id=' + id;
    }
}
</script>

<style>
.result-card {
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    margin-bottom: 25px;
}

.result-card.crop {
    border-top: 4px solid #28a745;
}

.result-card.livestock {
    border-top: 4px solid #fd7e14;
}

.result-header {
    padding: 20px;
    background: #f8f9fa;
    border-bottom: 1px solid #e0e0e0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.type-indicator {
    display: flex;
    align-items: center;
    gap: 15px;
}

.type-badge {
    padding: 6px 15px;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.detection-id {
    color: #666;
    font-size: 0.9rem;
}

.status-badge {
    padding: 6px 15px;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 600;
}

.result-body {
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 30px;
    padding: 30px;
}

.result-image-section {
    text-align: center;
}

.detection-image {
    width: 100%;
    max-height: 300px;
    object-fit: contain;
    border-radius: 8px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
}

.no-image {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 50px 20px;
    text-align: center;
    color: #999;
}

.no-image i {
    font-size: 3rem;
    margin-bottom: 10px;
}

.disease-name {
    font-size: 2rem;
    color: #333;
    margin-bottom: 20px;
}

.confidence-meter {
    margin-bottom: 25px;
}

.confidence-label {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
    color: #666;
}

.confidence-percent {
    font-weight: 600;
    color: #333;
}

.progress-bar {
    height: 10px;
    background: #e0e0e0;
    border-radius: 5px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    border-radius: 5px;
    transition: width 0.3s;
}

.animal-info,
.crop-info {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 20px;
    margin-bottom: 25px;
}

.animal-info h4,
.crop-info h4 {
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 8px;
    color: #333;
}

.animal-info p,
.crop-info p {
    margin-bottom: 8px;
    color: #666;
}

.alert-warning {
    background: #fff3e0;
    border-left: 4px solid #f57c00;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #f57c00;
}

.alert-danger {
    background: #ffebee;
    border-left: 4px solid #c62828;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #c62828;
}

.info-section {
    margin-bottom: 25px;
}

.info-section h4 {
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 8px;
    color: #333;
}

.info-section p {
    color: #666;
    line-height: 1.6;
}

.recommendations-list {
    list-style: none;
    padding: 0;
}

.recommendations-list li {
    padding: 8px 0;
    display: flex;
    align-items: center;
    gap: 10px;
    border-bottom: 1px solid #f0f0f0;
    color: #666;
}

.recommendations-list li:last-child {
    border-bottom: none;
}

.recommendations-list i {
    color: #28a745;
    font-size: 0.9rem;
}

.action-buttons {
    display: flex;
    gap: 15px;
    justify-content: center;
}

@media (max-width: 768px) {
    .result-body {
        grid-template-columns: 1fr;
    }
    
    .result-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .action-buttons {
        flex-direction: column;
    }
}
</style>

<?php include '../includes/footer.php'; ?>