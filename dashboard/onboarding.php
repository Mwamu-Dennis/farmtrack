<?php
/**
 * Onboarding Page
 * FarmTrack - Welcome new users and guide them through setup
 */

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$pageTitle = "Welcome to FarmTrack";

// Include configuration
require_once '../config/config.php';

// Get current user
$currentUser = getCurrentUser($db);

include '../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-main">

        
        <div class="dashboard-content">
            <div class="onboarding-container">
                <div class="welcome-header">
                    <div class="success-checkmark">
                        <div class="check-icon">
                            <span class="icon-line line-tip"></span>
                            <span class="icon-line line-long"></span>
                        </div>
                    </div>
                    <h1>Welcome to FarmTrack, <?php echo htmlspecialchars($currentUser['full_name']); ?>! 🎉</h1>
                    <p>Your farm management journey starts here. Let's get you set up in just a few steps.</p>
                </div>

                <div class="onboarding-steps">
                    <div class="step-card">
                        <div class="step-number">1</div>
                        <div class="step-content">
                            <h3>Add Your First Crop</h3>
                            <p>Start tracking your crops, planting dates, and expected harvests.</p>
                            <a href="../crops/add.php" class="btn btn-primary">
                                <i class="fas fa-seedling"></i> Add Crop
                            </a>
                        </div>
                    </div>

                    <div class="step-card">
                        <div class="step-number">2</div>
                        <div class="step-content">
                            <h3>Add Livestock</h3>
                            <p>Register your animals and start tracking their health.</p>
                            <a href="../livestock/add.php" class="btn btn-primary">
                                <i class="fas fa-cow"></i> Add Animal
                            </a>
                        </div>
                    </div>

                    <div class="step-card">
                        <div class="step-number">3</div>
                        <div class="step-content">
                            <h3>Set Up Inventory</h3>
                            <p>Track your supplies, seeds, and farm equipment.</p>
                            <a href="../inventory/add.php" class="btn btn-primary">
                                <i class="fas fa-box"></i> Add Item
                            </a>
                        </div>
                    </div>

                    <div class="step-card">
                        <div class="step-number">4</div>
                        <div class="step-content">
                            <h3>Explore AI Features</h3>
                            <p>Try our AI-powered disease detection and weather intelligence.</p>
                            <a href="../ai/disease-detection.php" class="btn btn-primary">
                                <i class="fas fa-robot"></i> Explore AI
                            </a>
                        </div>
                    </div>
                </div>

                <div class="skip-onboarding">
                    <p>Not ready to set up now?</p>
                    <a href="../dashboard/index.php" class="btn btn-outline">
                        Go to Dashboard <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.onboarding-container {
    max-width: 1000px;
    margin: 0 auto;
    padding: 40px 20px;
}

.welcome-header {
    text-align: center;
    margin-bottom: 50px;
}

.success-checkmark {
    width: 100px;
    height: 100px;
    margin: 0 auto 30px;
}

.check-icon {
    width: 100px;
    height: 100px;
    position: relative;
    border-radius: 50%;
    box-sizing: content-box;
    border: 4px solid #4CAF50;
    animation: scale 0.5s ease-in-out;
}

.check-icon .icon-line {
    height: 5px;
    background-color: #4CAF50;
    display: block;
    border-radius: 2px;
    position: absolute;
    z-index: 10;
}

.check-icon .icon-line.line-tip {
    top: 56px;
    left: 20px;
    width: 30px;
    transform: rotate(45deg);
    animation: icon-tip 0.75s;
}

.check-icon .icon-line.line-long {
    top: 48px;
    right: 16px;
    width: 55px;
    transform: rotate(-45deg);
    animation: icon-long 0.75s;
}

@keyframes scale {
    0% { transform: scale(0); opacity: 0; }
    50% { transform: scale(1.2); }
    100% { transform: scale(1); opacity: 1; }
}

@keyframes icon-tip {
    0% { width: 0; left: 1px; top: 29px; }
    54% { width: 0; left: 1px; top: 29px; }
    70% { width: 50px; left: -8px; top: 47px; }
    84% { width: 17px; left: 26px; top: 58px; }
    100% { width: 30px; left: 20px; top: 56px; }
}

@keyframes icon-long {
    0% { width: 0; right: 56px; top: 64px; }
    65% { width: 0; right: 56px; top: 64px; }
    84% { width: 65px; right: 0px; top: 45px; }
    100% { width: 55px; right: 16px; top: 48px; }
}

.welcome-header h1 {
    font-size: 2.2rem;
    color: #333;
    margin-bottom: 15px;
    animation: fadeInUp 0.5s ease;
}

.welcome-header p {
    font-size: 1.1rem;
    color: #666;
    animation: fadeInUp 0.5s ease 0.2s both;
}

.onboarding-steps {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 25px;
    margin-bottom: 40px;
}

.step-card {
    background: #fff;
    border-radius: 15px;
    padding: 30px 20px;
    text-align: center;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    position: relative;
    transition: transform 0.3s;
    animation: fadeInUp 0.5s ease;
    animation-fill-mode: both;
}

.step-card:nth-child(1) { animation-delay: 0.1s; }
.step-card:nth-child(2) { animation-delay: 0.2s; }
.step-card:nth-child(3) { animation-delay: 0.3s; }
.step-card:nth-child(4) { animation-delay: 0.4s; }

.step-card:hover {
    transform: translateY(-10px);
}

.step-number {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #2E7D32 0%, #1B5E20 100%);
    color: #fff;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    font-weight: 700;
    margin: 0 auto 20px;
    box-shadow: 0 5px 15px rgba(46,125,50,0.3);
}

.step-content h3 {
    margin-bottom: 10px;
    color: #333;
}

.step-content p {
    color: #666;
    margin-bottom: 20px;
    font-size: 0.95rem;
}

.skip-onboarding {
    text-align: center;
    padding: 30px;
    background: #f8f9fa;
    border-radius: 12px;
    animation: fadeInUp 0.5s ease 0.5s both;
}

.skip-onboarding p {
    color: #666;
    margin-bottom: 15px;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@media (max-width: 768px) {
    .welcome-header h1 {
        font-size: 1.8rem;
    }
    
    .onboarding-steps {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include '../includes/footer.php'; ?>