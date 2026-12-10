<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Login — TaskFlow</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>css/style.css">
</head>

<body class="login-page">
    <div class="login-card">
        <div class="login-logo">
            <div class="icon-wrap"><i class="bi bi-hexagon-fill" style="color: var(--accent);"></i></div>
            <h2>TaskFlow</h2>
            <p>Sign in to your workspace</p>
        </div>

        <?php if (isset($_SESSION['flash'])): ?>
            <div class='alert alert-<?= $_SESSION['flash']['type'] ?>'><?= $_SESSION['flash']['message'] ?></div>
            <?php unset($_SESSION['flash']); ?>
        <?php endif; ?>

        <form method="POST" action="<?= BASE_URL ?>auth/login">
            <div class="input-group mb-3">
                <span class="input-group-text"><i class="bi bi-envelope-fill"></i></span>
                <input type="email" name="email" class="form-control" placeholder="admin@taskflow.com" required>
            </div>
            <div class="input-group mb-4">
                <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn-login">Sign In</button>
        </form>
    </div>
</body>

</html>