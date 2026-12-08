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
        $stmt = $pdo->prepare("DELETE FROM categories WHERE category_id = ?");
        $stmt->execute([$id]);
    } catch (PDOException $e) {
        // Silently fail or log error, then redirect
    }
}

header("Location: categories.php");
exit();
