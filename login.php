<?php
require_once "includes/connection.php";
require_once "includes/functions.php";
start_session();

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    verify_csrf($_POST['csrf_token']);

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    try {
        $stmt = $pdo->prepare("SELECT user_id, full_name, password, role FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];

            // --- NEW REDIRECT LOGIC ---
            if (isset($_SESSION['redirect_after_login'])) {
                $redirect = $_SESSION['redirect_after_login'];
                unset($_SESSION['redirect_after_login']); // Clear it so it doesn't loop
                header("Location: " . $redirect);
            } else {
                header("Location: dashboard.php");
            }
            exit();
            // --------------------------

        } else {
            set_flash('danger', 'Invalid email or password.');
            header("Location: login.php");
            exit();
        }
    } catch (PDOException $e) {
        error_log("Login Error: " . $e->getMessage());
        set_flash('danger', 'A system error occurred. Please try again.');
        header("Location: login.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — TaskFlow</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Added Cache Buster to force the new minimalist CSS -->
    <link rel="stylesheet" href="style.css?v=<?= time() ?>">
</head>

<body class="login-page">

    <!-- Back to Landing Page Link -->
    <a href="index.php" style="position: absolute; top: 30px; left: 30px; color: var(--text-muted); text-decoration: none; font-weight: 500; font-size: 0.95rem; transition: 0.2s;" onmouseover="this.style.color='var(--text-main)'" onmouseout="this.style.color='var(--text-muted)'">
        <i class="bi bi-arrow-left me-1"></i> Back to Home
    </a>

    <div class="login-card">
        <div class="login-logo">
            <!-- Updated Icon to match the rest of the app -->
            <div class="icon-wrap" style="background: var(--text-main); color: white; border-radius: 12px;"><i class="bi bi-hexagon-fill" style="color: var(--accent);"></i></div>
            <h2>TaskFlow</h2>
            <p>Sign in to your workspace</p>
        </div>

        <?php display_flash(); ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">

            <div class="input-group mb-3">
                <span class="input-group-text"><i class="bi bi-envelope-fill"></i></span>
                <input type="email" name="email" class="form-control" placeholder="admin@example.com" required>
            </div>

            <div class="input-group mb-4">
                <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>

            <button type="submit" name="login" class="btn-login">
                <i class="bi bi-box-arrow-in-right"></i> Sign In
            </button>
        </form>

        <div class="login-footer mt-4">
            &copy; <?= date('Y') ?> TaskFlow. All rights reserved.
        </div>
    </div>
</body>

</html>