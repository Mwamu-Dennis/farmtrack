<?php
/**
 * Core Functions File
 * FarmTrack - Complete Helper Functions
 */

// =====================================================
// SESSION & AUTHENTICATION FUNCTIONS
// =====================================================

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user data
 * @param mixed $db
 * @return array|false
 */
function getCurrentUser($db) {
    if (!isLoggedIn()) {
        return false;
    }
    
    // If $db is null, try to get global connection
    if ($db === null) {
        global $db;
    }
    
    // If $db is still null, try to create new connection
    if ($db === null) {
        try {
            require_once __DIR__ . '/../config/database.php';
            $database = new Database();
            $db = $database->connect();
        } catch (Exception $e) {
            error_log("getCurrentUser: Cannot create database connection: " . $e->getMessage());
            return false;
        }
    }
    
    // If $db is a Database object (not PDO), get the connection
    if (is_object($db) && !($db instanceof PDO) && method_exists($db, 'connect')) {
        $db = $db->connect();
    }
    
    // Now $db should be a PDO object
    if (!($db instanceof PDO)) {
        error_log("getCurrentUser: Still not a PDO object after all attempts");
        return false;
    }
    
    try {
        $stmt = $db->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error getting current user: " . $e->getMessage());
        return false;
    }
}

// =====================================================
// CSRF PROTECTION FUNCTIONS
// =====================================================

/**
 * Generate CSRF token
 * @return string
 */
function generateCSRFToken() {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * Verify CSRF token
 * @param string $token
 * @return bool
 */
function verifyCSRFToken($token) {
    if (empty($_SESSION[CSRF_TOKEN_NAME]) || $token !== $_SESSION[CSRF_TOKEN_NAME]) {
        return false;
    }
    return true;
}

// =====================================================
// INPUT SANITIZATION FUNCTIONS
// =====================================================

/**
 * Sanitize input data
 * @param string $data
 * @return string
 */
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validate password strength
 * @param string $password
 * @return array
 */
function validatePassword($password) {
    $errors = [];
    
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long";
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter";
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter";
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number";
    }
    
    return $errors;
}

// =====================================================
// REDIRECT & MESSAGE FUNCTIONS
// =====================================================

/**
 * Redirect to a page
 * @param string $url
 */
function redirect($url) {
    header("Location: " . APP_URL . $url);
    exit();
}

/**
 * Display flash message
 * @param string $name
 * @param string $message
 * @param string $class
 */
function flash($name = '', $message = '', $class = 'success') {
    if (!empty($name)) {
        if (!empty($message) && empty($_SESSION[$name])) {
            $_SESSION[$name] = $message;
            $_SESSION[$name . '_class'] = $class;
        } elseif (empty($message) && !empty($_SESSION[$name])) {
            $class = !empty($_SESSION[$name . '_class']) ? $_SESSION[$name . '_class'] : 'success';
            echo '<div class="alert alert-' . $class . ' alert-dismissible fade show" role="alert">';
            echo $_SESSION[$name];
            echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
            echo '</div>';
            unset($_SESSION[$name]);
            unset($_SESSION[$name . '_class']);
        }
    }
}

// =====================================================
// FORMATTING FUNCTIONS
// =====================================================

/**
 * Format date
 * @param string $date
 * @param string $format
 * @return string
 */
function formatDate($date, $format = 'd M, Y') {
    if (empty($date)) return '';
    $timestamp = strtotime($date);
    return date($format, $timestamp);
}

/**
 * Format currency
 * @param float $amount
 * @param string $currency
 * @return string
 */
function formatCurrency($amount, $currency = 'KES') {
    if ($amount === null || $amount === '') {
        $amount = 0;
    }
    if ($currency == 'KES') {
        return 'KSh ' . number_format((float)$amount, 2);
    }
    return $currency . ' ' . number_format((float)$amount, 2);
}

/**
 * Format number with thousand separators
 * @param float $number
 * @param int $decimals
 * @return string
 */
function formatNumber($number, $decimals = 0) {
    if ($number === null || $number === '') {
        return '0';
    }
    return number_format((float)$number, $decimals);
}

/**
 * Get time ago string
 * @param string $datetime
 * @return string
 */
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 2592000) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date('M j, Y', $time);
    }
}

/**
 * Calculate age from birth date
 * @param string $birthDate
 * @return string
 */
function calculateAge($birthDate) {
    if (empty($birthDate)) return 'N/A';
    
    $birth = new DateTime($birthDate);
    $now = new DateTime();
    $diff = $birth->diff($now);
    
    if ($diff->y > 0) {
        return $diff->y . ' year' . ($diff->y > 1 ? 's' : '');
    } elseif ($diff->m > 0) {
        return $diff->m . ' month' . ($diff->m > 1 ? 's' : '');
    } else {
        return $diff->d . ' day' . ($diff->d > 1 ? 's' : '');
    }
}

// =====================================================
// ACTIVITY LOGGING FUNCTIONS
// =====================================================

/**
 * Log user activity
 * @param PDO $db Database connection
 * @param int $userId User ID
 * @param string $action Action type
 * @param string $description Description of activity
 * @return bool
 */
function logActivity($db, $userId, $action, $description) {
    // If user ID is 0 or null, don't log
    if (!$userId) {
        return false;
    }
    
    try {
        // Check if table exists
        $stmt = $db->query("SHOW TABLES LIKE 'activity_logs'");
        if ($stmt->rowCount() == 0) {
            // Table doesn't exist, create it
            createActivityLogsTable($db);
        }
        
        // Get IP address and user agent
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        // Insert into activity_logs table
        $stmt = $db->prepare("
            INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        
        return $stmt->execute([$userId, $action, $description, $ip_address, $user_agent]);
    } catch (PDOException $e) {
        // Log error but don't crash the application
        error_log("Failed to log activity: " . $e->getMessage());
        return false;
    }
}

/**
 * Create activity_logs table if it doesn't exist
 * @param PDO $db
 */
function createActivityLogsTable($db) {
    try {
        $sql = "CREATE TABLE IF NOT EXISTS activity_logs (
            log_id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT,
            action VARCHAR(100) NOT NULL,
            description TEXT,
            ip_address VARCHAR(45),
            user_agent TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
        )";
        $db->exec($sql);
    } catch (PDOException $e) {
        error_log("Failed to create activity_logs table: " . $e->getMessage());
    }
}

// =====================================================
// FILE UPLOAD FUNCTIONS
// =====================================================

/**
 * Upload file
 * @param array $file
 * @param string $targetDir
 * @return string|false
 */
function uploadFile($file, $targetDir) {
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    
    // Validate file size (5MB max)
    if ($file['size'] > 5 * 1024 * 1024) {
        return false;
    }
    
    // Validate file extension
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        return false;
    }
    
    // Generate unique filename
    $filename = uniqid() . '_' . time() . '.' . $ext;
    $targetPath = $targetDir . $filename;
    
    // Create directory if not exists
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return $filename;
    }
    
    return false;
}

/**
 * Generate random string
 * @param int $length
 * @return string
 */
function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

// =====================================================
// EMAIL FUNCTIONS
// =====================================================

/**
 * Send email
 * @param string $to
 * @param string $subject
 * @param string $message
 * @return bool
 */
function sendEmail($to, $subject, $message) {
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= 'From: ' . APP_NAME . ' <noreply@' . $_SERVER['HTTP_HOST'] . '>' . "\r\n";
    $headers .= 'Reply-To: support@' . $_SERVER['HTTP_HOST'] . "\r\n";
    $headers .= 'X-Mailer: PHP/' . phpversion();
    
    // For local development (XAMPP), mail() might not work
    // You can use this for testing - it will log emails instead of sending
    if ($_SERVER['SERVER_NAME'] == 'localhost' || $_SERVER['SERVER_NAME'] == '127.0.0.1') {
        // Log email to file for local testing
        $logFile = APP_ROOT . '/logs/email.log';
        $logDir = dirname($logFile);
        
        if (!file_exists($logDir)) {
            mkdir($logDir, 0777, true);
        }
        
        $logMessage = "[" . date('Y-m-d H:i:s') . "] TO: $to | SUBJECT: $subject | MESSAGE: " . strip_tags($message) . PHP_EOL;
        file_put_contents($logFile, $logMessage, FILE_APPEND);
        
        // For local testing, always return true
        return true;
    }
    
    // For production server
    return mail($to, $subject, $message, $headers);
}

// =====================================================
// DATABASE UTILITY FUNCTIONS
// =====================================================

/**
 * Check if table exists
 * @param PDO $db
 * @param string $tableName
 * @return bool
 */
function tableExists($db, $tableName) {
    try {
        $result = $db->query("SHOW TABLES LIKE '$tableName'");
        return $result->rowCount() > 0;
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Get pagination data
 * @param PDO $db
 * @param string $table
 * @param int $page
 * @param int $perPage
 * @param string $where
 * @param array $params
 * @return array
 */
function getPaginationData($db, $table, $page = 1, $perPage = 10, $where = '', $params = []) {
    $offset = ($page - 1) * $perPage;
    
    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM " . $table;
    if (!empty($where)) {
        $countQuery .= " WHERE " . $where;
    }
    
    $stmt = $db->prepare($countQuery);
    $stmt->execute($params);
    $total = $stmt->fetch()['total'];
    
    // Get total pages
    $totalPages = ceil($total / $perPage);
    
    return [
        'total' => $total,
        'perPage' => $perPage,
        'currentPage' => $page,
        'totalPages' => $totalPages,
        'offset' => $offset,
        'hasPrevious' => $page > 1,
        'hasNext' => $page < $totalPages,
        'previousPage' => $page - 1,
        'nextPage' => $page + 1
    ];
}

// =====================================================
// NOTIFICATION FUNCTIONS
// =====================================================

/**
 * Send a notification to a user
 * @param PDO $db Database connection
 * @param int $user_id User ID
 * @param string $title Notification title
 * @param string $message Notification message
 * @param string $type Notification type (success, warning, alert, info)
 * @param string $link Optional link to redirect when clicked
 * @return bool Success or failure
 */
function sendNotification($db, $user_id, $title, $message, $type = 'info', $link = '') {
    try {
        // Check if notifications table exists
        $stmt = $db->query("SHOW TABLES LIKE 'notifications'");
        if ($stmt->rowCount() == 0) {
            // Create notifications table if it doesn't exist
            createNotificationsTable($db);
        }
        
        $stmt = $db->prepare("
            INSERT INTO notifications (user_id, title, message, type, link, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        return $stmt->execute([$user_id, $title, $message, $type, $link]);
    } catch (PDOException $e) {
        error_log("Failed to send notification: " . $e->getMessage());
        return false;
    }
}

/**
 * Create notifications table if it doesn't exist
 * @param PDO $db
 */
function createNotificationsTable($db) {
    try {
        $sql = "CREATE TABLE IF NOT EXISTS notifications (
            notification_id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            title VARCHAR(200) NOT NULL,
            message TEXT NOT NULL,
            type ENUM('info', 'success', 'warning', 'alert') DEFAULT 'info',
            is_read BOOLEAN DEFAULT FALSE,
            link VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
        )";
        $db->exec($sql);
        
        // Add index for better performance
        $db->exec("CREATE INDEX idx_notifications_user_read ON notifications(user_id, is_read)");
    } catch (PDOException $e) {
        error_log("Failed to create notifications table: " . $e->getMessage());
    }
}

/**
 * Get unread notification count
 * @param PDO $db Database connection
 * @param int $user_id User ID
 * @return int
 */
function getUnreadNotificationCount($db, $user_id) {
    try {
        $stmt = $db->prepare("
            SELECT COUNT(*) as count 
            FROM notifications 
            WHERE user_id = ? AND is_read = 0
        ");
        $stmt->execute([$user_id]);
        $result = $stmt->fetch();
        return $result ? (int)$result['count'] : 0;
    } catch (PDOException $e) {
        error_log("Failed to get unread notification count: " . $e->getMessage());
        return 0;
    }
}

/**
 * Mark notification as read
 * @param PDO $db Database connection
 * @param int $notification_id Notification ID
 * @param int $user_id User ID
 * @return bool
 */
function markNotificationAsRead($db, $notification_id, $user_id) {
    try {
        $stmt = $db->prepare("
            UPDATE notifications 
            SET is_read = 1 
            WHERE notification_id = ? AND user_id = ?
        ");
        return $stmt->execute([$notification_id, $user_id]);
    } catch (PDOException $e) {
        error_log("Failed to mark notification as read: " . $e->getMessage());
        return false;
    }
}

/**
 * Mark all notifications as read for a user
 * @param PDO $db Database connection
 * @param int $user_id User ID
 * @return bool
 */
function markAllNotificationsAsRead($db, $user_id) {
    try {
        $stmt = $db->prepare("
            UPDATE notifications 
            SET is_read = 1 
            WHERE user_id = ? AND is_read = 0
        ");
        return $stmt->execute([$user_id]);
    } catch (PDOException $e) {
        error_log("Failed to mark all notifications as read: " . $e->getMessage());
        return false;
    }
}

// =====================================================
// FINANCIAL TRANSACTION FUNCTIONS
// =====================================================

/**
 * Create a financial transaction automatically
 * @param PDO $db Database connection
 * @param int $user_id User ID
 * @param string $type 'expense' or 'income'
 * @param string $category Transaction category
 * @param float $amount Amount
 * @param string $date Transaction date
 * @param string $description Description
 * @param string $payment_method Payment method
 * @param int|null $linked_id ID of linked item (crop, livestock, inventory)
 * @param string $linked_type Type of linked item (crop, livestock, inventory)
 * @return bool Success or failure
 */
function createAutoTransaction($db, $user_id, $type, $category, $amount, $date, $description, $payment_method = 'cash', $linked_id = null, $linked_type = null) {
    try {
        // Check if financial_transactions table exists
        $stmt = $db->query("SHOW TABLES LIKE 'financial_transactions'");
        if ($stmt->rowCount() == 0) {
            error_log("Financial transactions table does not exist");
            return false;
        }
        
        // Build the query based on linked type
        if ($linked_type == 'livestock') {
            $stmt = $db->prepare("
                INSERT INTO financial_transactions (
                    user_id, transaction_type, category, amount, 
                    transaction_date, payment_method, description, 
                    linked_livestock_id, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            return $stmt->execute([$user_id, $type, $category, $amount, $date, $payment_method, $description, $linked_id]);
        } 
        elseif ($linked_type == 'inventory') {
            $stmt = $db->prepare("
                INSERT INTO financial_transactions (
                    user_id, transaction_type, category, amount, 
                    transaction_date, payment_method, description, 
                    linked_inventory_id, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            return $stmt->execute([$user_id, $type, $category, $amount, $date, $payment_method, $description, $linked_id]);
        }
        elseif ($linked_type == 'crop') {
            $stmt = $db->prepare("
                INSERT INTO financial_transactions (
                    user_id, transaction_type, category, amount, 
                    transaction_date, payment_method, description, 
                    linked_crop_id, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            return $stmt->execute([$user_id, $type, $category, $amount, $date, $payment_method, $description, $linked_id]);
        }
        else {
            // No linked item
            $stmt = $db->prepare("
                INSERT INTO financial_transactions (
                    user_id, transaction_type, category, amount, 
                    transaction_date, payment_method, description, 
                    created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            return $stmt->execute([$user_id, $type, $category, $amount, $date, $payment_method, $description]);
        }
    } catch (PDOException $e) {
        error_log("Failed to create auto transaction: " . $e->getMessage());
        return false;
    }
}

/**
 * Get financial summary for a user
 * @param PDO $db Database connection
 * @param int $user_id User ID
 * @param string $period 'month', 'year', 'all'
 * @return array
 */
function getFinancialSummary($db, $user_id, $period = 'month') {
    $summary = [
        'total_income' => 0,
        'total_expenses' => 0,
        'net_profit' => 0,
        'transaction_count' => 0
    ];
    
    try {
        // Set date range based on period
        $date_condition = "";
        if ($period == 'month') {
            $date_condition = "AND transaction_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        } elseif ($period == 'year') {
            $date_condition = "AND transaction_date >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
        }
        
        // Get totals
        $stmt = $db->prepare("
            SELECT 
                COALESCE(SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END), 0) as total_income,
                COALESCE(SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END), 0) as total_expenses,
                COUNT(*) as transaction_count
            FROM financial_transactions 
            WHERE user_id = ? $date_condition
        ");
        $stmt->execute([$user_id]);
        $result = $stmt->fetch();
        
        $summary['total_income'] = $result['total_income'];
        $summary['total_expenses'] = $result['total_expenses'];
        $summary['net_profit'] = $result['total_income'] - $result['total_expenses'];
        $summary['transaction_count'] = $result['transaction_count'];
        
    } catch (PDOException $e) {
        error_log("Failed to get financial summary: " . $e->getMessage());
    }
    
    return $summary;
}

// =====================================================
// SECURITY QUESTIONS FUNCTIONS
// =====================================================

/**
 * Set security questions for a user
 * @param PDO $db Database connection
 * @param int $user_id User ID
 * @param string $question1 First question
 * @param string $answer1 First answer
 * @param string $question2 Second question
 * @param string $answer2 Second answer
 * @return bool
 */
function setSecurityQuestions($db, $user_id, $question1, $answer1, $question2, $answer2) {
    try {
        // Hash answers
        $hashed1 = password_hash(strtolower(trim($answer1)), PASSWORD_DEFAULT);
        $hashed2 = password_hash(strtolower(trim($answer2)), PASSWORD_DEFAULT);
        
        $stmt = $db->prepare("
            UPDATE users 
            SET security_question_1 = ?, security_answer_1 = ?,
                security_question_2 = ?, security_answer_2 = ?
            WHERE user_id = ?
        ");
        
        return $stmt->execute([$question1, $hashed1, $question2, $hashed2, $user_id]);
    } catch (PDOException $e) {
        error_log("Failed to set security questions: " . $e->getMessage());
        return false;
    }
}

/**
 * Verify security answers
 * @param PDO $db Database connection
 * @param int $user_id User ID
 * @param string $answer1 First answer
 * @param string $answer2 Second answer
 * @return bool
 */
function verifySecurityAnswers($db, $user_id, $answer1, $answer2) {
    try {
        $stmt = $db->prepare("
            SELECT security_answer_1, security_answer_2 
            FROM users 
            WHERE user_id = ?
        ");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return false;
        }
        
        return (password_verify(strtolower(trim($answer1)), $user['security_answer_1']) &&
                password_verify(strtolower(trim($answer2)), $user['security_answer_2']));
    } catch (PDOException $e) {
        error_log("Failed to verify security answers: " . $e->getMessage());
        return false;
    }
}

// =====================================================
// AI FUNCTIONS (Simplified versions)
// =====================================================

/**
 * Send low stock notification
 * @param PDO $db Database connection
 * @param int $user_id User ID
 * @param string $item_name Item name
 * @param float $quantity Current quantity
 * @param string $unit Unit of measurement
 * @return bool
 */
function sendLowStockNotification($db, $user_id, $item_name, $quantity, $unit) {
    $title = "⚠️ Low Stock Alert";
    $message = "{$item_name} is low on stock. Current quantity: {$quantity} {$unit}";
    $link = APP_URL . "/inventory/index.php?stock_status=low";
    
    return sendNotification($db, $user_id, $title, $message, 'warning', $link);
}

/**
 * Send task due notification
 * @param PDO $db Database connection
 * @param int $user_id User ID
 * @param string $task_title Task title
 * @param string $due_date Due date
 * @param int $task_id Task ID
 * @return bool
 */
function sendTaskDueNotification($db, $user_id, $task_title, $due_date, $task_id) {
    $title = "📋 Task Due Soon";
    $message = "Task '{$task_title}' is due on " . date('d M Y', strtotime($due_date));
    $link = APP_URL . "/tasks/edit.php?id={$task_id}";
    
    return sendNotification($db, $user_id, $title, $message, 'info', $link);
}

/**
 * Send disease detection notification
 * @param PDO $db Database connection
 * @param int $user_id User ID
 * @param string $disease_name Detected disease
 * @param string $type Crop or Livestock
 * @param int $detection_id Detection ID
 * @return bool
 */
function sendDiseaseNotification($db, $user_id, $disease_name, $type, $detection_id) {
    $title = "🔬 Disease Detected";
    $message = ucfirst($type) . " disease detected: {$disease_name}. Check recommendations.";
    $link = APP_URL . "/ai/view-detection.php?id={$detection_id}";
    
    return sendNotification($db, $user_id, $title, $message, 'alert', $link);
}

/**
 * Send purchase notification
 * @param PDO $db Database connection
 * @param int $user_id User ID
 * @param string $item_type Type of item (livestock, seeds, etc.)
 * @param string $item_name Item name
 * @param float $amount Total amount
 * @return bool
 */
function sendPurchaseNotification($db, $user_id, $item_type, $item_name, $amount) {
    $title = "💰 Purchase Recorded";
    $message = "{$item_type}: {$item_name} purchased for " . formatCurrency($amount);
    $link = APP_URL . "/finance/index.php";
    
    return sendNotification($db, $user_id, $title, $message, 'success', $link);
}

?>