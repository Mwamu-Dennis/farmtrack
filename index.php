 <?php
// Start session if needed for future user state
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FarmTrack | Smart Farm Management System</title>
    
    <!-- Meta Tags for SEO -->
    <meta name="description" content="FarmTrack - A web-based farm management system with AI integration for improved agricultural productivity and decision-making.">
    <meta name="keywords" content="farm management, agriculture, AI farming, crop tracking, livestock management, farm software">
    <meta name="author" content="FarmTrack Team">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
    
    <!-- Font Awesome 6 (Free) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Preloader -->
    <div id="preloader">
        <div class="loader"></div>
    </div>

    <!-- Navigation Bar -->
    <nav class="navbar" id="navbar">
        <div class="container nav-container">
            <div class="logo">
                <a href="index.php">
                    <i class="fas fa-leaf"></i>
                    <span>Farm<span class="track">Track</span></span>
                </a>
            </div>
            
            <div class="nav-toggle" id="navToggle">
                <i class="fas fa-bars"></i>
            </div>
            
            <ul class="nav-menu" id="navMenu">
                <li><a href="#home" class="nav-link active">Home</a></li>
                <li><a href="#features" class="nav-link">Features</a></li>
                <li><a href="#how-it-works" class="nav-link">How It Works</a></li>
                <li><a href="#ai-capabilities" class="nav-link">AI Capabilities</a></li>
                <li><a href="#testimonials" class="nav-link">Testimonials</a></li>
                <li><a href="#contact" class="nav-link">Contact</a></li>
                <li class="nav-buttons">
                    <a href="auth/login.php" class="btn btn-outline">Login</a>
                    <a href="auth/register.php" class="btn btn-primary">Get Started</a>
                </li>
            </ul>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero">
        <div class="container hero-container">
            <div class="hero-content" data-aos="fade-right" data-aos-duration="1000">
                <h1 class="hero-title">
                    Transform Your Farming with <span class="gradient-text">Smart Technology</span>
                </h1>
                <p class="hero-subtitle">
                    FarmTrack is an integrated web-based farm management system with AI-powered insights to boost productivity, reduce losses, and make data-driven decisions.
                </p>
                <div class="hero-buttons">
                    <a href="auth/register.php" class="btn btn-primary btn-large">
                        <i class="fas fa-rocket"></i> Start Free Trial
                    </a>
                    <a href="#demo" class="btn btn-outline btn-large" id="watchDemo">
                        <i class="fas fa-play"></i> Watch Demo
                    </a>
                </div>
                <div class="hero-stats">
                    <div class="stat-item">
                        <span class="stat-number">500+</span>
                        <span class="stat-label">Farmers</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number">10k+</span>
                        <span class="stat-label">Acres Managed</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number">98%</span>
                        <span class="stat-label">Satisfaction</span>
                    </div>
                </div>
            </div>
            <div class="hero-image" data-aos="fade-left" data-aos-duration="1000">
                <img src="assets/images/hero-dashboard.svg" alt="FarmTrack Dashboard" onerror="this.src='https://via.placeholder.com/600x400?text=FarmTrack+Dashboard'">
                <div class="floating-card card-1">
                    <i class="fas fa-seedling"></i>
                    <span>Crops: 12 Active</span>
                </div>
                <div class="floating-card card-2">
                    <i class="fas fa-cow"></i>
                    <span>Livestock: 45 Healthy</span>
                </div>
                <div class="floating-card card-3">
                    <i class="fas fa-chart-line"></i>
                    <span>Yield +23%</span>
                </div>
            </div>
        </div>
        <div class="hero-wave">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320">
                <path fill="#ffffff" fill-opacity="1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,154.7C960,171,1056,181,1152,170.7C1248,160,1344,128,1392,112L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
            </svg>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="features">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-subtitle">WHY CHOOSE US</span>
                <h2 class="section-title">Complete Farm Management <span class="gradient-text">Solution</span></h2>
                <p class="section-description">
                    Everything you need to manage your farm efficiently in one integrated platform
                </p>
            </div>

            <div class="features-grid">
                <!-- Crop Management -->
                <div class="feature-card" data-aos="flip-left" data-aos-delay="100">
                    <div class="feature-icon">
                        <i class="fas fa-seedling"></i>
                    </div>
                    <h3>Crop Management</h3>
                    <p>Track planting, growth, harvest cycles, and monitor field health with detailed analytics.</p>
                    <ul class="feature-list">
                        <li><i class="fas fa-check"></i> Planting schedules</li>
                        <li><i class="fas fa-check"></i> Growth tracking</li>
                        <li><i class="fas fa-check"></i> Yield predictions</li>
                    </ul>
                </div>

                <!-- Livestock Tracking -->
                <div class="feature-card" data-aos="flip-left" data-aos-delay="200">
                    <div class="feature-icon">
                        <i class="fas fa-cow"></i>
                    </div>
                    <h3>Livestock Tracking</h3>
                    <p>Monitor animal health, breeding records, vaccinations, and individual performance.</p>
                    <ul class="feature-list">
                        <li><i class="fas fa-check"></i> Health records</li>
                        <li><i class="fas fa-check"></i> Breeding management</li>
                        <li><i class="fas fa-check"></i> Vaccination alerts</li>
                    </ul>
                </div>

                <!-- Inventory Control -->
                <div class="feature-card" data-aos="flip-left" data-aos-delay="300">
                    <div class="feature-icon">
                        <i class="fas fa-boxes"></i>
                    </div>
                    <h3>Inventory Control</h3>
                    <p>Manage supplies, feed, seeds, and equipment with automated reorder alerts.</p>
                    <ul class="feature-list">
                        <li><i class="fas fa-check"></i> Stock tracking</li>
                        <li><i class="fas fa-check"></i> Low stock alerts</li>
                        <li><i class="fas fa-check"></i> Supplier management</li>
                    </ul>
                </div>

                <!-- Financial Tracking -->
                <div class="feature-card" data-aos="flip-left" data-aos-delay="400">
                    <div class="feature-icon">
                        <i class="fas fa-chart-pie"></i>
                    </div>
                    <h3>Financial Tracking</h3>
                    <p>Monitor income, expenses, and profitability with detailed financial reports.</p>
                    <ul class="feature-list">
                        <li><i class="fas fa-check"></i> Expense tracking</li>
                        <li><i class="fas fa-check"></i> Profit analysis</li>
                        <li><i class="fas fa-check"></i> Budget planning</li>
                    </ul>
                </div>

                <!-- AI Disease Detection -->
                <div class="feature-card" data-aos="flip-left" data-aos-delay="500">
                    <div class="feature-icon">
                        <i class="fas fa-robot"></i>
                    </div>
                    <h3>AI Disease Detection</h3>
                    <p>Upload photos to instantly identify crop diseases and get treatment recommendations.</p>
                    <ul class="feature-list">
                        <li><i class="fas fa-check"></i> Instant diagnosis</li>
                        <li><i class="fas fa-check"></i> Treatment plans</li>
                        <li><i class="fas fa-check"></i> Prevention tips</li>
                    </ul>
                </div>

                <!-- Weather Integration -->
                <div class="feature-card" data-aos="flip-left" data-aos-delay="600">
                    <div class="feature-icon">
                        <i class="fas fa-cloud-sun-rain"></i>
                    </div>
                    <h3>Weather Integration</h3>
                    <p>Real-time weather updates and forecasts tailored to your farm location.</p>
                    <ul class="feature-list">
                        <li><i class="fas fa-check"></i> 7-day forecast</li>
                        <li><i class="fas fa-check"></i> Planting advice</li>
                        <li><i class="fas fa-check"></i> Frost alerts</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section id="how-it-works" class="how-it-works">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-subtitle">SIMPLE PROCESS</span>
                <h2 class="section-title">How <span class="gradient-text">FarmTrack</span> Works</h2>
                <p class="section-description">
                    Get started in three simple steps and transform your farm management
                </p>
            </div>

            <div class="steps-container">
                <!-- Step 1 -->
                <div class="step-item" data-aos="fade-right">
                    <div class="step-number">1</div>
                    <div class="step-content">
                        <div class="step-icon">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <h3>Create Your Account</h3>
                        <p>Sign up for free and set up your farm profile with basic information about your operations.</p>
                    </div>
                </div>

                <!-- Step 2 -->
                <div class="step-item" data-aos="fade-right" data-aos-delay="200">
                    <div class="step-number">2</div>
                    <div class="step-content">
                        <div class="step-icon">
                            <i class="fas fa-database"></i>
                        </div>
                        <h3>Add Your Farm Data</h3>
                        <p>Input your crops, livestock, inventory, and start tracking your farm activities.</p>
                    </div>
                </div>

                <!-- Step 3 -->
                <div class="step-item" data-aos="fade-right" data-aos-delay="400">
                    <div class="step-number">3</div>
                    <div class="step-content">
                        <div class="step-icon">
                            <i class="fas fa-chart-simple"></i>
                        </div>
                        <h3>Get AI Insights</h3>
                        <p>Receive intelligent recommendations, predictions, and alerts to optimize your farm.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- AI Capabilities Showcase -->
    <section id="ai-capabilities" class="ai-capabilities">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-subtitle">AI-POWERED</span>
                <h2 class="section-title">Intelligent Features for <span class="gradient-text">Modern Farming</span></h2>
                <p class="section-description">
                    Leverage artificial intelligence to make smarter decisions
                </p>
            </div>

            <div class="ai-showcase">
                <!-- Disease Detection Card -->
                <div class="ai-card" data-aos="zoom-in" data-aos-delay="100">
                    <div class="ai-card-image">
                        <img src="assets/images/ai-disease.jpg" alt="Disease Detection" onerror="this.src='https://via.placeholder.com/300x200?text=Disease+Detection'">
                        <div class="ai-card-overlay">
                            <span class="ai-badge">NEW</span>
                        </div>
                    </div>
                    <div class="ai-card-content">
                        <h4>Crop Disease Detection</h4>
                        <p>Upload a photo of your crop and our AI identifies diseases with 95% accuracy</p>
                        <div class="ai-demo">
                            <div class="upload-area" id="demoUpload">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <span>Try it: Upload leaf image</span>
                            </div>
                            <div class="demo-result" id="demoResult" style="display: none;">
                                <i class="fas fa-check-circle"></i>
                                <span>Sample: Early Blight detected - 92% confidence</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Yield Prediction Card -->
                <div class="ai-card" data-aos="zoom-in" data-aos-delay="200">
                    <div class="ai-card-image">
                        <img src="assets/images/ai-yield.jpg" alt="Yield Prediction" onerror="this.src='https://via.placeholder.com/300x200?text=Yield+Prediction'">
                    </div>
                    <div class="ai-card-content">
                        <h4>Yield Prediction</h4>
                        <p>Predict your harvest output based on historical data and current conditions</p>
                        <div class="prediction-preview">
                            <div class="prediction-bar">
                                <span>Maize</span>
                                <div class="bar">
                                    <div class="bar-fill" style="width: 85%"></div>
                                </div>
                                <span>85%</span>
                            </div>
                            <div class="prediction-bar">
                                <span>Beans</span>
                                <div class="bar">
                                    <div class="bar-fill" style="width: 72%"></div>
                                </div>
                                <span>72%</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Weather Intelligence Card -->
                <div class="ai-card" data-aos="zoom-in" data-aos-delay="300">
                    <div class="ai-card-image">
                        <img src="assets/images/ai-weather.jpg" alt="Weather Intelligence" onerror="this.src='https://via.placeholder.com/300x200?text=Weather+AI'">
                    </div>
                    <div class="ai-card-content">
                        <h4>Weather Intelligence</h4>
                        <p>Get farming recommendations based on hyperlocal weather forecasts</p>
                        <div class="weather-mini">
                            <div class="weather-day">
                                <span>Today</span>
                                <i class="fas fa-sun"></i>
                                <span>28°C</span>
                                <small>Good for planting</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section id="testimonials" class="testimonials">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-subtitle">TESTIMONIALS</span>
                <h2 class="section-title">What Farmers <span class="gradient-text">Say About Us</span></h2>
            </div>

            <div class="testimonials-slider" id="testimonialSlider">
                <div class="testimonial-track">
                    <!-- Testimonial 1 -->
                    <div class="testimonial-card">
                        <div class="testimonial-rating">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                        <p class="testimonial-text">"FarmTrack has revolutionized how I manage my farm. The disease detection feature saved my tomato crop from a major outbreak. I can't imagine farming without it now!"</p>
                        <div class="testimonial-author">
                            <img src="assets/images/farmer1.jpg" alt="John Kamau" onerror="this.src='https://via.placeholder.com/60x60?text=JK'">
                            <div>
                                <h4>John Kamau</h4>
                                <p>Maize & Vegetable Farmer, Nakuru</p>
                            </div>
                        </div>
                    </div>

                    <!-- Testimonial 2 -->
                    <div class="testimonial-card">
                        <div class="testimonial-rating">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                        <p class="testimonial-text">"The livestock tracking feature is amazing. I can monitor all my 50 cows' health records, vaccinations, and breeding cycles from my phone. It's made my work so much easier."</p>
                        <div class="testimonial-author">
                            <img src="assets/images/farmer2.jpg" alt="Mary Wanjiku" onerror="this.src='https://via.placeholder.com/60x60?text=MW'">
                            <div>
                                <h4>Mary Wanjiku</h4>
                                <p>Dairy Farmer, Kiambu</p>
                            </div>
                        </div>
                    </div>

                    <!-- Testimonial 3 -->
                    <div class="testimonial-card">
                        <div class="testimonial-rating">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star-half-alt"></i>
                        </div>
                        <p class="testimonial-text">"The financial tracking helped me realize I was spending too much on fertilizer. Now I've optimized my inputs and increased my profit margin by 30%. Worth every penny!"</p>
                        <div class="testimonial-author">
                            <img src="assets/images/farmer3.jpg" alt="Peter Ochieng" onerror="this.src='https://via.placeholder.com/60x60?text=PO'">
                            <div>
                                <h4>Peter Ochieng</h4>
                                <p>Mixed Farm, Uasin Gishu</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="slider-controls">
                    <button class="slider-btn prev" id="prevTestimonial"><i class="fas fa-chevron-left"></i></button>
                    <div class="slider-dots" id="testimonialDots">
                        <span class="dot active"></span>
                        <span class="dot"></span>
                        <span class="dot"></span>
                    </div>
                    <button class="slider-btn next" id="nextTestimonial"><i class="fas fa-chevron-right"></i></button>
                </div>
            </div>
        </div>
    </section>

    <!-- Demo Video Modal -->
    <div id="demoModal" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <div class="video-container">
                <iframe width="100%" height="400" src="https://www.youtube.com/embed/demo" title="FarmTrack Demo" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
            </div>
        </div>
    </div>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container">
            <div class="cta-content" data-aos="zoom-in">
                <h2>Ready to Transform Your Farm?</h2>
                <p>Join hundreds of farmers already using FarmTrack to boost productivity and make smarter decisions.</p>
                <div class="cta-buttons">
                    <a href="auth/register.php" class="btn btn-primary btn-large">
                        <i class="fas fa-user-plus"></i> Create Free Account
                    </a>
                    <a href="#contact" class="btn btn-outline-light btn-large">
                        <i class="fas fa-headset"></i> Talk to Sales
                    </a>
                </div>
                <p class="cta-note"><i class="fas fa-shield-alt"></i> No credit card required • 14-day free trial</p>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="contact">
        <div class="container">
            <div class="contact-wrapper">
                <div class="contact-info" data-aos="fade-right">
                    <span class="section-subtitle">CONTACT US</span>
                    <h2>Get in <span class="gradient-text">Touch</span></h2>
                    <p>Have questions about FarmTrack? Our team is here to help you.</p>
                    
                    <div class="contact-details">
                        <div class="contact-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <div>
                                <h4>Visit Us</h4>
                                <p>Kerugoya, Kenya</p>
                            </div>
                        </div>
                        
                        <div class="contact-item">
                            <i class="fas fa-phone-alt"></i>
                            <div>
                                <h4>Call Us</h4>
                                <p>+254 799 326 356<br>+254 783 100 991</p>
                            </div>
                        </div>
                        
                        <div class="contact-item">
                            <i class="fas fa-envelope"></i>
                            <div>
                                <h4>Email Us</h4>
                                <p>info@farmtrack.com<br>support@farmtrack.com</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                
                <div class="contact-form" data-aos="fade-left">
                    <form id="contactForm">
                        <div class="form-group">
                            <input type="text" id="name" name="name" placeholder="Your Full Name" required>
                        </div>
                        <div class="form-group">
                            <input type="email" id="email" name="email" placeholder="Your Email Address" required>
                        </div>
                        <div class="form-group">
                            <input type="text" id="phone" name="phone" placeholder="Phone Number (optional)">
                        </div>
                        <div class="form-group">
                            <select id="inquiry" name="inquiry">
                                <option value="">Select Inquiry Type</option>
                                <option value="general">General Question</option>
                                <option value="sales">Sales Inquiry</option>
                                <option value="support">Technical Support</option>
                                <option value="partnership">Partnership</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <textarea id="message" name="message" rows="5" placeholder="Your Message" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block" id="submitContact">
                            <i class="fas fa-paper-plane"></i> Send Message
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Newsletter Section -->
    <section class="newsletter">
        <div class="container">
            <div class="newsletter-content">
                <h3>Subscribe to Our Newsletter</h3>
                <p>Get the latest farming tips, AI updates, and success stories</p>
                <form class="newsletter-form" id="newsletterForm">
                    <input type="email" placeholder="Enter your email address" required>
                    <button type="submit" class="btn btn-primary">Subscribe</button>
                </form>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <div class="footer-logo">
                        <i class="fas fa-leaf"></i>
                        <span>Farm<span>Track</span></span>
                    </div>
                    <p>Transforming agriculture through smart technology and AI-powered insights for sustainable farming.</p>
                </div>
                
                <div class="footer-col">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="#home">Home</a></li>
                        <li><a href="#features">Features</a></li>
                        <li><a href="#how-it-works">How It Works</a></li>
                        <li><a href="#ai-capabilities">AI Capabilities</a></li>
                        <li><a href="#testimonials">Testimonials</a></li>
                    </ul>
                </div>
                
                <div class="footer-col">
                    <h4>Resources</h4>
                    <ul>
                        <li><a href="#">Blog</a></li>
                        <li><a href="#">Farming Guides</a></li>
                        <li><a href="#">Case Studies</a></li>
                        <li><a href="#">FAQs</a></li>
                        <li><a href="#">Support Center</a></li>
                    </ul>
                </div>
                
                <div class="footer-col">
                    <h4>Legal</h4>
                    <ul>
                        <li><a href="#">Privacy Policy</a></li>
                        <li><a href="#">Terms of Service</a></li>
                        <li><a href="#">Cookie Policy</a></li>
                        <li><a href="#">Data Processing</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2026 FarmTrack. All rights reserved. Developed by Dennis Mwamu </p>
                <div class="footer-bottom-links">
                    <a href="#">Privacy</a>
                    <a href="#">Terms</a>
                    <a href="#">Cookies</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Back to Top Button -->
    <button id="backToTop" class="back-to-top">
        <i class="fas fa-arrow-up"></i>
    </button>

    <!-- Scripts -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="assets/js/main.js"></script>
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true,
            offset: 100
        });

        // Demo upload interaction
        document.getElementById('demoUpload')?.addEventListener('click', function() {
            const result = document.getElementById('demoResult');
            result.style.display = 'flex';
            result.style.animation = 'fadeIn 0.5s';
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Analyzing...</span>';
            
            setTimeout(() => {
                this.style.display = 'none';
            }, 1500);
        });

        // Newsletter form
        document.getElementById('newsletterForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            alert('Thank you for subscribing! Check your email for confirmation.');
            this.reset();
        });

        // Contact form
        document.getElementById('contactForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = document.getElementById('submitContact');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
            btn.disabled = true;
            
            setTimeout(() => {
                alert('Thank you for your message! We will respond within 24 hours.');
                btn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Message';
                btn.disabled = false;
                this.reset();
            }, 2000);
        });
    </script>
</body>
</html>
