<?php
session_start();
include("includes/connection.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$success = $error = '';
$csrf_token = bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

// --- HANDLE FORM SUBMISSION ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) die("CSRF validation failed.");
    $name = trim($_POST['category_name']);
    $color = trim($_POST['color']);

    try {
        // PDO Prepare and Execute
        $stmt = $pdo->prepare("INSERT INTO categories (category_name, color) VALUES (?, ?)");
        $result = $stmt->execute([$name, $color]);
        
        if ($result) {
            $success = "Category added.";
        } else {
            $error = "Failed to add category.";
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// --- FETCH CATEGORIES ---
try {
    // PDO Query (No $pdo inside the string)
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY category_id");
    $categories = $stmt->fetchAll(); // Fetch all rows as an array
    $total = count($categories);     // Count the array instead of pg_num_rows
} catch (PDOException $e) {
    die("Error fetching categories: " . $e->getMessage());
}

$page_title = "Categories";
$active_page = "categories";
include("includes/header.php");
?>

<div class="page-header">
    <h4><i class="bi bi-tags text-primary me-2"></i>Task Categories</h4>
</div>
<?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="card-panel">
    <div class="card-panel-header"><h5><i class="bi bi-plus-circle"></i> Add Category</h5></div>
    <div class="card-panel-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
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
    <div class="card-panel-header"><h5><i class="bi bi-table"></i> All Categories</h5></div>
    <div class="card-panel-body p-0">
        <table class="table">
            <thead><tr><th>#</th><th>Name</th><th>Color</th><th>Action</th></tr></thead>
            <tbody>
                <?php if ($total === 0): ?>
                    <tr><td colspan="4" class="table-empty">No categories</td></tr>
                <?php else: ?>
                    <?php foreach ($categories as $row): ?> <!-- Use foreach instead of pg_fetch_assoc -->
                    <tr>
                        <td><?= $row['category_id'] ?></td>
                        <td><span style="display:inline-block;width:12px;height:12px;background:<?= htmlspecialchars($row['color']) ?>;border-radius:2px;margin-right:8px;"></span><?= htmlspecialchars($row['category_name']) ?></td>
                        <td><?= htmlspecialchars($row['color']) ?></td>
                        <td>
                            <form method="POST" action="delete_category.php" onsubmit="return confirm('Delete this category?')" style="display:inline">
                                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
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