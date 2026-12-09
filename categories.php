<?php
// categories.php
require_once "includes/connection.php";
require_once "includes/functions.php";

require_login(); // Replaces the if(!isset) block

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    verify_csrf($_POST['csrf_token']); // Replaces the hash_equals block

    $name = trim($_POST['category_name']);
    $color = trim($_POST['color']);

    try {
        $stmt = $pdo->prepare("INSERT INTO categories (category_name, color) VALUES (?, ?)");
        $stmt->execute([$name, $color]);
        set_flash('success', "Category added successfully."); // Sets a flash message
    } catch (PDOException $e) {
        error_log("Category Add Error: " . $e->getMessage());
        set_flash('danger', "Failed to add category.");
    }
    header("Location: categories.php"); // Prevent form resubmission
    exit();
}

// Fetch Data
$categories = $pdo->query("SELECT * FROM categories ORDER BY category_id")->fetchAll();
$total = count($categories);

$page_title = "Categories";
$active_page = "categories";
include("includes/header.php");
?>

<div class="page-header">
    <h4><i class="bi bi-tags text-primary me-2"></i>Task Categories</h4>
</div>

<?php display_flash(); // Displays the success/error message automatically 
?>

<div class="card-panel">
    <div class="card-panel-header">
        <h5><i class="bi bi-plus-circle"></i> Add Category</h5>
    </div>
    <div class="card-panel-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
            <!-- ... rest of your form HTML ... -->
        </form>
    </div>
</div>