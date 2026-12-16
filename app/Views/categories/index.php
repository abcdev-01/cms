<?php

/**
 * @var array $categories
 * @var string $user_role
 * @var string $csrf_token
 */
require_once dirname(__DIR__) . '/layout/header.php';

$queryString = $_SERVER['QUERY_STRING'] ?? '';
$returnUrl = 'categories' . ($queryString ? '?' . $queryString : '');
$showCheckboxes = ($user_role !== 'Worker');
$totalCols = $showCheckboxes ? 5 : 3;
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
                        <?php if ($showCheckboxes): ?>
                            <th style="width: 40px;">
                                <input type="checkbox" id="selectAll" title="Select all"
                                    style="width: 16px; height: 16px; cursor: pointer; vertical-align: middle;">
                            </th>
                        <?php endif; ?>
                        <th>#</th>
                        <th>Category Name</th>
                        <th>Color</th>
                        <?php if ($user_role !== 'Worker'): ?><th>Action</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($categories) === 0): ?>
                        <tr>
                            <td colspan="<?= $totalCols ?>" class="text-center py-4 text-muted">No categories found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($categories as $row): ?>
                            <tr>
                                <?php if ($showCheckboxes): ?>
                                    <td>
                                        <input type="checkbox" class="bulk-checkbox" value="<?= $row['category_id'] ?>"
                                            style="width: 16px; height: 16px; cursor: pointer; vertical-align: middle;">
                                    </td>
                                <?php endif; ?>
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
                                            <button type="submit" class="btn-icon" title="Delete category"><i class="bi bi-trash"></i></button>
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

<?php if ($showCheckboxes): ?>
    <div class="bulk-bar" id="bulkBar" style="display: none;">
        <span class="bulk-count"><strong id="selectedCount">0</strong> selected</span>
        <div class="bulk-actions">
            <button type="button" class="btn btn-sm btn-outline bulk-delete"
                data-bulk-action="delete"
                data-confirm="Delete {count} category(ies)? Tasks using these categories will be unlinked. This cannot be undone.">
                <i class="bi bi-trash"></i> Delete Selected
            </button>
            <button type="button" class="btn-icon" id="bulkClearBtn" title="Clear selection">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    </div>

    <form id="bulkForm" method="POST" action="<?= BASE_URL ?>categories/bulk" style="display: none;">
        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
        <input type="hidden" name="bulk_action" value="">
        <input type="hidden" name="return_url" value="<?= htmlspecialchars($returnUrl) ?>">
    </form>
<?php endif; ?>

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
                    <input type="text" name="category_name" class="form-control" placeholder="e.g. Bug, Feature" required>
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