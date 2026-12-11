<?php

/** 
 * @var array $my_reports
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
    <div class="card">
        <div class="card-header">
            <h5>Submit New Report</h5>
        </div>
        <div class="card-body">
            <p class="text-muted mb-4" style="font-size: 0.9rem;">
                Use this form to report a bug, request a feature, or contact management.
                Your report will go directly to your Manager.
            </p>
            <!-- Form action has ?v= for cache busting -->
            <form method="POST" action="<?= BASE_URL ?>reports/submit?v=<?= time() ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                <div class="mb-3">
                    <label class="form-label">Subject</label>
                    <input type="text" name="subject" class="form-control" placeholder="e.g. Broken printer on 2nd floor" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Details</label>
                    <textarea name="message" class="form-control" rows="5" required></textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label">Attachment (Optional)</label>
                    <input type="file" name="attachment" class="form-control" accept="image/*,.pdf">
                    <small class="text-muted">Accepted: JPG, PNG, GIF, PDF</small>
                </div>

                <button type="submit" name="submit_report" class="btn btn-primary w-100">Send to Manager</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5>My Reports</h5>
        </div>
        <div class="card-body p-0">
            <ul class="list-group list-group-flush" style="max-height: 500px; overflow-y: auto;">
                <?php if (count($my_reports) === 0): ?>
                    <li class="list-group-item text-center text-muted py-4">No reports submitted yet.</li>
                <?php else: ?>
                    <?php foreach ($my_reports as $r): ?>
                        <li class="list-group-item" style="padding: 16px 20px;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong style="font-size: 0.9rem;"><?= htmlspecialchars($r['subject']) ?></strong>
                                <span class="badge <?= $r['status'] === 'Open' ? 'pending' : 'completed' ?>"><?= $r['status'] ?></span>
                            </div>
                            <p class="text-muted mb-1" style="font-size: 0.85rem;"><?= htmlspecialchars($r['message']) ?></p>
                            <?php if (!empty($r['attachment'])): ?>
                                <a href="<?= BASE_URL ?>uploads/<?= htmlspecialchars($r['attachment']) ?>" target="_blank" class="badge completed mt-1 text-decoration-none" style="font-size: 0.7rem;">
                                    <i class="bi bi-paperclip"></i> View Attachment
                                </a>
                            <?php endif; ?>
                            <br><small class="text-muted" style="font-size: 0.75rem;">
                                Target: <?= $r['target_role'] ?> • <?= date('d M Y', strtotime($r['created_at'])) ?>
                            </small>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layout/footer.php'; ?>