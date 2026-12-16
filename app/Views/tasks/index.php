<?php

/**
 * @var array $tasks
 * @var int $total
 * @var int $page
 * @var int $totalPages
 * @var int $perPage
 * @var string $search
 * @var array $projects
 * @var array $categories
 * @var array $workers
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

<?php if (!empty($search)): ?>
    <div class="alert" style="background: var(--accent-light); border: 1px solid var(--accent); color: var(--accent); display: flex; justify-content: space-between; align-items: center;">
        <span><i class="bi bi-search"></i> Search results for "<strong><?= htmlspecialchars($search) ?></strong>" — <?= $total ?> task<?= $total !== 1 ? 's' : '' ?> found</span>
        <a href="<?= BASE_URL ?>tasks" class="btn btn-sm btn-outline">Clear</a>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h5>
            <?= $user_role === 'Worker' ? 'My Assigned Tasks' : 'All Tasks' ?>
            <span class="text-muted" style="font-weight: 400; font-size: 0.9rem;">(<?= $total ?> total)</span>
        </h5>
        <div class="d-flex gap-2 align-items-center">
            <a href="<?= BASE_URL ?>export/tasks" class="btn btn-outline btn-sm" title="Export to PDF">
                <i class="bi bi-file-pdf"></i> Export PDF
            </a>
            <?php if ($user_role !== 'Worker'): ?>
                <button class="btn-add-icon" data-bs-toggle="offcanvas" data-bs-target="#addTaskCanvas" title="Add Task">
                    <i class="bi bi-plus-lg"></i>
                </button>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Title</th>
                        <th>Project</th>
                        <th>Category</th>
                        <?php if ($user_role !== 'Worker'): ?><th>Assigned To</th><?php endif; ?>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Due Date</th>
                        <?php if ($user_role !== 'Worker'): ?><th>Action</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($tasks) === 0): ?>
                        <tr>
                            <td colspan="<?= $user_role === 'Worker' ? '7' : '9' ?>" class="text-center py-4 text-muted">
                                <?= !empty($search) ? 'No tasks match your search.' : 'No tasks found.' ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tasks as $row): ?>
                            <tr>
                                <td><?= $row['task_id'] ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($row['task_title']) ?></strong>
                                    <?php if (!empty($row['is_recurring']) && $row['is_recurring'] === true): ?>
                                        <i class="bi bi-arrow-repeat" title="Recurring: <?= htmlspecialchars($row['recurrence_type']) ?> every <?= (int)$row['recurrence_interval'] ?>" style="color: var(--accent); font-size: 0.8rem; margin-left: 4px;"></i>
                                    <?php endif; ?>
                                    <?php if (!empty($row['parent_task_id'])): ?>
                                        <i class="bi bi-link-45deg" title="Instance of recurring task #<?= $row['parent_task_id'] ?>" style="color: var(--text-light); font-size: 0.8rem; margin-left: 4px;"></i>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($row['project_name'] ?? '—') ?></td>
                                <td><span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:<?= htmlspecialchars($row['color'] ?? '#6c757d') ?>;margin-right:4px;"></span><?= htmlspecialchars($row['category_name'] ?? '—') ?></td>

                                <?php if ($user_role !== 'Worker'): ?>
                                    <td>
                                        <?php if ($row['assigned_name']): ?>
                                            <i class="bi bi-person-fill" style="color: var(--accent);"></i> <?= htmlspecialchars($row['assigned_name']) ?>
                                        <?php else: ?>
                                            <span class="text-muted">Unassigned</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>

                                <td><span class="badge <?= strtolower($row['priority']) ?>"><?= htmlspecialchars($row['priority']) ?></span></td>
                                <td><span class="badge <?= strtolower($row['status']) ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                                <td><?= $row['due_date'] ? date('d M Y', strtotime($row['due_date'])) : '—' ?></td>

                                <?php if ($user_role !== 'Worker'): ?>
                                    <td>
                                        <form method="POST" action="<?= BASE_URL ?>tasks/delete/<?= $row['task_id'] ?>" onsubmit="return confirm('Delete this task?')" style="display:inline">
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

        <?php require dirname(__DIR__) . '/layout/pagination.php'; ?>
    </div>
</div>

<?php if ($user_role !== 'Worker'): ?>
    <div class="offcanvas offcanvas-end" tabindex="-1" id="addTaskCanvas" style="width: 400px;">
        <div class="offcanvas-header">
            <h5><i class="bi bi-check-square-fill text-success"></i> New Task</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body">
            <form method="POST" action="<?= BASE_URL ?>tasks" id="addTaskForm">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <div class="mb-3"><label class="form-label">Task Title</label><input type="text" name="task_title" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
                <div class="mb-3">
                    <label class="form-label">Project</label>
                    <select name="project_id" class="form-select">
                        <option value="">None</option><?php foreach ($projects as $p): ?><option value="<?= $p['project_id'] ?>"><?= htmlspecialchars($p['project_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Category</label>
                    <select name="category_id" class="form-select">
                        <option value="">None</option><?php foreach ($categories as $c): ?><option value="<?= $c['category_id'] ?>"><?= htmlspecialchars($c['category_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Assign To (Worker)</label>
                    <select name="assigned_to" class="form-select">
                        <option value="">Unassigned</option><?php foreach ($workers as $u): ?><option value="<?= $u['user_id'] ?>"><?= htmlspecialchars($u['full_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="row">
                    <div class="col-6 mb-3"><label class="form-label">Priority</label><select name="priority" class="form-select">
                            <option>Low</option>
                            <option selected>Medium</option>
                            <option>High</option>
                        </select></div>
                    <div class="col-6 mb-3"><label class="form-label">Status</label><select name="status" class="form-select">
                            <option>Pending</option>
                            <option>In Progress</option>
                            <option>Completed</option>
                        </select></div>
                </div>
                <div class="mb-3"><label class="form-label">Due Date</label><input type="date" name="due_date" class="form-control"></div>

                <!-- RECURRING SECTION -->
                <div class="mb-3" style="padding: 12px; background: var(--bg-hover); border-radius: 8px; border: 1px solid var(--border);">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-weight: 500; font-size: 0.9rem; margin-bottom: 0;">
                        <input type="checkbox" name="is_recurring" id="isRecurring" value="1" style="width: 16px; height: 16px; cursor: pointer;">
                        <i class="bi bi-arrow-repeat" style="color: var(--accent);"></i>
                        Make this task recurring
                    </label>

                    <div id="recurringOptions" style="display: none; margin-top: 12px;">
                        <div class="row">
                            <div class="col-6 mb-2">
                                <label class="form-label" style="font-size: 0.8rem;">Repeat every</label>
                                <input type="number" name="recurrence_interval" class="form-control" value="1" min="1" max="365">
                            </div>
                            <div class="col-6 mb-2">
                                <label class="form-label" style="font-size: 0.8rem;">Frequency</label>
                                <select name="recurrence_type" class="form-select">
                                    <option value="daily">Day(s)</option>
                                    <option value="weekly" selected>Week(s)</option>
                                    <option value="monthly">Month(s)</option>
                                    <option value="yearly">Year(s)</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label" style="font-size: 0.8rem;">End date (optional)</label>
                            <input type="date" name="recurrence_end_date" class="form-control">
                            <small class="text-muted" style="font-size: 0.75rem;">Leave empty to repeat forever</small>
                        </div>
                    </div>
                </div>

                <button type="submit" name="add_task" class="btn btn-primary w-100">Create Task</button>
            </form>
        </div>
    </div>
<?php endif; ?>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const checkbox = document.getElementById("isRecurring");
        const options = document.getElementById("recurringOptions");
        if (checkbox && options) {
            checkbox.addEventListener("change", function() {
                options.style.display = checkbox.checked ? "block" : "none";
            });
        }
    });
</script>

<?php require_once dirname(__DIR__) . '/layout/footer.php'; ?>