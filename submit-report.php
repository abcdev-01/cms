<?php
require_once "includes/connection.php";
require_once "includes/functions.php";
require_login();

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit-report'])) {
    verify_csrf($_POST['csrf_token']);
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);

    try {
        // Automatically targets the Manager by default
        $stmt = $pdo->prepare("INSERT INTO reports (user_id, target_role, subject, message) VALUES (?, 'Manager', ?, ?)");
        $stmt->execute([$user_id, $subject, $message]);
        set_flash('success', "Report submitted successfully. A Manager will review it shortly.");
    } catch (PDOException $e) {
        error_log("Report Submit Error: " . $e->getMessage());
        set_flash('danger', "Failed to submit report.");
    }
    header("Location: submit-report.php");
    exit();
}

// Fetch user's own reports
$stmt = $pdo->prepare("SELECT * FROM reports WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$my_reports = $stmt->fetchAll();

$page_title = "Submit a Bug / Report";
$active_page = "submit-report";
include("includes/header.php");
?>

<?php display_flash(); ?>

<div class="dashboard-grid">
    <!-- Left: Form -->
    <div class="card">
        <div class="card-header">
            <h5>Submit New Report</h5>
        </div>
        <div class="card-body">
            <p class="text-muted mb-4">Use this form to report a bug, request a feature, or contact management. Do not use this for critical technical emergencies—escalate those to IT.</p>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
                <div class="mb-3">
                    <label class="form-label">Subject</label>
                    <input type="text" name="subject" class="form-control" placeholder="e.g. Broken printer on 2nd floor" required>
                </div>
                <div class="mb-4">
                    <label class="form-label">Details</label>
                    <textarea name="message" class="form-control" rows="5" required></textarea>
                </div>
                <button type="submit" name="submit-report" class="btn btn-primary">Send to Manager</button>
            </form>
        </div>
    </div>

    <!-- Right: History -->
    <div class="card">
        <div class="card-header">
            <h5>My Reports</h5>
        </div>
        <div class="card-body p-0">
            <ul class="list-group list-group-flush">
                <?php if (count($my_reports) === 0): ?>
                    <li class="list-group-item text-center text-muted py-4">No reports submitted yet.</li>
                <?php else: ?>
                    <?php foreach ($my_reports as $r): ?>
                        <li class="list-group-item" style="padding: 16px 24px;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong><?= htmlspecialchars($r['subject']) ?></strong>
                                <span class="badge <?= $r['status'] === 'Open' ? 'pending' : 'completed' ?>"><?= $r['status'] ?></span>
                            </div>
                            <p class="text-muted mb-1" style="font-size: 0.85rem;"><?= htmlspecialchars($r['message']) ?></p>
                            <small class="text-muted" style="font-size: 0.75rem;">Target: <?= $r['target_role'] ?> • <?= date('d M Y', strtotime($r['created_at'])) ?></small>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>