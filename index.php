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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-body: #f8f7f5;
            --text-main: #1a1a1a;
            --text-muted: #737373;
            --accent: #c2a578;
            --accent-light: #f4efe8;
            --border: #e8e6e1;
        }

        /* SMOOTH SCROLLING MAGIC */
        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-main);
            overflow-x: hidden;
        }

        /* STICKY NAVBAR */
        .landing-nav {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            padding: 16px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;

            /* Glassmorphism effect */
            background: rgba(248, 247, 245, 0.85);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border);
            z-index: 1000;
        }

        .brand-logo {
            font-size: 1.4rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--text-main);
        }

        .brand-logo i {
            color: var(--accent);
            font-size: 1.6rem;
        }

        /* NAV LINKS */
        .nav-links {
            display: flex;
            gap: 32px;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--text-muted);
            font-weight: 500;
            font-size: 0.95rem;
            transition: color 0.2s;
        }

        .nav-links a:hover {
            color: var(--accent);
        }

        /* Hero Section */
        .hero {
            padding: 160px 20px 80px 20px;
            /* Extra top padding for fixed navbar */
            text-align: center;
            max-width: 900px;
            margin: 0 auto;
        }

        .hero h1 {
            font-size: 3.5rem;
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 24px;
            letter-spacing: -1px;
        }

        .hero h1 span {
            color: var(--accent);
        }

        .hero p {
            font-size: 1.2rem;
            color: var(--text-muted);
            margin-bottom: 40px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        /* Buttons */
        .btn-hero {
            padding: 14px 32px;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 12px;
            text-decoration: none;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary-custom {
            background-color: var(--text-main);
            color: white;
            border: 2px solid var(--text-main);
        }

        .btn-primary-custom:hover {
            background-color: #333;
            color: white;
            transform: translateY(-2px);
        }

        .btn-outline-custom {
            background-color: transparent;
            color: var(--text-main);
            border: 2px solid var(--border);
        }

        .btn-outline-custom:hover {
            border-color: var(--text-main);
            background: white;
            transform: translateY(-2px);
        }

        /* Features Section */
        .features-section {
            padding: 80px 20px;
            background: white;
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);

            /* Prevents navbar from covering the section title when scrolled to */
            scroll-margin-top: 80px;
        }

        .feature-card {
            background: var(--bg-body);
            padding: 32px;
            border-radius: 16px;
            height: 100%;
            border: 1px solid transparent;
            transition: 0.3s;
        }

        .feature-card:hover {
            border-color: var(--accent-light);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
            transform: translateY(-5px);
        }

        .feature-icon {
            width: 50px;
            height: 50px;
            background: var(--accent-light);
            color: var(--accent);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 20px;
        }

        .feature-card h4 {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .feature-card p {
            color: var(--text-muted);
            font-size: 0.95rem;
            line-height: 1.6;
        }

        /* About / CTA Section */
        .about-section {
            padding: 100px 20px;
            text-align: center;

            /* Prevents navbar from covering the section title when scrolled to */
            scroll-margin-top: 80px;
        }

        /* Footer */
        .landing-footer {
            padding: 40px;
            text-align: center;
            color: var(--text-muted);
            font-size: 0.9rem;
            background: white;
            border-top: 1px solid var(--border);
        }

        .landing-footer a {
            color: var(--text-muted);
            text-decoration: none;
            margin: 0 10px;
            transition: color 0.2s;
        }

        .landing-footer a:hover {
            color: var(--accent);
        }
    </style>
</head>

<body>

    <!-- STICKY NAVBAR -->
    <nav class="landing-nav">
        <a href="index.php" class="brand-logo">
            <i class="bi bi-hexagon-fill"></i> TaskFlow
        </a>

        <!-- NAVIGATION LINKS -->
        <div class="nav-links d-none d-md-flex">
            <a href="#features">Features</a>
            <a href="#about">About Us</a>
            <a href="support.php">Support</a>
        </div>

        <div>
            <?php if ($is_logged_in): ?>
                <a href="dashboard.php" class="btn-hero btn-primary-custom" style="padding: 8px 20px; font-size: 0.9rem;">Go to Dashboard <i class="bi bi-arrow-right"></i></a>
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
                <!-- This button now smoothly scrolls to the features section! -->
                <a href="#features" class="btn-hero btn-outline-custom">Explore Features</a>
            <?php endif; ?>
        </div>
    </section>

    <!-- FEATURES SECTION (Target for "Features" link) -->
    <section class="features-section" id="features">
        <div class="container">
            <div class="text-center mb-5">
                <h2 style="font-weight: 700; font-size: 2.2rem;">Everything you need to stay focused</h2>
                <p class="text-muted mt-2">No complex setups. Just pure, efficient task management.</p>
            </div>

            <div class="row g-4">
                <!-- Feature 1 -->
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="bi bi-folder2"></i></div>
                        <h4>Project Organization</h4>
                        <p>Group your work into distinct projects. Keep everything neatly separated and accessible in one click.</p>
                    </div>
                </div>
                <!-- Feature 2 -->
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="bi bi-check2-square"></i></div>
                        <h4>Task Tracking</h4>
                        <p>Create, assign, and prioritize tasks. Set due dates and update statuses to keep the momentum going.</p>
                    </div>
                </div>
                <!-- Feature 3 -->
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

    <!-- ABOUT / CTA SECTION (Target for "About Us" link) -->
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
</body>

</html>