<?php
/**
 * Registration Page
 * FarmTrack - User Registration with Modern Styling
 */

session_start();

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: ../dashboard/index.php");
    exit();
}

$pageTitle = "Create Account - FarmTrack";
$error = '';
$success = '';

// Include database connection
require_once '../config/config.php';

// Common farm types
$farmTypes = ['Dairy', 'Crops', 'Mixed', 'Poultry', 'Livestock', 'Organic'];

// Process registration form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid request token";
    } else {
        // Get and sanitize inputs
        $full_name = sanitize($_POST['full_name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $farm_name = sanitize($_POST['farm_name'] ?? '');
        $farm_location = sanitize($_POST['farm_location'] ?? '');
        $farm_type = sanitize($_POST['farm_type'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $terms = isset($_POST['terms']);
        
        // Validate inputs
        $errors = [];
        
        if (empty($full_name)) {
            $errors[] = "Full name is required";
        }
        
        if (empty($email)) {
            $errors[] = "Email is required";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email format";
        }
        
        if (empty($password)) {
            $errors[] = "Password is required";
        } else {
            $passwordErrors = validatePassword($password);
            $errors = array_merge($errors, $passwordErrors);
        }
        
        if ($password !== $confirm_password) {
            $errors[] = "Passwords do not match";
        }
        
        if (!$terms) {
            $errors[] = "You must agree to the terms and conditions";
        }
        
        // Check if email already exists
        if (empty($errors)) {
            $stmt = $db->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = "Email already registered. Please login instead.";
            }
        }
        
        // If no errors, create user
        if (empty($errors)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $db->prepare("
                INSERT INTO users (full_name, email, phone, farm_name, farm_location, password, role, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, 'farmer', NOW())
            ");
            
            if ($stmt->execute([$full_name, $email, $phone, $farm_name, $farm_location, $hashed_password])) {
                $user_id = $db->lastInsertId();
                
                // Log registration
                if (function_exists('logActivity')) {
                    logActivity($db, $user_id, 'register', "New user registered: $email");
                }
                
                // Auto login
                $_SESSION['user_id'] = $user_id;
                $_SESSION['user_name'] = $full_name;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_role'] = 'farmer';
                $_SESSION['logged_in'] = true;
                
                $_SESSION['success'] = "Welcome to FarmTrack! Your account has been created successfully.";
                
                                // Check if onboarding page exists
                if (file_exists('../dashboard/onboarding.php')) {
                    header("Location: ../dashboard/onboarding.php");
                } else {
                    header("Location: ../dashboard/index.php");
                }
                exit();
            } else {
                $error = "Registration failed. Please try again.";
            }
        } else {
            $error = implode("<br>", $errors);
        }
    }
}

// Generate CSRF token
$csrf_token = generateCSRFToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }

        /* Main Container - FIXED SIZE */
        .auth-container {
            max-width: 1000px;
            width: 100%;
            background: #fff;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            display: flex;
            flex-wrap: wrap;
        }

        /* Left Panel - Branding (40%) */
        .brand-panel {
            flex: 0 0 38%;
            background: linear-gradient(145deg, #2E7D32 0%, #1B5E20 100%);
            padding: 35px 25px;
            display: flex;
            flex-direction: column;
            position: relative;
        }

        .brand-logo {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 30px;
        }

        .brand-logo i {
            font-size: 2rem;
            color: #fff;
        }

        .brand-logo span {
            font-size: 1.6rem;
            font-weight: 700;
            color: #fff;
        }

        .brand-logo span span {
            color: #FFC107;
        }

        .brand-title {
            font-size: 1.6rem;
            font-weight: 700;
            color: #fff;
            line-height: 1.3;
            margin-bottom: 15px;
        }

        .brand-description {
            font-size: 0.9rem;
            color: rgba(255,255,255,0.9);
            margin-bottom: 25px;
            line-height: 1.5;
        }

        .feature-list {
            list-style: none;
            margin-bottom: 25px;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
            color: #fff;
            font-size: 0.85rem;
        }

        .feature-icon {
            width: 28px;
            height: 28px;
            background: rgba(255,255,255,0.2);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
        }

        .testimonial {
            background: rgba(255,255,255,0.1);
            border-radius: 12px;
            padding: 15px;
            margin-top: auto;
        }

        .testimonial-text {
            color: #fff;
            font-style: italic;
            font-size: 0.8rem;
            margin-bottom: 10px;
            line-height: 1.4;
        }

        .testimonial-author {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .author-avatar {
            width: 35px;
            height: 35px;
            background: #FFC107;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.9rem;
            color: #1B5E20;
        }

        .author-info h4 {
            color: #fff;
            font-size: 0.85rem;
            margin-bottom: 2px;
        }

        .author-info p {
            color: rgba(255,255,255,0.7);
            font-size: 0.7rem;
        }

        /* Right Panel - Form (62%) */
        .form-panel {
            flex: 0 0 62%;
            background: #fff;
            padding: 30px 35px;
            max-height: 85vh;
            overflow-y: auto;
        }

        .form-panel::-webkit-scrollbar {
            width: 6px;
        }

        .form-panel::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 3px;
        }

        .form-panel::-webkit-scrollbar-thumb {
            background: #2E7D32;
            border-radius: 3px;
        }

        .form-header {
            text-align: center;
            margin-bottom: 25px;
        }

        .form-header h2 {
            font-size: 1.6rem;
            color: #333;
            margin-bottom: 5px;
        }

        .form-header p {
            color: #666;
            font-size: 0.85rem;
        }

        /* Progress Steps - Compact */
        .progress-steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 25px;
            position: relative;
            max-width: 80%;
            margin-left: auto;
            margin-right: auto;
        }

        .progress-steps::before {
            content: '';
            position: absolute;
            top: 12px;
            left: 0;
            right: 0;
            height: 2px;
            background: #e0e0e0;
            z-index: 1;
        }

        .step {
            position: relative;
            z-index: 2;
            background: #fff;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            border: 2px solid #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.75rem;
            color: #999;
        }

        .step.active {
            border-color: #2E7D32;
            background: #2E7D32;
            color: #fff;
        }

        .step.completed {
            border-color: #28a745;
            background: #28a745;
            color: #fff;
        }

        .step-label {
            position: absolute;
            top: 32px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 0.65rem;
            color: #666;
            white-space: nowrap;
        }

        /* Form Sections */
        .form-section {
            display: none;
        }

        .form-section.active {
            display: block;
        }

        .section-title {
            font-size: 1rem;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 8px;
            border-bottom: 2px solid #f0f0f0;
        }

        .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
        }

        .form-group {
            flex: 1;
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            color: #555;
            font-weight: 500;
            font-size: 0.8rem;
        }

        .form-group label i {
            color: #2E7D32;
            margin-right: 5px;
            font-size: 0.75rem;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            font-size: 0.8rem;
        }

        .input-wrapper input,
        .input-wrapper select,
        .input-wrapper textarea {
            width: 100%;
            padding: 10px 12px 10px 35px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            font-size: 0.85rem;
            transition: all 0.3s;
        }

        .input-wrapper textarea {
            padding: 10px 12px;
            min-height: 60px;
            resize: vertical;
        }

        .input-wrapper input:focus,
        .input-wrapper select:focus,
        .input-wrapper textarea:focus {
            outline: none;
            border-color: #2E7D32;
            box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
        }

        .input-wrapper input:focus + i {
            color: #2E7D32;
        }

        /* Password Strength */
        .password-strength {
            margin-top: 8px;
        }

        .strength-bars {
            display: flex;
            gap: 4px;
            margin-bottom: 4px;
        }

        .strength-bar {
            height: 4px;
            flex: 1;
            background: #e0e0e0;
            border-radius: 2px;
        }

        .strength-text {
            font-size: 0.7rem;
            color: #666;
        }

        .password-match {
            font-size: 0.7rem;
            margin-top: 5px;
        }

        .match-success {
            color: #28a745;
        }

        .match-error {
            color: #dc3545;
        }

        /* Terms Checkbox */
        .terms-group {
            margin: 20px 0;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            color: #555;
            font-size: 0.8rem;
        }

        .checkbox-label input[type="checkbox"] {
            width: 14px;
            height: 14px;
            cursor: pointer;
        }

        .checkbox-label a {
            color: #2E7D32;
            text-decoration: none;
        }

        /* Buttons */
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #2E7D32 0%, #1B5E20 100%);
            color: #fff;
            width: 100%;
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(46,125,50,0.3);
        }

        .btn-outline {
            background: transparent;
            border: 1px solid #2E7D32;
            color: #2E7D32;
        }

        .btn-outline:hover {
            background: #2E7D32;
            color: #fff;
        }

        .navigation-buttons {
            display: flex;
            gap: 12px;
            margin-top: 20px;
        }

        .navigation-buttons .btn {
            flex: 1;
        }

        /* Alerts */
        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.8rem;
        }

        .alert-error {
            background: #ffebee;
            color: #c62828;
            border-left: 3px solid #c62828;
        }

        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border-left: 3px solid #2e7d32;
        }

        .form-footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #f0f0f0;
            font-size: 0.8rem;
        }

        .form-footer a {
            color: #2E7D32;
            text-decoration: none;
            font-weight: 600;
        }

        /* Responsive */
        @media (max-width: 850px) {
            .auth-container {
                flex-direction: column;
                max-width: 500px;
            }
            
            .brand-panel {
                flex: 0 0 auto;
                padding: 25px;
            }
            
            .form-panel {
                flex: 0 0 auto;
                padding: 25px;
                max-height: 60vh;
            }
            
            .progress-steps {
                max-width: 90%;
            }
        }

        @media (max-width: 480px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .navigation-buttons {
                flex-direction: column;
            }
            
            .step-label {
                font-size: 0.55rem;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <!-- Left Brand Panel -->
        <div class="brand-panel">
            <div class="brand-logo">
                <i class="fas fa-leaf"></i>
                <span>Farm<span>Track</span></span>
            </div>
            
            <div class="brand-content">
                <h1 class="brand-title">Start Your Farming Journey!</h1>
                <p class="brand-description">Join farmers using smart technology to boost productivity.</p>
                
                <ul class="feature-list">
                    <li class="feature-item">
                        <div class="feature-icon"><i class="fas fa-check"></i></div>
                        <div class="feature-text">Track crops, livestock & inventory</div>
                    </li>
                    <li class="feature-item">
                        <div class="feature-icon"><i class="fas fa-check"></i></div>
                        <div class="feature-text">AI-powered disease detection</div>
                    </li>
                    <li class="feature-item">
                        <div class="feature-icon"><i class="fas fa-check"></i></div>
                        <div class="feature-text">Real-time weather intelligence</div>
                    </li>
                    <li class="feature-item">
                        <div class="feature-icon"><i class="fas fa-check"></i></div>
                        <div class="feature-text">Financial tracking & analysis</div>
                    </li>
                </ul>
                
                <div class="testimonial">
                    <p class="testimonial-text">"FarmTrack revolutionized my farm management. Disease detection saved my crops multiple times!"</p>
                    <div class="testimonial-author">
                        <div class="author-avatar">JK</div>
                        <div class="author-info">
                            <h4>John Kamau</h4>
                            <p>Mixed Farmer, Nakuru</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right Form Panel -->
        <div class="form-panel">
            <div class="form-header">
                <h2>Create Account</h2>
                <p>Join FarmTrack and transform your farming experience.</p>
            
            </div>
            
            <!-- Progress Steps -->
            <div class="progress-steps">
                <div class="step active" id="step1">
                    1
                    <span class="step-label">Account</span>
                </div>
                <div class="step" id="step2">
                    2
                    <span class="step-label">Farm Info</span>
                </div>
                <div class="step" id="step3">
                    3
                    <span class="step-label">Security</span>
                </div>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <div><?php echo $error; ?></div>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" id="registerForm">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <!-- Step 1: Account Information -->
                <div class="form-section active" id="section1">
                    <h3 class="section-title"><i class="fas fa-user"></i> Account Information</h3>
                    
                    <div class="form-group">
                        <label for="full_name"><i class="fas fa-user"></i> Full Name *</label>
                        <div class="input-wrapper">
                            <i class="fas fa-user"></i>
                            <input type="text" id="full_name" name="full_name" 
                                   value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>" 
                                   required placeholder="John Doe">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="email"><i class="fas fa-envelope"></i> Email Address *</label>
                        <div class="input-wrapper">
                            <i class="fas fa-envelope"></i>
                            <input type="email" id="email" name="email" 
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                                   required placeholder="farmer@example.com">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone"><i class="fas fa-phone"></i> Phone Number</label>
                        <div class="input-wrapper">
                            <i class="fas fa-phone"></i>
                            <input type="tel" id="phone" name="phone" 
                                   value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" 
                                   placeholder="+254 700 000 000">
                        </div>
                    </div>
                    
                    <div class="navigation-buttons">
                        <button type="button" class="btn btn-primary" onclick="nextStep(2)">
                            Next Step <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Step 2: Farm Information -->
                <div class="form-section" id="section2">
                    <h3 class="section-title"><i class="fas fa-tractor"></i> Farm Information</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="farm_name"><i class="fas fa-tractor"></i> Farm Name</label>
                            <div class="input-wrapper">
                                <i class="fas fa-tractor"></i>
                                <input type="text" id="farm_name" name="farm_name" 
                                       value="<?php echo isset($_POST['farm_name']) ? htmlspecialchars($_POST['farm_name']) : ''; ?>" 
                                       placeholder="Green Acres Farm">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="farm_type"><i class="fas fa-leaf"></i> Farm Type</label>
                            <div class="input-wrapper">
                                <i class="fas fa-leaf"></i>
                                <select id="farm_type" name="farm_type">
                                    <option value="">Select farm type</option>
                                    <?php foreach ($farmTypes as $type): ?>
                                        <option value="<?php echo strtolower($type); ?>" <?php echo (isset($_POST['farm_type']) && $_POST['farm_type'] == strtolower($type)) ? 'selected' : ''; ?>>
                                            <?php echo $type; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="farm_location"><i class="fas fa-map-marker-alt"></i> Farm Location</label>
                        <div class="input-wrapper">
                            <i class="fas fa-map-marker-alt"></i>
                            <input type="text" id="farm_location" name="farm_location" 
                                   value="<?php echo isset($_POST['farm_location']) ? htmlspecialchars($_POST['farm_location']) : ''; ?>" 
                                   placeholder="e.g., Nakuru, Kenya">
                        </div>
                    </div>
                    
                    <div class="navigation-buttons">
                        <button type="button" class="btn btn-outline" onclick="prevStep(1)">
                            <i class="fas fa-arrow-left"></i> Back
                        </button>
                        <button type="button" class="btn btn-primary" onclick="nextStep(3)">
                            Next Step <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Step 3: Security -->
                <div class="form-section" id="section3">
                    <h3 class="section-title"><i class="fas fa-lock"></i> Security</h3>
                    
                    <div class="form-group">
                        <label for="password"><i class="fas fa-lock"></i> Password *</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" id="password" name="password" required
                                   placeholder="Create a strong password" onkeyup="checkPasswordStrength()">
                        </div>
                        <div class="password-strength">
                            <div class="strength-bars">
                                <div class="strength-bar" id="bar1"></div>
                                <div class="strength-bar" id="bar2"></div>
                                <div class="strength-bar" id="bar3"></div>
                                <div class="strength-bar" id="bar4"></div>
                            </div>
                            <span class="strength-text" id="strengthText">Enter password</span>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password"><i class="fas fa-check-circle"></i> Confirm Password *</label>
                        <div class="input-wrapper">
                            <i class="fas fa-check-circle"></i>
                            <input type="password" id="confirm_password" name="confirm_password" required
                                   placeholder="Re-enter your password" onkeyup="checkPasswordMatch()">
                        </div>
                        <div class="password-match" id="matchMessage"></div>
                    </div>
                    
                    <div class="terms-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="terms" required>
                            <span>I agree to the <a href="#" target="_blank">Terms of Service</a> and <a href="#" target="_blank">Privacy Policy</a> *</span>
                        </label>
                    </div>
                    
                    <div class="navigation-buttons">
                        <button type="button" class="btn btn-outline" onclick="prevStep(2)">
                            <i class="fas fa-arrow-left"></i> Back
                        </button>
                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            <i class="fas fa-user-plus"></i> Create Account
                        </button>
                    </div>
                </div>
            </form>
            
            <div class="form-footer">
                Already have an account? <a href="login.php">Sign in here</a>
            </div>
        </div>
    </div>

    <script>
        let currentStep = 1;
        const totalSteps = 3;

        function nextStep(step) {
            if (currentStep === 1) {
                if (!validateStep1()) return;
            } else if (currentStep === 2) {
                if (!validateStep2()) return;
            }
            
            document.getElementById(`section${currentStep}`).classList.remove('active');
            document.getElementById(`section${step}`).classList.add('active');
            
            document.getElementById(`step${currentStep}`).classList.remove('active');
            document.getElementById(`step${step}`).classList.add('active');
            
            if (step > currentStep) {
                document.getElementById(`step${currentStep}`).classList.add('completed');
            }
            
            currentStep = step;
            document.querySelector('.form-panel').scrollTop = 0;
        }

        function prevStep(step) {
            document.getElementById(`section${currentStep}`).classList.remove('active');
            document.getElementById(`section${step}`).classList.add('active');
            
            document.getElementById(`step${currentStep}`).classList.remove('active');
            document.getElementById(`step${step}`).classList.add('active');
            
            currentStep = step;
            document.querySelector('.form-panel').scrollTop = 0;
        }

        function validateStep1() {
            const fullName = document.getElementById('full_name').value;
            const email = document.getElementById('email').value;
            
            if (!fullName) { showNotification('Please enter your full name', 'error'); return false; }
            if (!email) { showNotification('Please enter your email address', 'error'); return false; }
            if (!isValidEmail(email)) { showNotification('Please enter a valid email address', 'error'); return false; }
            return true;
        }

        function validateStep2() { return true; }

        function isValidEmail(email) {
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
        }

        function checkPasswordStrength() {
            const password = document.getElementById('password').value;
            const bars = document.querySelectorAll('.strength-bar');
            const strengthText = document.getElementById('strengthText');
            
            let strength = 0;
            if (password.length >= 8) strength++;
            if (password.match(/[a-z]/)) strength++;
            if (password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            
            bars.forEach(bar => bar.style.background = '#e0e0e0');
            
            for (let i = 0; i < strength; i++) {
                bars[i].style.background = strength <= 2 ? '#dc3545' : (strength === 3 ? '#ffc107' : '#28a745');
            }
            
            const labels = ['Very Weak', 'Weak', 'Medium', 'Strong', 'Very Strong'];
            strengthText.textContent = labels[strength];
            strengthText.style.color = strength <= 1 ? '#dc3545' : (strength <= 2 ? '#ffc107' : '#28a745');
        }

        function checkPasswordMatch() {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            const message = document.getElementById('matchMessage');
            
            if (confirm) {
                if (password === confirm) {
                    message.innerHTML = '<i class="fas fa-check-circle"></i> Passwords match';
                    message.className = 'password-match match-success';
                } else {
                    message.innerHTML = '<i class="fas fa-exclamation-circle"></i> Passwords do not match';
                    message.className = 'password-match match-error';
                }
            } else {
                message.innerHTML = '';
            }
        }

        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `alert alert-${type}`;
            notification.innerHTML = `<i class="fas fa-${type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i><div>${message}</div>`;
            notification.style.cssText = `position:fixed;top:20px;right:20px;background:${type === 'error' ? '#ffebee' : '#e3f2fd'};color:${type === 'error' ? '#c62828' : '#1976d2'};padding:12px 16px;border-radius:8px;z-index:9999;animation:slideIn 0.3s ease;border-left:3px solid ${type === 'error' ? '#c62828' : '#1976d2'}`;
            document.body.appendChild(notification);
            setTimeout(() => notification.remove(), 3000);
        }

        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            const terms = document.querySelector('input[name="terms"]').checked;
            
            if (password !== confirm) { e.preventDefault(); showNotification('Passwords do not match!', 'error'); return; }
            if (!terms) { e.preventDefault(); showNotification('You must agree to the terms', 'error'); return; }
            
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating...';
            submitBtn.disabled = true;
        });
    </script>
</body>
</html>