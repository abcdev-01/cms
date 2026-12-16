<?php

/**
 * @var array $logs
 * @var int $total
 * @var int $page
 * @var int $totalPages
 * @var string $search
 */
require_once dirname(__DIR__) . '/layout/header.php';
?>

<?php if (!empty($search)): ?>
    <div class="alert" style="background: var(--accent-light); border: 1px solid var(--accent); color: var(--accent); display: flex; justify-content: space-between; align-items: center;">
        <span><i class="bi bi-search"></i> Search results for "<strong><?= htmlspecialchars($search) ?></strong>" — <?= $total ?> log<?= $total !== 1 ? 's' : '' ?> found</span>
        <a href="<?= BASE_URL ?>logs" class="btn btn-sm btn-outline">Clear</a>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h5>
            <i class="bi bi-journal-text"></i> System Activity Log
            <span class="text-muted" style="font-weight: 400; font-size: 0.9rem;">(<?= $total ?> total)</span>
        </h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date &amp; Time</th>
                        <th>User</th>
                        <th>Role</th>
                        <th>Action</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($logs) === 0): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                <?= !empty($search) ? 'No logs match your search.' : 'No activity recorded yet.' ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td style="white-space: nowrap;"><?= date('d M Y, h:i A', strtotime($log['created_at'])) ?></td>
                                <td><strong><?= htmlspecialchars($log['full_name'] ?? 'System') ?></strong></td>
                                <td>
                                    <?php if ($log['role'] === 'IT'): ?>
                                        <span class="badge blocked">IT</span>
                                    <?php elseif ($log['role'] === 'Manager'): ?>
                                        <span class="badge in-progress">Manager</span>
                                    <?php else: ?>
                                        <span class="badge completed">Worker</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($log['action']) ?></td>
                                <td class="text-muted"><?= htmlspecialchars($log['details']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php require dirname(__DIR__) . '/layout/pagination.php'; ?>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layout/footer.php'; ?>