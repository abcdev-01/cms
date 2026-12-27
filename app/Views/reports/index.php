<?php

/**
 * @var array $reports
 * @var int $total
 * @var int $page
 * @var int $totalPages
 * @var string $search
 * @var bool $showOld
 * @var string $user_role
 * @var string $csrf_token
 */
require_once dirname(__DIR__) . '/layout/header.php';

$queryString = $_SERVER['QUERY_STRING'] ?? '';
$returnUrl = 'reports' . ($queryString ? '?' . $queryString : '');

// Build CSV URL preserving search + show_old
$csvParams = [];
if (!empty($_GET['q'])) $csvParams['q'] = $_GET['q'];
if (!empty($_GET['show_old'])) $csvParams['show_old'] = '1';
$csvQuery = $csvParams ? '?' . http_build_query($csvParams) : '';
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
        <span><i class="bi bi-search"></i> Search results for "<strong><?= htmlspecialchars($search) ?></strong>" — <?= $total ?> report<?= $total !== 1 ? 's' : '' ?> found</span>
        <a href="<?= BASE_URL ?>reports" class="btn btn-sm btn-outline">Clear</a>
    </div>
<?php endif; ?>

<!-- SHOW OLD RESOLVED FILTER CHIPS -->
<div class="filter-chips">
    <a href="<?= BASE_URL ?>reports<?= !empty($_GET['q']) ? '?q=' . urlencode($_GET['q']) : '' ?>"
        class="filter-chip <?= empty($showOld) ? 'active' : '' ?>">
        <i class="bi bi-inbox"></i> Active
    </a>
    <a href="<?= BASE_URL ?>reports?show_old=1<?= !empty($_GET['q']) ? '&q=' . urlencode($_GET['q']) : '' ?>"
        class="filter-chip <?= !empty($showOld) ? 'active' : '' ?>">
        <i class="bi bi-archive"></i> Show All
    </a>
</div>

<?php if (empty($showOld)): ?>
    <p class="text-muted" style="font-size: 0.85rem; margin-bottom: 16px;">
        <i class="bi bi-info-circle"></i> Resolved reports older than <strong>90 days</strong> are hidden.
        <a href="<?= BASE_URL ?>reports?show_old=1" style="color: var(--accent); text-decoration: underline;">Show all</a>
    </p>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h5>Inbox <span class="text-muted" style="font-weight: 400; font-size: 0.9rem;">(<?= $total ?> total)</span></h5>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>csv/reports<?= htmlspecialchars($csvQuery) ?>"
                class="btn btn-outline btn-sm" title="Export to CSV (opens in Excel)">
                <i class="bi bi-file-earmark-spreadsheet"></i> CSV
            </a>
            <a href="<?= BASE_URL ?>export/reports" class="btn btn-outline btn-sm" title="Export to PDF">
                <i class="bi bi-file-pdf"></i> PDF
            </a>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 40px;">
                            <input type="checkbox" id="selectAll" title="Select all"
                                style="width: 16px; height: 16px; cursor: pointer; vertical-align: middle;">
                        </th>
                        <th>From</th>
                        <th>Subject & Message</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($reports) === 0): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                <?php if (!empty($search)): ?>
                                    No reports match your search.
                                <?php elseif (!empty($showOld)): ?>
                                    No reports at all.
                                <?php else: ?>
                                    No active reports.
                                    <a href="<?= BASE_URL ?>reports?show_old=1" style="color: var(--accent); text-decoration: underline; margin-left: 4px;">Show all reports</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($reports as $row): ?>
                            <tr>
                                <td>
                                    <input type="checkbox" class="bulk-checkbox" value="<?= $row['report_id'] ?>"
                                        style="width: 16px; height: 16px; cursor: pointer; vertical-align: middle;">
                                </td>
                                <td><strong><?= htmlspecialchars($row['sender_name'] ?? 'Unknown') ?></strong></td>
                                <td>
                                    <strong><?= htmlspecialchars($row['subject']) ?></strong><br>
                                    <small class="text-muted"><?= htmlspecialchars($row['message']) ?></small><br>
                                    <?php if (!empty($row['attachment'])): ?>
                                        <a href="<?= BASE_URL ?>uploads/<?= htmlspecialchars($row['attachment']) ?>" target="_blank" class="badge completed mt-1 text-decoration-none">
                                            <i class="bi bi-paperclip"></i> View Attachment
                                        </a>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
                                <td>
                                    <span class="badge <?= $row['status'] === 'Open' ? 'pending' : 'completed' ?>"><?= $row['status'] ?></span>
                                </td>
                                <td>
                                    <?php if ($row['status'] === 'Open'): ?>
                                        <form method="POST" action="<?= BASE_URL ?>reports" style="display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                            <input type="hidden" name="report_id" value="<?= $row['report_id'] ?>">
                                            <button type="submit" name="action" value="resolve" class="btn btn-sm btn-primary" title="Mark as Resolved">
                                                <i class="bi bi-check-circle"></i> Resolve
                                            </button>
                                            <?php if ($user_role === 'Manager'): ?>
                                                <button type="submit" name="action" value="escalate" class="btn btn-sm btn-outline" title="Send to IT" onclick="return confirm('Escalate this to IT?')">
                                                    <i class="bi bi-arrow-up-circle"></i> Escalate
                                                </button>
                                            <?php endif; ?>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted" style="font-size: 0.85rem;">Handled</span>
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

<!-- BULK BAR -->
<div class="bulk-bar" id="bulkBar" style="display: none;">
    <span class="bulk-count"><strong id="selectedCount">0</strong> selected</span>
    <div class="bulk-actions">
        <button type="button" class="btn btn-sm btn-primary"
            data-bulk-action="resolve"
            data-confirm="Resolve {count} report(s)?">
            <i class="bi bi-check-circle"></i> Resolve
        </button>
        <?php if ($user_role === 'Manager'): ?>
            <button type="button" class="btn btn-sm btn-outline"
                data-bulk-action="escalate"
                data-confirm="Escalate {count} report(s) to IT?">
                <i class="bi bi-arrow-up-circle"></i> Escalate
            </button>
        <?php endif; ?>
        <?php if ($user_role === 'IT'): ?>
            <button type="button" class="btn btn-sm btn-outline bulk-delete"
                data-bulk-action="delete"
                data-confirm="Permanently delete {count} report(s)? This cannot be undone.">
                <i class="bi bi-trash"></i> Delete
            </button>
        <?php endif; ?>
        <button type="button" class="btn-icon" id="bulkClearBtn" title="Clear selection">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
</div>

<!-- BULK FORM -->
<form id="bulkForm" method="POST" action="<?= BASE_URL ?>reports/bulk" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
    <input type="hidden" name="bulk_action" value="">
    <input type="hidden" name="return_url" value="<?= htmlspecialchars($returnUrl) ?>">
</form>

<?php require_once dirname(__DIR__) . '/layout/footer.php'; ?>