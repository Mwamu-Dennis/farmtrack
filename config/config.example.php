<?php 
/** 
 * Configuration Template - Copy to config.php and update values 
 */ 
 
// Database Settings 
define('DB_HOST', 'localhost'); 
define('DB_NAME', 'farmtrack_db'); 
define('DB_USER', 'root'); 
define('DB_PASS', ''); 
 
// Application Settings 
define('APP_NAME', 'FarmTrack'); 
define('APP_URL', 'http://localhost/farmtrack'); 
define('APP_ROOT', dirname(__DIR__)); 
 
// API Keys 
define('WEATHER_API_KEY', 'YOUR_OPENWEATHERMAP_API_KEY'); 
 
// Timezone 
date_default_timezone_set('Africa/Nairobi'); 
?> 
