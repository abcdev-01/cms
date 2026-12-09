<?php
require_once "includes/connection.php";
require_once "includes/functions.php";
require_login();

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    verify_csrf($_POST['csrf_token']);

    $name = trim($_POST['category_name']);
    $color = trim($_POST['color']);

    try {
        $stmt = $pdo->prepare("INSERT INTO categories (category_name, color) VALUES (?, ?)");
        $stmt->execute([$name, $color]);
        set_flash('success', "Category <strong>" . htmlspecialchars($name) . "</strong> added successfully.");
    } catch (PDOException $e) {
        error_log("Category Add Error: " . $e->getMessage());
        set_flash('danger', "Failed to add category.");
    }

    // Redirect to prevent form resubmission
    header("Location: categories.php");
    exit();
}

// Fetch Categories
try {
    $categories = $pdo->query("SELECT * FROM categories ORDER BY category_id")->fetchAll();
    $total = count($categories);
} catch (PDOException $e) {
    error_log("Category Fetch Error: " . $e->getMessage());
    die("Error loading categories.");
}

$page_title = "Categories";
$active_page = "categories";
include("includes/header.php");
?>

<div class="page-header">
    <h4><i class="bi bi-tags text-primary me-2"></i>Task Categories</h4>
</div>

<!-- Display Success/Error Messages -->
<?php display_flash(); ?>

<div class="card-panel">
    <div class="card-panel-header">
        <h5><i class="bi bi-plus-circle"></i> Add Category</h5>
    </div>
    <div class="card-panel-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Category Name</label>
                    <input type="text" name="category_name" class="form-control" placeholder="e.g. Bug" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Color</label>
                    <input type="color" name="color" class="form-control form-control-color" value="#6c757d">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" name="add_category" class="btn btn-primary w-100"><i class="bi bi-plus"></i> Add</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card-panel">
    <div class="card-panel-header">
        <h5><i class="bi bi-table"></i> All Categories</h5>
    </div>
    <div class="card-panel-body p-0">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Color</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($total === 0): ?>
                    <tr>
                        <td colspan="4" class="table-empty">No categories</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($categories as $row): ?>
                        <tr>
                            <td><?= $row['category_id'] ?></td>
                            <td>
                                <span style="display:inline-block;width:12px;height:12px;background:<?= htmlspecialchars($row['color']) ?>;border-radius:2px;margin-right:8px;"></span>
                                <?= htmlspecialchars($row['category_name']) ?>
                            </td>
                            <td><?= htmlspecialchars($row['color']) ?></td>
                            <td>
                                <form method="POST" action="delete_category.php" onsubmit="return confirm('Delete this category?')" style="display:inline">
                                    <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
                                    <input type="hidden" name="id" value="<?= $row['category_id'] ?>">
                                    <button type="submit" class="btn-icon delete"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include("includes/footer.php"); ?>