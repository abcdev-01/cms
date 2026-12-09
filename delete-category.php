<?php
require_once "includes/connection.php";
require_once "includes/functions.php";
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    verify_csrf($_POST['csrf_token']);
    $id = (int) $_POST['id'];

    try {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE category_id = ?");
        $stmt->execute([$id]);
        set_flash('success', "Category deleted successfully.");
    } catch (PDOException $e) {
        error_log("Delete Category Error: " . $e->getMessage());
        set_flash('danger', "Failed to delete category.");
    }
}
header("Location: categories.php");
exit();
