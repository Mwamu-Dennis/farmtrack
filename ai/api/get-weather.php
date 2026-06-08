 <?php
/**
 * Weather API
 * FarmTrack - Get weather data for location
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

$location = isset($_GET['location']) ? sanitize($_GET['location']) : 'Nairobi';

$weather = getWeatherData($location);

echo json_encode([
    'success' => true,
    'location' => $location,
    'current' => $weather['current'],
    'forecast' => $weather['forecast'],
    'cached' => $weather['cached'] ?? false
]);
