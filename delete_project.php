<?php
require_once "includes/connection.php";
require_once "includes/functions.php";
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    verify_csrf($_POST['csrf_token']);
    $id = (int) $_POST['id'];

    try {
        $stmt = $pdo->prepare("DELETE FROM projects WHERE project_id = ?");
        $stmt->execute([$id]);
        set_flash('success', "Project deleted successfully.");
    } catch (PDOException $e) {
        error_log("Delete Project Error: " . $e->getMessage());
        set_flash('danger', "Failed to delete project. It may have associated tasks.");
    }
}
header("Location: projects.php");
exit();
