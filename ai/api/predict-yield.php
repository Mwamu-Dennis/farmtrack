 <?php
/**
 * Yield Prediction API
 * FarmTrack - AI yield prediction endpoint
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

$data = json_decode(file_get_contents('php://input'), true);
$crop_id = $data['crop_id'] ?? 0;

if (!$crop_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Crop ID required']);
    exit();
}

// Get crop data
$stmt = $db->prepare("SELECT * FROM crops WHERE crop_id = ? AND user_id = ?");
$stmt->execute([$crop_id, $_SESSION['user_id']]);
$crop = $stmt->fetch();

if (!$crop) {
    http_response_code(404);
    echo json_encode(['error' => 'Crop not found']);
    exit();
}

$result = predictYield($_SESSION['user_id'], $crop);

// Log prediction
logAIPrediction($db, $_SESSION['user_id'], 'yield', $result, $result['confidence'], $crop);

echo json_encode([
    'success' => true,
    'result' => $result
]);
