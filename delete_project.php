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
    $res = pg_prepare($conn, "del_proj", "DELETE FROM projects WHERE project_id = $1");
    $res = pg_execute($conn, "del_proj", array($id));
    if (!$res) {
        // log error
    }
}
header("Location: projects.php");
exit();
?>