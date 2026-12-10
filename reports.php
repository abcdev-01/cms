<?php
require_once "includes/connection.php";
require_once "includes/functions.php";
require_role(['IT', 'Manager']);

$current_role = $_SESSION['role'];

// Handle Status Changes (Resolve or Escalate)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['report_id'])) {
    verify_csrf($_POST['csrf_token']);
    $report_id = (int)$_POST['report_id'];
    $action = $_POST['action'];

    try {
        if ($action === 'resolve') {
            $stmt = $pdo->prepare("UPDATE reports SET status = 'Resolved' WHERE report_id = ?");
            $stmt->execute([$report_id]);
            set_flash('success', "Report marked as resolved.");
        } elseif ($action === 'escalate' && $current_role === 'Manager') {
            $stmt = $pdo->prepare("UPDATE reports SET target_role = 'IT' WHERE report_id = ?");
            $stmt->execute([$report_id]);
            set_flash('success', "Report escalated to IT.");
        }
    } catch (PDOException $e) {
        set_flash('danger', "Failed to update report.");
    }
    header("Location: reports.php");
    exit();
}

// Fetch reports based on role
if ($current_role === 'IT') {
    $stmt = $pdo->query("SELECT r.*, u.full_name FROM reports r LEFT JOIN users u ON r.user_id = u.user_id WHERE target_role = 'IT' ORDER BY status ASC, created_at DESC");
} else {
    $stmt = $pdo->query("SELECT r.*, u.full_name FROM reports r LEFT JOIN users u ON r.user_id = u.user_id WHERE target_role = 'Manager' ORDER BY status ASC, created_at DESC");
}
$reports = $stmt->fetchAll();

$page_title = "Reports & Bugs";
$active_page = "reports";
include("includes/header.php");
?>

<?php display_flash(); ?>

<div class="card">
    <div class="card-header">
        <h5>Inbox (<?= count($reports) ?>)</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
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
                            <td colspan="5" class="text-center py-4 text-muted">Your inbox is empty.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($reports as $row): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($row['full_name'] ?? 'Unknown') ?></strong></td>
                                <td>
                                    <strong><?= htmlspecialchars($row['subject']) ?></strong><br>
                                    <small class="text-muted"><?= htmlspecialchars($row['message']) ?></small><br>
                                    <?php if (!empty($row['attachment'])): ?>
                                        <a href="uploads/<?= htmlspecialchars($row['attachment']) ?>" target="_blank" class="badge completed mt-1 text-decoration-none">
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
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
                                            <input type="hidden" name="report_id" value="<?= $row['report_id'] ?>">

                                            <button type="submit" name="action" value="resolve" class="btn btn-sm btn-primary" title="Mark as Resolved">
                                                <i class="bi bi-check-circle"></i> Resolve
                                            </button>

                                            <?php if ($current_role === 'Manager'): ?>
                                                <button type="submit" name="action" value="escalate" class="btn btn-sm btn-outline" title="I can't fix this, send to IT" onclick="return confirm('Escalate this technical issue to IT?')">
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
    </div>
</div>

<?php include("includes/footer.php"); ?>