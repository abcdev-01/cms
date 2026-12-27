<?php

/** @var string $csrf_token */
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — TaskFlow</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>css/style.css?v=<?= time() ?>">
</head>

<body class="login-page">

    <a href="<?= BASE_URL ?>" style="position: absolute; top: 30px; left: 30px; color: var(--text-muted); text-decoration: none; font-weight: 500; font-size: 0.95rem; transition: 0.2s;" onmouseover="this.style.color='var(--text-main)'" onmouseout="this.style.color='var(--text-muted)'">
        <i class="bi bi-arrow-left me-1"></i> Back to Home
    </a>

    <div class="login-card">
        <div class="login-logo">
            <div class="icon-wrap" style="background: var(--text-main); color: white; border-radius: 12px; display: flex; align-items: center; justify-content: center; width: 56px; height: 56px; margin: 0 auto 16px auto;">
                <i class="bi bi-hexagon-fill" style="color: var(--accent); font-size: 1.6rem;"></i>
            </div>
            <h2>TaskFlow</h2>
            <p>Sign in to your workspace</p>
        </div>

        <?php if (isset($_SESSION['flash'])): ?>
            <div class='alert alert-<?= $_SESSION['flash']['type'] ?> alert-dismissible fade show' role='alert'>
                <?= $_SESSION['flash']['message'] ?>
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
            </div>
            <?php unset($_SESSION['flash']); ?>
        <?php endif; ?>

        <form method="POST" action="<?= BASE_URL ?>auth/login">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

            <div class="input-group mb-3">
                <span class="input-group-text"><i class="bi bi-envelope-fill"></i></span>
                <input type="email" name="email" class="form-control" placeholder="admin@taskflow.com" required>
            </div>

            <div class="input-group mb-4">
                <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn-login">
                <i class="bi bi-box-arrow-in-right"></i> Sign In
            </button>
        </form>

        <div class="text-center mt-3">
            <a href="<?= BASE_URL ?>auth/forgot" style="color: var(--text-muted); font-size: 0.85rem; text-decoration: none;" onmouseover="this.style.color='var(--accent)'" onmouseout="this.style.color='var(--text-muted)'">
                <i class="bi bi-key me-1"></i> Forgot your password?
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>