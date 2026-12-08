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
        // PDO Prepare and Execute
        $stmt = $pdo->prepare("DELETE FROM projects WHERE project_id = ?");
        $res = $stmt->execute([$id]);
        
        if (!$res) {
            // log error
        }
    } catch (PDOException $e) {
        // Optional: Log the error or die($e->getMessage());
        // Since the original code just silently failed and redirected, we'll do the same.
    }
}
header("Location: projects.php");
exit();
?>