<?php

/** 
 * @var array $tasks
 * @var array $history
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

<div class="dashboard-grid">
    <!-- Left: Update Form -->
    <div class="card">
        <div class="card-header">
            <h5><i class="bi bi-pencil-square"></i> Update Progress</h5>
        </div>
        <div class="card-body">
            <p class="text-muted mb-4" style="font-size: 0.9rem;">
                Select a task to update its status. Add optional notes to track what was done.
            </p>
            <form method="POST" action="<?= BASE_URL ?>progress">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                <div class="mb-3">
                    <label class="form-label">Task</label>
                    <select name="task_id" class="form-select" required>
                        <option value="">Select a task...</option>
                        <?php foreach ($tasks as $t): ?>
                            <option value="<?= $t['task_id'] ?>">
                                #<?= $t['task_id'] ?> — <?= htmlspecialchars($t['task_title']) ?>
                                (<?= htmlspecialchars($t['project_name'] ?? 'No project') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">New Status</label>
                    <select name="status" class="form-select" required>
                        <option value="Pending">Pending</option>
                        <option value="In Progress">In Progress</option>
                        <option value="Completed">Completed</option>
                        <option value="Blocked">Blocked</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="form-label">Notes (optional)</label>
                    <textarea name="notes" class="form-control" rows="3" placeholder="e.g. Started working on this feature"></textarea>
                </div>

                <button type="submit" name="update_progress" class="btn btn-primary w-100">
                    <i class="bi bi-check-circle"></i> Save Progress
                </button>
            </form>
        </div>
    </div>

    <!-- Right: Recent Updates -->
    <div class="card">
        <div class="card-header">
            <h5><i class="bi bi-clock-history"></i> Recent Updates</h5>
        </div>
        <div class="card-body p-0">
            <ul class="list-group list-group-flush" style="max-height: 500px; overflow-y: auto;">
                <?php if (count($history) === 0): ?>
                    <li class="list-group-item text-center text-muted py-4">No progress records yet.</li>
                <?php else: ?>
                    <?php foreach (array_slice($history, 0, 10) as $h): ?>
                        <li class="list-group-item" style="padding: 16px 20px;">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <strong style="font-size: 0.9rem;"><?= htmlspecialchars($h['task_title']) ?></strong>
                                <span class="badge <?= strtolower($h['status']) ?>"><?= htmlspecialchars($h['status']) ?></span>
                            </div>
                            <p class="text-muted mb-1" style="font-size: 0.85rem;"><?= htmlspecialchars($h['notes'] ?? '—') ?></p>
                            <small class="text-muted" style="font-size: 0.75rem;">
                                <?php if ($user_role !== 'Worker' && !empty($h['worker_name'])): ?>
                                    <i class="bi bi-person-fill"></i> <?= htmlspecialchars($h['worker_name']) ?> •
                                <?php endif; ?>
                                <?= date('d M Y, h:i A', strtotime($h['updated_at'])) ?>
                            </small>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>

<!-- Full History Table -->
<div class="card mt-4">
    <div class="card-header">
        <h5>Full History (<?= count($history) ?>)</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Task</th>
                        <?php if ($user_role !== 'Worker'): ?><th>Worker</th><?php endif; ?>
                        <th>Status</th>
                        <th>Notes</th>
                        <th>Updated At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($history) === 0): ?>
                        <tr>
                            <td colspan="<?= $user_role === 'Worker' ? '5' : '6' ?>" class="text-center py-4 text-muted">No progress records found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($history as $row): ?>
                            <tr>
                                <td><?= $row['progress_id'] ?></td>
                                <td><strong><?= htmlspecialchars($row['task_title']) ?></strong></td>
                                <?php if ($user_role !== 'Worker'): ?>
                                    <td><i class="bi bi-person-fill" style="color: var(--accent);"></i> <?= htmlspecialchars($row['worker_name'] ?? 'Unassigned') ?></td>
                                <?php endif; ?>
                                <td><span class="badge <?= strtolower($row['status']) ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                                <td><?= htmlspecialchars($row['notes'] ?? '—') ?></td>
                                <td><?= date('d M Y, h:i A', strtotime($row['updated_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layout/footer.php'; ?>