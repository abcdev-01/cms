<?php
require_once "includes/connection.php";
require_once "includes/functions.php";
require_login();

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_report'])) {
    verify_csrf($_POST['csrf_token']);
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);
    $attachment = null;

    // Handle File Upload
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
        $filename = $_FILES['attachment']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $new_filename = uniqid('bug_') . '.' . $ext;
            $upload_dir = 'uploads/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

            if (move_uploaded_file($_FILES['attachment']['tmp_name'], $upload_dir . $new_filename)) {
                $attachment = $new_filename;
            }
        }
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO reports (user_id, target_role, subject, message, attachment) VALUES (?, 'Manager', ?, ?, ?)");
        $stmt->execute([$user_id, $subject, $message, $attachment]);
        set_flash('success', "Report submitted successfully with attachment.");
    } catch (PDOException $e) {
        error_log("Report Submit Error: " . $e->getMessage());
        set_flash('danger', "Failed to submit report.");
    }
    header("Location: submit_report.php");
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM reports WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$my_reports = $stmt->fetchAll();

$page_title = "Submit a Bug / Report";
$active_page = "submit_report";
include("includes/header.php");
?>

<?php display_flash(); ?>

<div class="dashboard-grid">
    <div class="card">
        <div class="card-header">
            <h5>Submit New Report</h5>
        </div>
        <div class="card-body">
            <!-- ADDED enctype FOR FILE UPLOADS -->
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
                <div class="mb-3">
                    <label class="form-label">Subject</label>
                    <input type="text" name="subject" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Details</label>
                    <textarea name="message" class="form-control" rows="4" required></textarea>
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
                            <?php if (!empty($r['attachment'])): ?>
                                <a href="uploads/<?= htmlspecialchars($r['attachment']) ?>" target="_blank" class="btn btn-sm btn-outline mt-1" style="font-size: 0.75rem; padding: 2px 8px;">
                                    <i class="bi bi-paperclip"></i> View Attachment
                                </a>
                            <?php endif; ?>
                            <br><small class="text-muted" style="font-size: 0.75rem;">Target: <?= $r['target_role'] ?> • <?= date('d M Y', strtotime($r['created_at'])) ?></small>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>