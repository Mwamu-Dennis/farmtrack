 <?php
/**
 * Disease Prediction API
 * FarmTrack - AI disease detection endpoint
 */

header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

require_once '../../config/config.php';
require_once '../config/ai_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

if (!isset($_FILES['image'])) {
    http_response_code(400);
    echo json_encode(['error' => 'No image provided']);
    exit();
}

// Process image
$upload_dir = APP_ROOT . '/assets/uploads/disease_detection/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
$filename = 'api_' . time() . '_' . uniqid() . '.' . $ext;
$upload_path = $upload_dir . $filename;

if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
    $result = detectDisease($upload_path);
    
    // Save to database
    $crop_id = isset($_POST['crop_id']) ? (int)$_POST['crop_id'] : null;
    $detection_id = saveDiseaseDetection($db, $_SESSION['user_id'], $crop_id, $filename, $result);
    
    // Log prediction
    logAIPrediction($db, $_SESSION['user_id'], 'disease', $result, $result['confidence'], [
        'image' => $filename,
        'crop_id' => $crop_id
    ]);
    
    echo json_encode([
        'success' => true,
        'detection_id' => $detection_id,
        'result' => $result,
        'image_url' => '../assets/uploads/disease_detection/' . $filename
    ]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to upload image']);
}
