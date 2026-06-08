<?php
/**
 * Footer Template
 * FarmTrack - Footer that only shows on landing pages
 */

// Start session if not started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
?>

<!-- Main Content End -->
<?php if (!$is_logged_in): ?>
</main>
<?php endif; ?>

<!-- Footer - Only for non-logged in users (landing pages) -->
<?php if (!$is_logged_in): ?>
<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-col">
                <div class="footer-logo">
                    <i class="fas fa-leaf"></i>
                    <span>Farm<span>Track</span></span>
                </div>
                <p>Transforming agriculture through smart technology and AI-powered insights for sustainable farming.</p>
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>
            
            <div class="footer-col">
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="<?php echo APP_URL; ?>/index.php">Home</a></li>
                    <li><a href="<?php echo APP_URL; ?>/about.php">About Us</a></li>
                    <li><a href="<?php echo APP_URL; ?>/pricing.php">Pricing</a></li>
                    <li><a href="<?php echo APP_URL; ?>/contact.php">Contact</a></li>
                </ul>
            </div>
            
            <div class="footer-col">
                <h4>Resources</h4>
                <ul>
                    <li><a href="#">Blog</a></li>
                    <li><a href="#">Farming Guides</a></li>
                    <li><a href="#">FAQs</a></li>
                    <li><a href="#">Support</a></li>
                </ul>
            </div>
            
            <div class="footer-col">
                <h4>Contact Info</h4>
                <ul class="contact-info">
                    <li><i class="fas fa-map-marker-alt"></i> Kirinyaga University, Kenya</li>
                    <li><i class="fas fa-phone"></i> +254 700 000 000</li>
                    <li><i class="fas fa-envelope"></i> info@farmtrack.com</li>
                </ul>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> FarmTrack. All rights reserved. Developed by Dennis Mwamu, Michael Kanyotu, Valeska Kirima & John Ndiritu</p>
        </div>
    </div>
</footer>
<?php endif; ?>

<!-- Back to Top Button - Shows on all pages -->
<button id="backToTop" class="back-to-top">
    <i class="fas fa-arrow-up"></i>
</button>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- AOS Animation - Only for non-logged in users -->
<?php if (!$is_logged_in): ?>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<?php endif; ?>

<!-- Main JavaScript -->
<script src="<?php echo APP_URL; ?>/assets/js/main.js"></script>

<!-- Dashboard JavaScript - Only for logged in users -->
<?php if ($is_logged_in): ?>
<script src="<?php echo APP_URL; ?>/assets/js/dashboard.js"></script>
<script src="<?php echo APP_URL; ?>/assets/js/charts.js"></script>
<script src="<?php echo APP_URL; ?>/assets/js/dashboard_toggle_fix.js"></script>

<script>
(function () {
    // Close Bootstrap dropdowns on outside click and navigation.
    // Fixes issue where Settings/Notifications dropdown remains open after navigating.
    function closeAllDropdowns() {
        // Bootstrap 5: Dropdown instances are attached to elements; safest is to hide menus via class.
        document.querySelectorAll('.dropdown-menu.show').forEach(function (menu) {
            menu.classList.remove('show');
        });
    }

    document.addEventListener('click', function (e) {
        var toggleEl = e.target && e.target.closest ? e.target.closest('[data-bs-toggle="dropdown"]') : null;
        if (!toggleEl) {
            closeAllDropdowns();
        }
    }, true);

    // Close on navigation clicks (links/buttons that will load another page)
    document.addEventListener('click', function (e) {
        var link = e.target && e.target.closest ? e.target.closest('a, button') : null;
        if (!link) return;

        // If it's a dropdown toggle, let it manage itself.
        var toggle = link.closest && link.closest('[data-bs-toggle="dropdown"]');
        if (toggle) return;

        // Close dropdowns before navigation.
        closeAllDropdowns();
    }, true);
})();
</script>
<?php endif; ?>

<?php if (isset($additionalScripts)): ?>
    <?php foreach ($additionalScripts as $script): ?>
        <script src="<?php echo APP_URL; ?>/assets/js/<?php echo $script; ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>

<script>
    // Initialize AOS only on landing pages
    <?php if (!$is_logged_in): ?>
        // AOS Animate on scroll
    AOS.init({
        duration: 800,
        once: true,
        offset: 100
    });
    <?php endif; ?>
</script>

</body>
</html>