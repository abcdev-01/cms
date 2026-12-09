<?php
// Start session so we can check if the user is already logged in
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$is_logged_in = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TaskFlow — Streamline Your Team's Workflow</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- MASTER CSS FILE WITH CACHE BUSTER -->
    <link rel="stylesheet" href="style.css?v=<?= time() ?>">
</head>

<body>

    <!-- STICKY NAVBAR -->
    <nav class="landing-nav">
        <!-- Mobile Hamburger Icon (Will be on the far LEFT on mobile) -->
        <button class="mobile-toggle" id="mobileToggle">
            <i class="bi bi-list"></i>
        </button>

        <!-- Logo (Will be perfectly CENTERED on mobile) -->
        <a href="index.php" class="brand-logo">
            <i class="bi bi-hexagon-fill"></i> TaskFlow
        </a>

        <!-- Navigation Links -->
        <div class="nav-links" id="navLinks">
            <a href="#features">Features</a>
            <a href="#about">About Us</a>
            <a href="support.php">Support</a>
        </div>

        <!-- Action Button (Will be on the far RIGHT) -->
        <div class="nav-actions">
            <?php if ($is_logged_in): ?>
                <a href="dashboard.php" class="btn-hero btn-primary-custom" style="padding: 8px 20px; font-size: 0.9rem;">Dashboard <i class="bi bi-arrow-right"></i></a>
            <?php else: ?>
                <a href="login.php" class="btn-hero btn-outline-custom" style="padding: 8px 20px; font-size: 0.9rem;">Log In</a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- HERO SECTION -->
    <section class="hero">
        <div class="mb-4">
            <span style="background: var(--accent-light); color: var(--accent); padding: 6px 16px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; text-transform: uppercase; letter-spacing: 1px;">
                Welcome to TaskFlow
            </span>
        </div>
        <h1>Manage your projects <br>with <span>absolute clarity.</span></h1>
        <p>TaskFlow is the minimalist workspace designed to help your team organize projects, track tasks, and hit deadlines without the clutter.</p>

        <div class="d-flex justify-content-center gap-3 mt-4 flex-wrap">
            <?php if ($is_logged_in): ?>
                <a href="dashboard.php" class="btn-hero btn-primary-custom">Open Dashboard <i class="bi bi-grid-1x2-fill"></i></a>
            <?php else: ?>
                <a href="login.php" class="btn-hero btn-primary-custom">Get Started Now <i class="bi bi-arrow-right"></i></a>
                <a href="#features" class="btn-hero btn-outline-custom">Explore Features</a>
            <?php endif; ?>
        </div>
    </section>

    <!-- FEATURES SECTION -->
    <section class="features-section" id="features">
        <div class="container">
            <div class="text-center mb-5">
                <h2 style="font-weight: 700; font-size: 2.2rem;">Everything you need to stay focused</h2>
                <p class="text-muted mt-2">No complex setups. Just pure, efficient task management.</p>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="bi bi-folder2"></i></div>
                        <h4>Project Organization</h4>
                        <p>Group your work into distinct projects. Keep everything neatly separated and accessible in one click.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="bi bi-check2-square"></i></div>
                        <h4>Task Tracking</h4>
                        <p>Create, assign, and prioritize tasks. Set due dates and update statuses to keep the momentum going.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="bi bi-bar-chart"></i></div>
                        <h4>Progress Insights</h4>
                        <p>Track your progress history and get instant visual feedback on completion rates directly from the dashboard.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ABOUT / CTA SECTION -->
    <section class="about-section" id="about">
        <h2 style="font-weight: 700; font-size: 2rem; margin-bottom: 20px;">Built for modern, focused teams.</h2>
        <p class="text-muted" style="max-width: 600px; margin: 0 auto 30px auto; font-size: 1.1rem;">
            TaskFlow was designed with one goal in mind: to remove the noise from project management. We believe you should spend less time managing your tools, and more time getting actual work done.
        </p>
        <a href="login.php" class="btn-hero btn-primary-custom">Join TaskFlow Today</a>
    </section>

    <!-- FOOTER -->
    <footer class="landing-footer">
        <p class="mb-2">&copy; <?= date('Y') ?> TaskFlow. All rights reserved.</p>
        <div>
            <a href="privacy.php">Privacy Policy</a> •
            <a href="terms.php">Terms of Service</a> •
            <a href="support.php">Support</a>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Mobile Menu Script -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const mobileToggle = document.getElementById("mobileToggle");
            const navLinks = document.getElementById("navLinks");

            if (mobileToggle && navLinks) {
                mobileToggle.addEventListener("click", function() {
                    navLinks.classList.toggle("active");
                });
            }
        });
    </script>
</body>

</html>