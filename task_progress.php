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

<div class="page-header">
    <h4><i class="bi bi-arrow-repeat text-primary me-2"></i>Task Progress</h4>
</div>
<?php display_flash(); ?>

<div class="card-panel">
    <div class="card-panel-header">
        <h5><i class="bi bi-pencil-square"></i> Update Progress</h5>
    </div>
    <div class="card-panel-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label">Task</label>
                    <select name="task_id" class="form-select" required>
                        <option value="">Select Task</option>
                        <?php foreach ($tasks as $t): ?>
                            <option value="<?= $t['task_id'] ?>">
                                <?= htmlspecialchars($t['task_title']) ?> (<?= htmlspecialchars($t['project_name'] ?? 'No project') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">New Status</label>
                    <select name="status" class="form-select" required>
                        <option>Pending</option>
                        <option>In Progress</option>
                        <option>Completed</option>
                        <option>Blocked</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Notes (optional)</label>
                    <input type="text" name="notes" class="form-control" placeholder="e.g. Started working on this">
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" name="update_progress" class="btn btn-success">
                    <i class="bi bi-check-circle"></i> Update
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card-panel">
    <div class="card-panel-header">
        <h5><i class="bi bi-clock-history"></i> Progress History</h5>
    </div>
    <div class="card-panel-body p-0">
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
                        <td colspan="5" class="table-empty">No progress records</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($progress as $row): ?>
                        <tr>
                            <td><?= $row['progress_id'] ?></td>
                            <td><strong><?= htmlspecialchars($row['task_title']) ?></strong></td>
                            <td><span class="badge-status <?= strtolower($row['status']) ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                            <td><?= htmlspecialchars($row['notes'] ?? '—') ?></td>
                            <td><?= date('d M Y, h:i A', strtotime($row['updated_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include("includes/footer.php"); ?>