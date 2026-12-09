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
        $stmt = $pdo->prepare("SELECT user_id, full_name, password FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            header("Location: dashboard.php");
            exit();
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
    <link rel="stylesheet" href="style.css">
</head>

<body class="login-page">
    <div class="login-card">
        <div class="login-logo">
            <div class="icon-wrap"><i class="bi bi-list-task"></i></div>
            <h2>TaskFlow</h2>
            <p>Task Management System</p>
        </div>

        <?php display_flash(); ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
            <div class="input-group mb-2">
                <span class="input-group-text"><i class="bi bi-envelope-fill"></i></span>
                <input type="email" name="email" class="form-control" placeholder="admin@example.com" required>
            </div>
            <div class="input-group mb-2">
                <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>
            <button type="submit" name="login" class="btn-login"><i class="bi bi-box-arrow-in-right"></i> Sign In</button>
        </form>
        <div class="login-footer">&copy; <?= date('Y') ?> TaskFlow</div>
    </div>
</body>

</html>