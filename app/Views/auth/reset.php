<?php

/**
 * @var string $token
 * @var bool $tokenValid
 * @var string $csrf_token
 */
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password — TaskFlow</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>css/style.css?v=<?= time() ?>">
</head>

<body class="login-page">

    <a href="<?= BASE_URL ?>auth" style="position: absolute; top: 30px; left: 30px; color: var(--text-muted); text-decoration: none; font-weight: 500; font-size: 0.95rem; transition: 0.2s;" onmouseover="this.style.color='var(--text-main)'" onmouseout="this.style.color='var(--text-muted)'">
        <i class="bi bi-arrow-left me-1"></i> Back to Login
    </a>

    <div class="login-card">
        <div class="login-logo">
            <div class="icon-wrap" style="background: var(--text-main); color: white; border-radius: 12px; display: flex; align-items: center; justify-content: center; width: 56px; height: 56px; margin: 0 auto 16px auto;">
                <i class="bi bi-shield-lock-fill" style="color: var(--accent); font-size: 1.6rem;"></i>
            </div>
            <h2>Reset Password</h2>
            <p>Enter your new password below</p>
        </div>

        <?php if (isset($_SESSION['flash'])): ?>
            <div class='alert alert-<?= $_SESSION['flash']['type'] ?> alert-dismissible fade show' role='alert'>
                <?= $_SESSION['flash']['message'] ?>
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
            </div>
            <?php unset($_SESSION['flash']); ?>
        <?php endif; ?>

        <?php if (!$tokenValid): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <strong>Invalid or expired link.</strong>
                <p style="margin: 8px 0 0 0; font-size: 0.85rem;">
                    Reset links expire after 1 hour. Please request a new one.
                </p>
            </div>
            <a href="<?= BASE_URL ?>auth/forgot" class="btn-login" style="text-decoration: none; display: block; text-align: center;">
                <i class="bi bi-envelope"></i> Request New Link
            </a>
        <?php else: ?>
            <form method="POST" action="<?= BASE_URL ?>auth/reset">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

                <div class="input-group mb-3">
                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                    <input type="password" name="password" class="form-control" placeholder="New password" required minlength="6" autofocus>
                </div>

                <div class="input-group mb-4">
                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                    <input type="password" name="confirm_password" class="form-control" placeholder="Confirm new password" required minlength="6">
                </div>

                <button type="submit" class="btn-login">
                    <i class="bi bi-check-circle"></i> Reset Password
                </button>
            </form>

            <div class="text-center mt-3" style="color: var(--text-muted); font-size: 0.8rem;">
                Password must be at least 6 characters
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>