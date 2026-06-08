<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Disease Detection";

require_once '../config/config.php';
require_once 'config/ai_functions.php';

$currentUser = getCurrentUser($db);

// Get user's crops for dropdown
$stmt = $db->prepare("SELECT crop_id, crop_name FROM crops WHERE user_id = ? ORDER BY crop_name");
$stmt->execute([$_SESSION['user_id']]);
$crops = $stmt->fetchAll();

// Get user's livestock for dropdown
$stmt = $db->prepare("
    SELECT animal_id, CONCAT(animal_type, ' - ', tag_number) as animal_name, animal_type 
    FROM livestock 
    WHERE user_id = ? 
    ORDER BY animal_type
");
$stmt->execute([$_SESSION['user_id']]);
$livestock = $stmt->fetchAll();

$detection_result = null;
$error = '';

// Process image upload for detection
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['plant_image'])) {
    if ($_FILES['plant_image']['error'] == 0) {
        $detection_type = $_POST['detection_type'] ?? 'crop';
        $species_id = null;
        $species_name = '';
        
        if ($detection_type == 'crop' && !empty($_POST['crop_id'])) {
            $species_id = (int)$_POST['crop_id'];
            // Get crop name
            foreach ($crops as $crop) {
                if ($crop['crop_id'] == $species_id) {
                    $species_name = $crop['crop_name'];
                    break;
                }
            }
        } elseif ($detection_type == 'livestock' && !empty($_POST['animal_id'])) {
            $species_id = (int)$_POST['animal_id'];
            // Get animal type
            foreach ($livestock as $animal) {
                if ($animal['animal_id'] == $species_id) {
                    $species_name = $animal['animal_type'];
                    break;
                }
            }
        }
        
        $upload_dir = APP_ROOT . '/assets/uploads/disease_detection/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $ext = pathinfo($_FILES['plant_image']['name'], PATHINFO_EXTENSION);
        $filename = 'detect_' . time() . '_' . uniqid() . '.' . $ext;
        $upload_path = $upload_dir . $filename;
        
        if (move_uploaded_file($_FILES['plant_image']['tmp_name'], $upload_path)) {
            // Perform disease detection based on type
            $detection_result = detectDisease($upload_path, $detection_type, $species_name);
            
            // Save to database
            if ($detection_type == 'crop') {
                $stmt = $db->prepare("
                    INSERT INTO disease_detections 
                    (user_id, detection_type, crop_id, image_path, detected_disease, confidence, symptoms, treatment, recommendations)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $_SESSION['user_id'],
                    $detection_type,
                    $species_id,
                    $filename,
                    $detection_result['disease'],
                    $detection_result['confidence'],
                    $detection_result['symptoms'],
                    $detection_result['treatment'],
                    json_encode($detection_result['recommendations'])
                ]);
            } else {
                $stmt = $db->prepare("
                    INSERT INTO disease_detections 
                    (user_id, detection_type, animal_id, animal_type, image_path, detected_disease, confidence, 
                     symptoms, treatment, contagious, quarantine_required, recommendations)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $_SESSION['user_id'],
                    $detection_type,
                    $species_id,
                    $species_name,
                    $filename,
                    $detection_result['disease'],
                    $detection_result['confidence'],
                    $detection_result['symptoms'],
                    $detection_result['treatment'],
                    $detection_result['contagious'] ? 1 : 0,
                    $detection_result['quarantine'] ? 1 : 0,
                    json_encode($detection_result['recommendations'])
                ]);
            }
            
            $detection_id = $db->lastInsertId();
            
            // Log prediction
            logAIPrediction($db, $_SESSION['user_id'], 'disease', $detection_result, $detection_result['confidence'], [
                'image' => $filename,
                'type' => $detection_type,
                'species' => $species_name
            ]);
            
            logActivity($db, $_SESSION['user_id'], 'ai_detection', "$detection_type disease detection: " . $detection_result['disease']);
        } else {
            $error = "Failed to upload image.";
        }
    } else {
        $error = "Please select an image to analyze.";
    }
}

// Get recent detections (both crop and livestock)
$stmt = $db->prepare("
    SELECT d.*, 
           c.crop_name,
           CONCAT(l.animal_type, ' - ', l.tag_number) as animal_name
    FROM disease_detections d
    LEFT JOIN crops c ON d.crop_id = c.crop_id
    LEFT JOIN livestock l ON d.animal_id = l.animal_id
    WHERE d.user_id = ? 
    ORDER BY d.created_at DESC 
    LIMIT 10
");
$stmt->execute([$_SESSION['user_id']]);
$recent_detections = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-left">
                    <h1><i class="fas fa-microscope"></i> AI Disease Detection</h1>
                    <p>Upload a photo to detect diseases in crops or livestock</p>
                </div>
                <div class="header-right">
                    <a href="history.php" class="btn btn-outline">
                        <i class="fas fa-history"></i> Detection History
                    </a>
                </div>
            </div>

            <!-- Detection Type Tabs -->
            <div class="detection-tabs">
                <button class="tab-btn active" onclick="switchType('crop')" id="cropTab">
                    <i class="fas fa-seedling"></i> Crop Disease
                </button>
                <button class="tab-btn" onclick="switchType('livestock')" id="livestockTab">
                    <i class="fas fa-paw"></i> Livestock Disease
                </button>
            </div>
            
            <!-- Main Detection Area -->
            <div class="detection-container">
                <!-- Crop Detection Form -->
                <div id="cropDetection" class="detection-form active">
                    <div class="upload-section <?php echo $detection_result ? 'hidden' : ''; ?>" id="uploadSection">
                        <h2>Upload Plant Image</h2>
                        <p>Take a clear photo of the affected plant leaves, stems, or fruits</p>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-error">
                                <i class="fas fa-exclamation-circle"></i>
                                <?php echo $error; ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="" enctype="multipart/form-data" id="cropForm">
                            <input type="hidden" name="detection_type" value="crop">
                            
                            <div class="form-group">
                                <label for="crop_id">Select Crop (Optional)</label>
                                <select id="crop_id" name="crop_id">
                                    <option value="">Unknown Crop</option>
                                    <?php foreach ($crops as $crop): ?>
                                        <option value="<?php echo $crop['crop_id']; ?>">
                                            <?php echo htmlspecialchars($crop['crop_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="image-upload-area" id="cropImageUploadArea">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Drag & drop or click to upload plant photo</p>
                                <small>Supports: JPG, PNG (Max 10MB)</small>
                                <input type="file" id="crop_image" name="plant_image" accept="image/*" required style="display: none;">
                            </div>
                            
                            <div id="cropImagePreview" style="display: none;">
                                <img src="" alt="Preview">
                                <button type="button" class="btn-icon remove-image" onclick="removeImage('crop')">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-large" id="analyzeCropBtn" disabled>
                                <i class="fas fa-search"></i> Analyze Plant Image
                            </button>
                        </form>
                        
                        <div class="upload-tips">
                            <h4><i class="fas fa-lightbulb"></i> Tips for best results:</h4>
                            <ul>
                                <li>Take photos in good lighting</li>
                                <li>Focus on affected areas</li>
                                <li>Include healthy parts for comparison</li>
                                <li>Avoid blurry images</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Livestock Detection Form -->
                <div id="livestockDetection" class="detection-form">
                    <div class="upload-section <?php echo $detection_result ? 'hidden' : ''; ?>" id="livestockUploadSection">
                        <h2>Upload Animal Photo</h2>
                        <p>Take a clear photo of the affected area (skin, eyes, mouth, etc.)</p>
                        
                        <form method="POST" action="" enctype="multipart/form-data" id="livestockForm">
                            <input type="hidden" name="detection_type" value="livestock">
                            
                            <div class="form-group">
                                <label for="animal_id">Select Animal (Optional)</label>
                                <select id="animal_id" name="animal_id">
                                    <option value="">Unknown Animal</option>
                                    <?php foreach ($livestock as $animal): ?>
                                        <option value="<?php echo $animal['animal_id']; ?>">
                                            <?php echo htmlspecialchars($animal['animal_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="symptoms">Observed Symptoms (Optional)</label>
                                <textarea id="symptoms" name="symptoms" rows="3" 
                                          placeholder="Describe what you've observed..."></textarea>
                            </div>
                            
                            <div class="image-upload-area" id="animalImageUploadArea">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Drag & drop or click to upload animal photo</p>
                                <small>Supports: JPG, PNG (Max 10MB)</small>
                                <input type="file" id="animal_image" name="plant_image" accept="image/*" required style="display: none;">
                            </div>
                            
                            <div id="animalImagePreview" style="display: none;">
                                <img src="" alt="Preview">
                                <button type="button" class="btn-icon remove-image" onclick="removeImage('animal')">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-large" id="analyzeAnimalBtn" disabled>
                                <i class="fas fa-search"></i> Analyze Animal Image
                            </button>
                        </form>
                        
                        <div class="upload-tips">
                            <h4><i class="fas fa-lightbulb"></i> Tips for best results:</h4>
                            <ul>
                                <li>Take clear, well-lit photos</li>
                                <li>Focus on the affected area</li>
                                <li>Include healthy tissue for comparison</li>
                                <li>For skin issues, part the fur/feathers</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <!-- Results Section -->
                <?php if ($detection_result): ?>
                <div class="results-section" id="resultsSection">
                    <div class="result-header">
                        <h2>
                            <i class="fas fa-<?php echo $detection_result['type'] == 'crop' ? 'seedling' : 'paw'; ?>"></i>
                            Analysis Results
                        </h2>
                        <button class="btn btn-outline" onclick="resetDetection()">
                            <i class="fas fa-redo"></i> New Analysis
                        </button>
                    </div>
                    
                    <div class="result-card <?php echo $detection_result['type']; ?>">
                        <div class="result-image">
                            <img src="../assets/uploads/disease_detection/<?php echo $filename; ?>" alt="Uploaded image">
                        </div>
                        
                        <div class="result-details">
                            <div class="disease-name">
                                <h3><?php echo $detection_result['disease']; ?></h3>
                                <span class="confidence-badge confidence-<?php echo $detection_result['confidence'] >= 0.8 ? 'high' : ($detection_result['confidence'] >= 0.6 ? 'medium' : 'low'); ?>">
                                    <?php echo round($detection_result['confidence'] * 100); ?>% Confidence
                                </span>
                            </div>
                            
                            <?php if ($detection_result['type'] == 'livestock'): ?>
                                <div class="alert-box <?php echo $detection_result['contagious'] ? 'warning' : ''; ?>">
                                    <?php if ($detection_result['contagious']): ?>
                                        <i class="fas fa-exclamation-triangle"></i>
                                        <strong>Contagious!</strong> Isolate affected animal immediately.
                                    <?php endif; ?>
                                    
                                    <?php if ($detection_result['quarantine']): ?>
                                        <div class="quarantine-alert">
                                            <i class="fas fa-ban"></i>
                                            <strong>Quarantine Required!</strong> Restrict movement of affected animals.
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="severity-meter severity-<?php echo $detection_result['severity']; ?>">
                                <label>Severity Level:</label>
                                <span class="severity-badge">
                                    <?php echo ucfirst($detection_result['severity']); ?>
                                </span>
                            </div>
                            
                            <div class="symptoms-section">
                                <h4><i class="fas fa-notes-medical"></i> Common Symptoms</h4>
                                <p><?php echo $detection_result['symptoms']; ?></p>
                            </div>
                            
                            <div class="treatment-section">
                                <h4><i class="fas fa-pills"></i> Recommended Treatment</h4>
                                <p><?php echo $detection_result['treatment']; ?></p>
                            </div>
                            
                            <div class="prevention-section">
                                <h4><i class="fas fa-shield-alt"></i> Prevention Tips</h4>
                                <p><?php echo $detection_result['prevention']; ?></p>
                            </div>
                            
                            <div class="recommendations-section">
                                <h4><i class="fas fa-check-circle"></i> Immediate Actions</h4>
                                <ul>
                                    <?php foreach ($detection_result['recommendations'] as $rec): ?>
                                        <li><i class="fas fa-chevron-right"></i> <?php echo $rec; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            
                            <div class="action-buttons">
                                <button class="btn btn-success" onclick="saveReport(<?php echo $detection_id; ?>)">
                                    <i class="fas fa-save"></i> Save Report
                                </button>
                                <button class="btn btn-info" onclick="printReport()">
                                    <i class="fas fa-print"></i> Print
                                </button>
                                <?php if ($detection_result['type'] == 'livestock'): ?>
                                    <a href="../livestock/add-health-record.php?animal=<?php echo $species_id; ?>" class="btn btn-primary">
                                        <i class="fas fa-notes-medical"></i> Add Health Record
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Recent Detections -->
            <?php if (!empty($recent_detections)): ?>
            <div class="recent-detections">
                <h3><i class="fas fa-history"></i> Recent Detections</h3>
                <div class="detections-grid">
                    <?php foreach ($recent_detections as $detection): ?>
                    <div class="detection-card type-<?php echo $detection['detection_type']; ?>" 
                         onclick="viewDetection(<?php echo $detection['detection_id']; ?>)">
                        <div class="detection-image">
                            <img src="../assets/uploads/disease_detection/<?php echo $detection['image_path']; ?>" alt="Detection">
                            <span class="detection-type-badge">
                                <i class="fas fa-<?php echo $detection['detection_type'] == 'crop' ? 'seedling' : 'paw'; ?>"></i>
                                <?php echo ucfirst($detection['detection_type']); ?>
                            </span>
                        </div>
                        <div class="detection-info">
                            <h4><?php echo $detection['detected_disease']; ?></h4>
                            <p>
                                <?php if ($detection['detection_type'] == 'crop'): ?>
                                    Crop: <?php echo $detection['crop_name'] ?? 'Unknown'; ?>
                                <?php else: ?>
                                    Animal: <?php echo $detection['animal_name'] ?? 'Unknown'; ?>
                                <?php endif; ?>
                            </p>
                            <span class="detection-date"><?php echo timeAgo($detection['created_at']); ?></span>
                            <span class="detection-confidence confidence-<?php echo $detection['confidence'] >= 0.8 ? 'high' : ($detection['confidence'] >= 0.6 ? 'medium' : 'low'); ?>">
                                <?php echo round($detection['confidence'] * 100); ?>%
                            </span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
let currentType = 'crop';

function switchType(type) {
    currentType = type;
    
    // Update tab buttons
    document.getElementById('cropTab').classList.toggle('active', type === 'crop');
    document.getElementById('livestockTab').classList.toggle('active', type === 'livestock');
    
    // Show/hide detection forms
    document.getElementById('cropDetection').classList.toggle('active', type === 'crop');
    document.getElementById('livestockDetection').classList.toggle('active', type === 'livestock');
}

// Crop image upload
document.getElementById('cropImageUploadArea').addEventListener('click', function() {
    document.getElementById('crop_image').click();
});

document.getElementById('crop_image').addEventListener('change', function(e) {
    if (this.files && this.files[0]) {
        handleImageUpload(this.files[0], 'crop');
    }
});

// Animal image upload
document.getElementById('animalImageUploadArea').addEventListener('click', function() {
    document.getElementById('animal_image').click();
});

document.getElementById('animal_image').addEventListener('change', function(e) {
    if (this.files && this.files[0]) {
        handleImageUpload(this.files[0], 'animal');
    }
});

function handleImageUpload(file, type) {
    const reader = new FileReader();
    reader.onload = function(e) {
        if (type === 'crop') {
            document.getElementById('cropImageUploadArea').style.display = 'none';
            document.getElementById('cropImagePreview').style.display = 'block';
            document.getElementById('cropImagePreview').querySelector('img').src = e.target.result;
            document.getElementById('analyzeCropBtn').disabled = false;
        } else {
            document.getElementById('animalImageUploadArea').style.display = 'none';
            document.getElementById('animalImagePreview').style.display = 'block';
            document.getElementById('animalImagePreview').querySelector('img').src = e.target.result;
            document.getElementById('analyzeAnimalBtn').disabled = false;
        }
    };
    reader.readAsDataURL(file);
}

function removeImage(type) {
    if (type === 'crop') {
        document.getElementById('cropImageUploadArea').style.display = 'block';
        document.getElementById('cropImagePreview').style.display = 'none';
        document.getElementById('crop_image').value = '';
        document.getElementById('analyzeCropBtn').disabled = true;
    } else {
        document.getElementById('animalImageUploadArea').style.display = 'block';
        document.getElementById('animalImagePreview').style.display = 'none';
        document.getElementById('animal_image').value = '';
        document.getElementById('analyzeAnimalBtn').disabled = true;
    }
}

function resetDetection() {
    location.reload();
}

function saveReport(id) {
    alert('Report saved to your account!');
}

function printReport() {
    window.print();
}

function viewDetection(id) {
    window.location.href = 'view-detection.php?id=' + id;
}

// Form submission loading
document.getElementById('cropForm').addEventListener('submit', function(e) {
    const btn = document.getElementById('analyzeCropBtn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Analyzing...';
    btn.disabled = true;
});

document.getElementById('livestockForm').addEventListener('submit', function(e) {
    const btn = document.getElementById('analyzeAnimalBtn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Analyzing...';
    btn.disabled = true;
});
</script>

<style>
/* Upload Area Box Styling */
.image-upload-area {
    border: 2px dashed #ccc;
    border-radius: 12px;
    padding: 40px 20px;
    text-align: center;
    background: #fafafa;
    cursor: pointer;
    transition: all 0.3s ease;
    margin: 20px 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 200px;
}

.image-upload-area:hover {
    border-color: #2E7D32;
    background: #f0f8f0;
}

.image-upload-area i {
    font-size: 3rem;
    color: #2E7D32;
    margin-bottom: 15px;
}

.image-upload-area p {
    font-size: 1.1rem;
    font-weight: 500;
    color: #333;
    margin: 10px 0;
}

.image-upload-area small {
    color: #666;
    font-size: 0.9rem;
}

/* Image Preview Styling */
#cropImagePreview,
#animalImagePreview {
    position: relative;
    border: 2px solid #2E7D32;
    border-radius: 12px;
    padding: 10px;
    background: #f8f8f8;
    margin: 20px 0;
    text-align: center;
}

#cropImagePreview img,
#animalImagePreview img {
    max-width: 100%;
    max-height: 300px;
    border-radius: 8px;
    object-fit: contain;
}

.remove-image {
    position: absolute;
    top: -10px;
    right: -10px;
    background: #dc3545;
    color: white;
    border: none;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
}

.remove-image:hover {
    background: #c82333;
}

.detection-tabs {
    display: flex;
    gap: 10px;
    margin-bottom: 25px;
}

.tab-btn {
    padding: 12px 24px;
    background: #f8f9fa;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    cursor: pointer;
    font-size: 1rem;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s;
    flex: 1;
    justify-content: center;
}

.tab-btn:hover {
    background: #e9ecef;
}

.tab-btn.active {
    background: #2E7D32;
    color: #fff;
    border-color: #2E7D32;
}

.tab-btn.active i {
    color: #fff;
}

.detection-form {
    display: none;
}

.detection-form.active {
    display: block;
}

.result-card.livestock {
    border-left: 4px solid #fd7e14;
}

.confidence-badge {
    padding: 4px 12px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.85rem;
}

.confidence-high {
    background: #e8f5e9;
    color: #2e7d32;
}

.confidence-medium {
    background: #fff3e0;
    color: #f57c00;
}

.confidence-low {
    background: #ffebee;
    color: #c62828;
}

.alert-box {
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.alert-box.warning {
    background: #fff3e0;
    color: #f57c00;
    border-left: 4px solid #f57c00;
}

.quarantine-alert {
    margin-top: 10px;
    padding: 10px;
    background: #ffebee;
    color: #c62828;
    border-radius: 6px;
}

.severity-meter {
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.severity-badge {
    padding: 4px 12px;
    border-radius: 4px;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.8rem;
}

.severity-low .severity-badge {
    background: #e8f5e9;
    color: #2e7d32;
}

.severity-medium .severity-badge {
    background: #fff3e0;
    color: #f57c00;
}

.severity-high .severity-badge {
    background: #ffebee;
    color: #c62828;
}

.severity-critical .severity-badge {
    background: #dc3545;
    color: #fff;
}

.detection-card.type-crop {
    border-left: 4px solid #28a745;
}

.detection-card.type-livestock {
    border-left: 4px solid #fd7e14;
}

.detection-type-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    background: rgba(0,0,0,0.7);
    color: #fff;
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 0.75rem;
    display: flex;
    align-items: center;
    gap: 4px;
}

@media (max-width: 768px) {
    .detection-tabs {
        flex-direction: column;
    }
    
    .action-buttons {
        flex-direction: column;
    }
}
</style>

<?php include '../includes/footer.php'; ?>