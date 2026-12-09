<?php
require_once "includes/connection.php";
require_once "includes/functions.php";
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_progress'])) {
    verify_csrf($_POST['csrf_token']);

    $task_id = $_POST['task_id'];
    $status = $_POST['status'];
    $notes = trim($_POST['notes'] ?? '');

    try {
        // Start transaction
        $pdo->beginTransaction();

        $stmt1 = $pdo->prepare("UPDATE tasks SET status = ? WHERE task_id = ?");
        $stmt1->execute([$status, $task_id]);

        $stmt2 = $pdo->prepare("INSERT INTO task_progress (task_id, status, notes) VALUES (?, ?, ?)");
        $stmt2->execute([$task_id, $status, $notes]);

        // Commit changes if both queries succeed
        $pdo->commit();

        set_flash('success', "Progress updated successfully.");
    } catch (PDOException $e) {
        // Rollback changes if anything fails
        $pdo->rollBack();
        error_log("Progress Update Error: " . $e->getMessage());
        set_flash('danger', "Failed to update progress.");
    }
    header("Location: task_progress.php");
    exit();
}

try {
    $tasks = $pdo->query("
        SELECT t.task_id, t.task_title, p.project_name 
        FROM tasks t 
        LEFT JOIN projects p ON t.project_id = p.project_id 
        ORDER BY t.task_id DESC
    ")->fetchAll();

    $progress = $pdo->query("
        SELECT tp.*, t.task_title 
        FROM task_progress tp 
        JOIN tasks t ON tp.task_id = t.task_id 
        ORDER BY tp.progress_id DESC
    ")->fetchAll();

    $total = count($progress);
} catch (PDOException $e) {
    error_log("Task Progress Fetch Error: " . $e->getMessage());
    die("Error loading data.");
}

$page_title = "Task Progress";
$active_page = "task_progress";
include("includes/header.php");
?>

<?php display_flash(); ?>

<div class="card">
    <div class="card-header">
        <h5>Progress History (<?= $total ?>)</h5>
        <!-- THE NEW ADD/UPDATE BUTTON -->
        <button class="btn-add-icon" data-bs-toggle="offcanvas" data-bs-target="#updateProgressCanvas" title="Update Progress">
            <i class="bi bi-plus-lg"></i>
        </button>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Task</th>
                        <th>Status</th>
                        <th>Notes</th>
                        <th>Updated At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($total === 0): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">No progress records</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($progress as $row): ?>
                            <tr>
                                <td><?= $row['progress_id'] ?></td>
                                <td><strong><?= htmlspecialchars($row['task_title']) ?></strong></td>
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

<!-- SLIDE-OUT DRAWER FOR UPDATE PROGRESS -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="updateProgressCanvas" style="width: 400px;">
    <div class="offcanvas-header">
        <h5><i class="bi bi-arrow-repeat text-success"></i> Update Progress</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">

            <div class="mb-3">
                <label class="form-label">Select Task</label>
                <select name="task_id" class="form-select" required>
                    <option value="">Choose a task...</option>
                    <?php foreach ($tasks as $t): ?>
                        <option value="<?= $t['task_id'] ?>">
                            <?= htmlspecialchars($t['task_title']) ?> (<?= htmlspecialchars($t['project_name'] ?? 'No project') ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">New Status</label>
                <select name="status" class="form-select" required>
                    <option>Pending</option>
                    <option>In Progress</option>
                    <option>Completed</option>
                    <option>Blocked</option>
                </select>
            </div>

            <div class="mb-4">
                <label class="form-label">Notes (optional)</label>
                <input type="text" name="notes" class="form-control" placeholder="e.g. Started working on this">
            </div>

            <button type="submit" name="update_progress" class="btn btn-primary w-100">
                <i class="bi bi-check-circle me-1"></i> Save Update
            </button>
        </form>
    </div>
</div>

<?php include("includes/footer.php"); ?>