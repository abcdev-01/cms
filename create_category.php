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

    // Prepared statement to prevent SQL injection
    pg_prepare($conn, "del_cat", "DELETE FROM categories WHERE category_id = $1");
    pg_execute($conn, "del_cat", array($id));
}

header("Location: categories.php");
exit();                                                        
?>