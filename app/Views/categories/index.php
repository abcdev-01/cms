<?php

/** 
 * @var array $categories
 * @var string $user_role
 * @var string $csrf_token
 */
require_once dirname(__DIR__) . '/layout/header.php';
?>

<?php if (isset($_SESSION['flash'])): ?>
    <div class='alert alert-<?= $_SESSION['flash']['type'] ?> alert-dismissible fade show' role='alert'>
        <?= $_SESSION['flash']['message'] ?>
        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
    </div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h5>All Categories (<?= count($categories) ?>)</h5>
        <?php if ($user_role !== 'Worker'): ?>
            <button class="btn-add-icon" data-bs-toggle="offcanvas" data-bs-target="#addCategoryCanvas" title="Add Category">
                <i class="bi bi-plus-lg"></i>
            </button>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Category Name</th>
                        <th>Color</th>
                        <?php if ($user_role !== 'Worker'): ?><th>Action</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($categories) === 0): ?>
                        <tr>
                            <td colspan="<?= $user_role === 'Worker' ? '3' : '4' ?>" class="text-center py-4 text-muted">No categories found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($categories as $row): ?>
                            <tr>
                                <td><?= $row['category_id'] ?></td>
                                <td>
                                    <span style="display:inline-block;width:12px;height:12px;border-radius:3px;background:<?= htmlspecialchars($row['color']) ?>;margin-right:8px;"></span>
                                    <strong><?= htmlspecialchars($row['category_name']) ?></strong>
                                </td>
                                <td><code><?= htmlspecialchars($row['color']) ?></code></td>
                                <?php if ($user_role !== 'Worker'): ?>
                                    <td>
                                        <form method="POST" action="<?= BASE_URL ?>categories/delete/<?= $row['category_id'] ?>" onsubmit="return confirm('Delete this category?')" style="display:inline">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                            <button type="submit" class="btn-icon"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ADD CATEGORY DRAWER -->
<?php if ($user_role !== 'Worker'): ?>
    <div class="offcanvas offcanvas-end" tabindex="-1" id="addCategoryCanvas" style="width: 400px;">
        <div class="offcanvas-header">
            <h5><i class="bi bi-tag-fill text-success"></i> New Category</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body">
            <form method="POST" action="<?= BASE_URL ?>categories">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                <div class="mb-3">
                    <label class="form-label">Category Name</label>
                    <input type="text" name="category_name" class="form-control" placeholder="e.g. Bug, Feature, Enhancement" required>
                </div>

                <div class="mb-4">
                    <label class="form-label">Color</label>
                    <input type="color" name="color" class="form-control form-control-color w-100" value="#c2a578" style="height: 45px;">
                </div>

                <button type="submit" name="add_category" class="btn btn-primary w-100">Create Category</button>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php require_once dirname(__DIR__) . '/layout/footer.php'; ?>