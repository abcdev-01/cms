<?php

/**
 * @var array $tasks
 * @var int $total
 * @var int $page
 * @var int $totalPages
 * @var int $perPage
 * @var string $search
 * @var string $dateFilter
 * @var array $filterCounts
 * @var array $commentCounts
 * @var array $projects
 * @var array $categories
 * @var array $workers
 * @var string $user_role
 * @var array $attachmentCounts
 * @var string $csrf_token
 */
require_once dirname(__DIR__) . '/layout/header.php';

$baseParams = [];
if (!empty($search)) $baseParams['q'] = $search;
$baseQuery = $baseParams ? '?' . http_build_query($baseParams) . '&' : '?';
$baseQueryNoFilter = $baseParams ? '?' . http_build_query($baseParams) : '';

// Return URL for bulk actions — preserves current query string
$queryString = $_SERVER['QUERY_STRING'] ?? '';
$returnUrl = 'tasks' . ($queryString ? '?' . $queryString : '');

$showCheckboxes = ($user_role !== 'Worker');
$totalCols = $showCheckboxes ? 10 : 8;
?>

<?php if (isset($_SESSION['flash'])): ?>
    <div class='alert alert-<?= $_SESSION['flash']['type'] ?> alert-dismissible fade show' role='alert'>
        <?= $_SESSION['flash']['message'] ?>
        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
    </div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<?php if (!empty($search) || !empty($dateFilter)): ?>
    <div class="alert" style="background: var(--accent-light); border: 1px solid var(--accent); color: var(--accent); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
        <span>
            <i class="bi bi-funnel"></i>
            <?php if (!empty($search)): ?>Search: "<strong><?= htmlspecialchars($search) ?></strong>"<?php endif; ?>
            <?php if (!empty($search) && !empty($dateFilter)): ?> • <?php endif; ?>
            <?php if (!empty($dateFilter)): ?>Filter: <strong><?= htmlspecialchars(str_replace('_', ' ', ucfirst($dateFilter))) ?></strong><?php endif; ?>
        — <?= $total ?> task<?= $total !== 1 ? 's' : '' ?> found
        </span>
        <a href="<?= BASE_URL ?>tasks" class="btn btn-sm btn-outline">Clear all</a>
    </div>
<?php endif; ?>

<!-- DATE FILTER CHIPS -->
<div class="filter-chips">
    <a href="<?= BASE_URL ?>tasks<?= $baseQueryNoFilter ?>" class="filter-chip <?= empty($dateFilter) ? 'active' : '' ?>">
        <i class="bi bi-list-ul"></i> All (<?= $filterCounts['all'] ?>)
    </a>
    <a href="<?= BASE_URL ?>tasks<?= $baseQuery ?>filter=overdue" class="filter-chip <?= $dateFilter === 'overdue' ? 'active' : '' ?>">
        <i class="bi bi-exclamation-circle"></i> Overdue
        <?php if ($filterCounts['overdue'] > 0): ?><span class="chip-badge danger"><?= $filterCounts['overdue'] ?></span><?php endif; ?>
    </a>
    <a href="<?= BASE_URL ?>tasks<?= $baseQuery ?>filter=today" class="filter-chip <?= $dateFilter === 'today' ? 'active' : '' ?>">
        <i class="bi bi-calendar-day"></i> Today
        <?php if ($filterCounts['today'] > 0): ?><span class="chip-badge warning"><?= $filterCounts['today'] ?></span><?php endif; ?>
    </a>
    <a href="<?= BASE_URL ?>tasks<?= $baseQuery ?>filter=week" class="filter-chip <?= $dateFilter === 'week' ? 'active' : '' ?>">
        <i class="bi bi-calendar-week"></i> This Week
        <?php if ($filterCounts['week'] > 0): ?><span class="chip-badge info"><?= $filterCounts['week'] ?></span><?php endif; ?>
    </a>
    <a href="<?= BASE_URL ?>tasks<?= $baseQuery ?>filter=month" class="filter-chip <?= $dateFilter === 'month' ? 'active' : '' ?>">
        <i class="bi bi-calendar-month"></i> This Month
        <?php if ($filterCounts['month'] > 0): ?><span class="chip-badge"><?= $filterCounts['month'] ?></span><?php endif; ?>
    </a>
    <a href="<?= BASE_URL ?>tasks<?= $baseQuery ?>filter=no_due" class="filter-chip <?= $dateFilter === 'no_due' ? 'active' : '' ?>">
        <i class="bi bi-calendar-x"></i> No Due Date
    </a>
</div>

<div class="card">
    <div class="card-header">
        <h5>
            <?= $user_role === 'Worker' ? 'My Assigned Tasks' : 'All Tasks' ?>
            <span class="text-muted" style="font-weight: 400; font-size: 0.9rem;">(<?= $total ?> total)</span>
        </h5>
        <div class="d-flex gap-2 align-items-center">
            <?php
            $csvParams = [];
            if (!empty($_GET['q'])) $csvParams['q'] = $_GET['q'];
            if (!empty($_GET['filter'])) $csvParams['filter'] = $_GET['filter'];
            $csvQuery = $csvParams ? '?' . http_build_query($csvParams) : '';
            ?>
            <a href="<?= BASE_URL ?>csv/tasks<?= htmlspecialchars($csvQuery) ?>"
                class="btn btn-outline btn-sm" title="Export to CSV (opens in Excel)">
                <i class="bi bi-file-earmark-spreadsheet"></i> CSV
            </a>
            <a href="<?= BASE_URL ?>export/tasks" class="btn btn-outline btn-sm" title="Export to PDF">
                <i class="bi bi-file-pdf"></i> PDF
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
                        <?php if ($showCheckboxes): ?>
                            <th style="width: 40px;">
                                <input type="checkbox" id="selectAll" title="Select all on this page"
                                    style="width: 16px; height: 16px; cursor: pointer; vertical-align: middle;">
                            </th>
                        <?php endif; ?>
                        <th>#</th>
                        <th>Title</th>
                        <th>Project</th>
                        <th>Category</th>
                        <?php if ($user_role !== 'Worker'): ?><th>Assigned To</th><?php endif; ?>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Due Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($tasks) === 0): ?>
                        <tr>
                            <td colspan="<?= $totalCols ?>" class="text-center py-4 text-muted">
                                <?php if (!empty($search) || !empty($dateFilter)): ?>
                                    No tasks match your current filter.
                                <?php else: ?>
                                    No tasks found.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tasks as $row): ?>
                            <?php
                            $isOverdue = $row['due_date'] && strtotime($row['due_date']) < strtotime(date('Y-m-d')) && strtolower($row['status']) !== 'completed';
                            ?>
                            <tr>
                                <?php if ($showCheckboxes): ?>
                                    <td>
                                        <input type="checkbox" class="task-checkbox" value="<?= $row['task_id'] ?>"
                                            style="width: 16px; height: 16px; cursor: pointer; vertical-align: middle;">
                                    </td>
                                <?php endif; ?>
                                <td><?= $row['task_id'] ?></td>
                                <td>
                                    <a href="<?= BASE_URL ?>tasks/show/<?= $row['task_id'] ?>" style="color: inherit; text-decoration: none; font-weight: 600;" onmouseover="this.style.color='var(--accent)'" onmouseout="this.style.color='inherit'">
                                        <?= htmlspecialchars($row['task_title']) ?>
                                    </a>
                                    <?php if (!empty($row['is_recurring'])): ?>
                                        <i class="bi bi-arrow-repeat" title="Recurring: <?= htmlspecialchars($row['recurrence_type'] ?? '') ?> every <?= (int)($row['recurrence_interval'] ?? 1) ?>" style="color: var(--accent); font-size: 0.8rem; margin-left: 4px;"></i>
                                    <?php endif; ?>
                                    <?php if (!empty($row['parent_task_id'])): ?>
                                        <i class="bi bi-link-45deg" title="Instance of recurring task #<?= $row['parent_task_id'] ?>" style="color: var(--text-light); font-size: 0.8rem; margin-left: 4px;"></i>
                                    <?php endif; ?>

                                    <!-- COMMENT BADGE -->
                                    <?php if (!empty($commentCounts[$row['task_id']])): ?>
                                        <a href="<?= BASE_URL ?>tasks/show/<?= $row['task_id'] ?>#comments"
                                            class="comment-count-badge"
                                            title="<?= $commentCounts[$row['task_id']] ?> comment(s)">
                                            <i class="bi bi-chat-dots-fill"></i> <?= $commentCounts[$row['task_id']] ?>
                                        </a>
                                    <?php endif; ?>

                                    <!-- ATTACHMENT BADGE -->
                                    <?php if (!empty($attachmentCounts[$row['task_id']])): ?>
                                        <a href="<?= BASE_URL ?>tasks/show/<?= $row['task_id'] ?>#attachments"
                                            class="comment-count-badge"
                                            title="<?= $attachmentCounts[$row['task_id']] ?> attachment(s)"
                                            style="background: #dbeafe; color: #1d4ed8;">
                                            <i class="bi bi-paperclip"></i> <?= $attachmentCounts[$row['task_id']] ?>
                                        </a>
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
                                <td style="<?= $isOverdue ? 'color: var(--danger); font-weight: 600;' : '' ?>">
                                    <?= $row['due_date'] ? date('d M Y', strtotime($row['due_date'])) : '—' ?>
                                    <?php if ($isOverdue): ?><i class="bi bi-exclamation-circle" title="Overdue"></i><?php endif; ?>
                                </td>

                                <td>
                                    <a href="<?= BASE_URL ?>tasks/show/<?= $row['task_id'] ?>" class="btn-icon" title="View details & comments" style="color: var(--accent);">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <?php if ($user_role !== 'Worker'): ?>
                                        <form method="POST" action="<?= BASE_URL ?>tasks/delete/<?= $row['task_id'] ?>" onsubmit="return confirm('Delete this task?')" style="display:inline">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                            <button type="submit" class="btn-icon" title="Delete task"><i class="bi bi-trash"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php require dirname(__DIR__) . '/layout/pagination.php'; ?>
    </div>
</div>

<!-- FLOATING BULK ACTION BAR -->
<?php if ($showCheckboxes): ?>
    <div class="bulk-bar" id="bulkBar" style="display: none;">
        <span class="bulk-count"><strong id="selectedCount">0</strong> selected</span>
        <div class="bulk-actions">
            <button type="button" class="btn btn-sm btn-primary" onclick="submitBulk('complete')">
                <i class="bi bi-check-circle"></i> Mark Complete
            </button>
            <button type="button" class="btn btn-sm btn-outline" onclick="submitBulk('in_progress')">
                <i class="bi bi-hourglass-split"></i> Mark In Progress
            </button>
            <button type="button" class="btn btn-sm btn-outline bulk-delete" onclick="submitBulk('delete')">
                <i class="bi bi-trash"></i> Delete
            </button>
            <button type="button" class="btn-icon bulk-cancel" onclick="clearSelection()" title="Clear selection">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    </div>
<?php endif; ?>

<?php if ($user_role !== 'Worker'): ?>
    <div class="offcanvas offcanvas-end" tabindex="-1" id="addTaskCanvas" style="width: 400px;">
        <div class="offcanvas-header">
            <h5><i class="bi bi-check-square-fill text-success"></i> New Task</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body">
            <form method="POST" action="<?= BASE_URL ?>tasks">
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

                <div class="mb-3" style="padding: 12px; background: var(--bg-hover); border-radius: 8px; border: 1px solid var(--border);">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-weight: 500; font-size: 0.9rem; margin-bottom: 0;">
                        <input type="checkbox" name="is_recurring" id="isRecurring" value="1" style="width: 16px; height: 16px; cursor: pointer;">
                        <i class="bi bi-arrow-repeat" style="color: var(--accent);"></i> Make this task recurring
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
        // Recurring checkbox toggle
        const recurringCheckbox = document.getElementById("isRecurring");
        const recurringOptions = document.getElementById("recurringOptions");
        if (recurringCheckbox && recurringOptions) {
            recurringCheckbox.addEventListener("change", function() {
                recurringOptions.style.display = recurringCheckbox.checked ? "block" : "none";
            });
        }

        // Bulk selection
        const selectAll = document.getElementById("selectAll");
        const checkboxes = document.querySelectorAll(".task-checkbox");
        const bulkBar = document.getElementById("bulkBar");
        const selectedCountEl = document.getElementById("selectedCount");

        if (!bulkBar || checkboxes.length === 0) return;

        function updateBulkBar() {
            const selected = document.querySelectorAll(".task-checkbox:checked");
            const count = selected.length;
            selectedCountEl.textContent = count;
            bulkBar.style.display = count > 0 ? "flex" : "none";

            if (selectAll) {
                const total = checkboxes.length;
                selectAll.checked = total > 0 && count === total;
                selectAll.indeterminate = count > 0 && count < total;
            }
        }

        if (selectAll) {
            selectAll.addEventListener("change", function() {
                checkboxes.forEach(cb => cb.checked = selectAll.checked);
                updateBulkBar();
            });
        }

        checkboxes.forEach(cb => cb.addEventListener("change", updateBulkBar));
    });

    function clearSelection() {
        document.querySelectorAll(".task-checkbox:checked").forEach(cb => cb.checked = false);
        const selectAll = document.getElementById("selectAll");
        if (selectAll) {
            selectAll.checked = false;
            selectAll.indeterminate = false;
        }
        document.getElementById("bulkBar").style.display = "none";
        document.getElementById("selectedCount").textContent = "0";
    }

    function submitBulk(action) {
        const ids = Array.from(document.querySelectorAll(".task-checkbox:checked")).map(cb => cb.value);
        if (ids.length === 0) return;

        if (action === "delete" && !confirm("Delete " + ids.length + " task(s)? This cannot be undone.")) {
            return;
        }

        const form = document.createElement("form");
        form.method = "POST";
        form.action = <?= json_encode(BASE_URL . 'tasks/bulk') ?>;
        form.style.display = "none";

        const addField = (name, value) => {
            const inp = document.createElement("input");
            inp.type = "hidden";
            inp.name = name;
            inp.value = value;
            form.appendChild(inp);
        };

        addField("csrf_token", <?= json_encode($csrf_token) ?>);
        addField("bulk_action", action);
        addField("return_url", <?= json_encode($returnUrl) ?>);

        ids.forEach(id => addField("task_ids[]", id));

        document.body.appendChild(form);
        form.submit();
    }
</script>

<?php require_once dirname(__DIR__) . '/layout/footer.php'; ?>