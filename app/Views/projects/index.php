<?php

/**
 * @var array $projects
 * @var int $total
 * @var int $page
 * @var int $totalPages
 * @var string $search
 * @var string $user_role
 * @var string $csrf_token
 */
require_once dirname(__DIR__) . '/layout/header.php';

$queryString = $_SERVER['QUERY_STRING'] ?? '';
$returnUrl = 'projects' . ($queryString ? '?' . $queryString : '');
$showCheckboxes = ($user_role !== 'Worker');
$totalCols = $showCheckboxes ? 8 : 6;
?>

<?php if (isset($_SESSION['flash'])): ?>
    <div class='alert alert-<?= $_SESSION['flash']['type'] ?> alert-dismissible fade show' role='alert'>
        <?= $_SESSION['flash']['message'] ?>
        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
    </div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<?php if (!empty($search)): ?>
    <div class="alert" style="background: var(--accent-light); border: 1px solid var(--accent); color: var(--accent); display: flex; justify-content: space-between; align-items: center;">
        <span><i class="bi bi-search"></i> Search results for "<strong><?= htmlspecialchars($search) ?></strong>" — <?= $total ?> project<?= $total !== 1 ? 's' : '' ?> found</span>
        <a href="<?= BASE_URL ?>projects" class="btn btn-sm btn-outline">Clear</a>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h5>All Projects <span class="text-muted" style="font-weight: 400; font-size: 0.9rem;">(<?= $total ?> total)</span></h5>
        <?php if ($user_role !== 'Worker'): ?>
            <button class="btn-add-icon" data-bs-toggle="offcanvas" data-bs-target="#addProjectCanvas" title="Add Project">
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
                        <th>Project Name</th>
                        <th>Description</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Created By</th>
                        <?php if ($user_role !== 'Worker'): ?><th>Action</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($projects) === 0): ?>
                        <tr>
                            <td colspan="<?= $totalCols ?>" class="text-center py-4 text-muted">
                                <?= !empty($search) ? 'No projects match your search.' : 'No projects found.' ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($projects as $row): ?>
                            <tr>
                                <?php if ($showCheckboxes): ?>
                                    <td>
                                        <input type="checkbox" class="bulk-checkbox" value="<?= $row['project_id'] ?>"
                                            style="width: 16px; height: 16px; cursor: pointer; vertical-align: middle;">
                                    </td>
                                <?php endif; ?>
                                <td><?= $row['project_id'] ?></td>
                                <td><strong><?= htmlspecialchars($row['project_name']) ?></strong></td>
                                <td><?= htmlspecialchars($row['description'] ?: '—') ?></td>
                                <td><?= $row['start_date'] ? date('d M Y', strtotime($row['start_date'])) : '—' ?></td>
                                <td><?= $row['end_date'] ? date('d M Y', strtotime($row['end_date'])) : '—' ?></td>
                                <td><?= htmlspecialchars($row['creator_name'] ?? 'Unknown') ?></td>
                                <?php if ($user_role !== 'Worker'): ?>
                                    <td>
                                        <form method="POST" action="<?= BASE_URL ?>projects/delete/<?= $row['project_id'] ?>" onsubmit="return confirm('Delete this project? All tasks will be deleted too.')" style="display:inline">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                            <button type="submit" class="btn-icon" title="Delete project"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php require dirname(__DIR__) . '/layout/pagination.php'; ?>
    </div>
</div>

<?php if ($showCheckboxes): ?>
    <div class="bulk-bar" id="bulkBar" style="display: none;">
        <span class="bulk-count"><strong id="selectedCount">0</strong> selected</span>
        <div class="bulk-actions">
            <button type="button" class="btn btn-sm btn-outline bulk-delete"
                data-bulk-action="delete"
                data-confirm="Delete {count} project(s)? All tasks in these projects will also be deleted. This cannot be undone.">
                <i class="bi bi-trash"></i> Delete Selected
            </button>
            <button type="button" class="btn-icon" id="bulkClearBtn" title="Clear selection">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    </div>

    <form id="bulkForm" method="POST" action="<?= BASE_URL ?>projects/bulk" style="display: none;">
        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
        <input type="hidden" name="bulk_action" value="">
        <input type="hidden" name="return_url" value="<?= htmlspecialchars($returnUrl) ?>">
    </form>
<?php endif; ?>

<?php if ($user_role !== 'Worker'): ?>
    <div class="offcanvas offcanvas-end" tabindex="-1" id="addProjectCanvas" style="width: 400px;">
        <div class="offcanvas-header">
            <h5><i class="bi bi-folder-plus text-success"></i> New Project</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body">
            <form method="POST" action="<?= BASE_URL ?>projects">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <div class="mb-3"><label class="form-label">Project Name</label><input type="text" name="project_name" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"></textarea></div>
                <div class="row">
                    <div class="col-md-6 mb-3"><label class="form-label">Start Date</label><input type="date" name="start_date" class="form-control"></div>
                    <div class="col-md-6 mb-4"><label class="form-label">End Date</label><input type="date" name="end_date" class="form-control"></div>
                </div>
                <button type="submit" name="add_project" class="btn btn-primary w-100">Create Project</button>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php require_once dirname(__DIR__) . '/layout/footer.php'; ?>