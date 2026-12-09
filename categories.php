<?php
require_once "includes/connection.php";
require_once "includes/functions.php";
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    verify_csrf($_POST['csrf_token']);
    $name = trim($_POST['category_name']);
    $color = trim($_POST['color']);

    try {
        $stmt = $pdo->prepare("INSERT INTO categories (category_name, color) VALUES (?, ?)");
        $stmt->execute([$name, $color]);
        set_flash('success', "Category added.");
    } catch (PDOException $e) {
        error_log("Category Add Error: " . $e->getMessage());
        set_flash('danger', "Failed to add category.");
    }
    header("Location: categories.php");
    exit();
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY category_id")->fetchAll();
$total = count($categories);

$page_title = "Categories";
$active_page = "categories";
include("includes/header.php");
?>

<?php display_flash(); ?>

<div class="card">
    <div class="card-header">
        <h5>All Categories (<?= $total ?>)</h5>
        <!-- THE NEW ADD BUTTON -->
        <button class="btn-add-icon" data-bs-toggle="offcanvas" data-bs-target="#addCategoryCanvas" title="Add Category">
            <i class="bi bi-plus-lg"></i>
        </button>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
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
                            <td colspan="4" class="text-center py-4 text-muted">No categories</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($categories as $row): ?>
                            <tr>
                                <td><?= $row['category_id'] ?></td>
                                <td>
                                    <span style="display:inline-block;width:12px;height:12px;background:<?= htmlspecialchars($row['color']) ?>;border-radius:3px;margin-right:8px;"></span>
                                    <?= htmlspecialchars($row['category_name']) ?>
                                </td>
                                <td><?= htmlspecialchars($row['color']) ?></td>
                                <td>
                                    <form method="POST" action="delete_category.php" onsubmit="return confirm('Delete this category?')" style="display:inline">
                                        <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
                                        <input type="hidden" name="id" value="<?= $row['category_id'] ?>">
                                        <button type="submit" class="btn-icon"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- SLIDE-OUT DRAWER FOR ADD CATEGORY -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="addCategoryCanvas" style="width: 400px;">
    <div class="offcanvas-header">
        <h5><i class="bi bi-tag-fill text-success"></i> New Category</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">

            <div class="mb-3">
                <label class="form-label">Category Name</label>
                <input type="text" name="category_name" class="form-control" placeholder="e.g. Bug, Feature" required autofocus>
            </div>

            <div class="mb-4">
                <label class="form-label">Color</label>
                <input type="color" name="color" class="form-control form-control-color w-100" value="#c2a578" style="height: 45px;">
            </div>

            <button type="submit" name="add_category" class="btn btn-primary w-100">Create Category</button>
        </form>
    </div>
</div>

<?php include("includes/footer.php"); ?>