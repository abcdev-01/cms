<?php require_once dirname(__DIR__) . '/layout/header.php'; ?>

<div class="card">
    <div class="card-header">
        <h5>System Activity Log (Last 100 events)</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>User</th>
                        <th>Role</th>
                        <th>Action</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($logs) === 0): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">No activity recorded yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td style="white-space: nowrap;"><?= date('d M Y, h:i A', strtotime($log['created_at'])) ?></td>
                                <td><strong><?= htmlspecialchars($log['full_name'] ?? 'System') ?></strong></td>
                                <td><span class="badge <?= $log['role'] === 'IT' ? 'blocked' : ($log['role'] === 'Manager' ? 'in-progress' : 'completed') ?>"><?= $log['role'] ?></span></td>
                                <td><?= htmlspecialchars($log['action']) ?></td>
                                <td class="text-muted"><?= htmlspecialchars($log['details']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layout/footer.php'; ?>