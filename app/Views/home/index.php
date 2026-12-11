<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TaskFlow — Streamline Your Team's Workflow</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>css/style.css?v=<?= time() ?>">
</head>

<body>
    <nav class="landing-nav">
        <button class="mobile-toggle" id="mobileToggle"><i class="bi bi-list"></i></button>
        <a href="<?= BASE_URL ?>" class="brand-logo"><i class="bi bi-hexagon-fill"></i> TaskFlow</a>
        <div class="nav-links" id="navLinks">
            <a href="#features">Features</a>
            <a href="#about">About Us</a>
            <a href="<?= BASE_URL ?>page/support">Support</a>
        </div>
        <div class="nav-actions">
            <a href="<?= BASE_URL ?>auth" class="btn-hero btn-outline-custom" style="padding: 8px 20px; font-size: 0.9rem;">Log In</a>
        </div>
    </nav>

    <section class="hero">
        <div class="mb-4">
            <span style="background: var(--accent-light); color: var(--accent); padding: 6px 16px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; text-transform: uppercase; letter-spacing: 1px;">Welcome to TaskFlow</span>
        </div>
        <h1>Manage your projects <br>with <span>absolute clarity.</span></h1>
        <p>TaskFlow is the minimalist workspace designed to help your team organize projects, track tasks, and hit deadlines without the clutter.</p>
        <div class="d-flex justify-content-center gap-3 mt-4 flex-wrap">
            <a href="<?= BASE_URL ?>auth" class="btn-hero btn-primary-custom">Get Started Now <i class="bi bi-arrow-right"></i></a>
            <a href="#features" class="btn-hero btn-outline-custom">Explore Features</a>
        </div>
    </section>

    <section class="features-section" id="features">
        <div class="container text-center mb-5">
            <h2 style="font-weight: 700; font-size: 2.2rem;">Everything you need to stay focused</h2>
            <p class="text-muted mt-2">No complex setups. Just pure, efficient task management.</p>
        </div>
        <div class="row g-4">
            <!-- Feature cards (Same as before) -->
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
    </section>

    <section class="about-section" id="about">
        <h2 style="font-weight: 700; font-size: 2rem; margin-bottom: 20px;">Built for modern, focused teams.</h2>
        <p class="text-muted" style="max-width: 600px; margin: 0 auto 30px auto; font-size: 1.1rem;">TaskFlow was designed with one goal in mind: to remove the noise from project management.</p>
        <a href="<?= BASE_URL ?>auth" class="btn-hero btn-primary-custom">Join TaskFlow Today</a>
    </section>

    <footer class="landing-footer">
        <p class="mb-2">&copy; <?= date('Y') ?> TaskFlow. All rights reserved.</p>
        <div>
            <a href="<?= BASE_URL ?>page/privacy">Privacy Policy</a> •
            <a href="<?= BASE_URL ?>page/terms">Terms of Service</a> •
            <a href="<?= BASE_URL ?>page/support">Support</a>
        </div>
    </footer>
    <script>
        document.getElementById("mobileToggle").addEventListener("click", function() {
            document.getElementById("navLinks").classList.toggle("active");
        });
    </script>
</body>

</html>