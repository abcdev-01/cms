<?php
session_start();
include("includes/connection.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && isset($_POST['csrf_token'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("CSRF validation failed.");
    }
    $id = (int) $_POST['id'];

    try {
        // Prepared statement to prevent SQL injection
        $stmt = $pdo->prepare("DELETE FROM tasks WHERE task_id = ?");
        $stmt->execute([$id]);
    } catch (PDOException $e) {
        // Optional: Log the error if needed. 
        // We let it fail silently here to match the original behavior, then redirect.
    }
}

header("Location: tasks.php");
exit();
?>