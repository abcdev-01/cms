<?php
session_start();
include("includes/connection.php");
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$success = $error = '';
$csrf_token = bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

// Update progress
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_progress'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']))
        die("CSRF validation failed.");
    $task_id = $_POST['task_id'];
    $status = $_POST['status'];
    $notes = trim($_POST['notes'] ?? '');

    // Update task status
    $res1 = pg_prepare($conn, "upd_task", "UPDATE tasks SET status = $1 WHERE task_id = $2");
    $res1 = pg_execute($conn, "upd_task", array($status, $task_id));
    // Insert progress record
    $res2 = pg_prepare($conn, "ins_prog", "INSERT INTO task_progress (task_id, status, notes) VALUES ($1, $2, $3)");
    $res2 = pg_execute($conn, "ins_prog", array($task_id, $status, $notes));
    if ($res1 && $res2)
        $success = "Progress updated successfully.";
    else
        $error = "Failed to update progress.";
}

// Fetch tasks for dropdown
$tasks = pg_query($conn, "SELECT t.task_id, t.task_title, p.project_name 
                          FROM tasks t LEFT JOIN projects p ON t.project_id = p.project_id
                          ORDER BY t.task_id DESC");

// Fetch progress history
$progress = pg_query(
    $conn,
    "SELECT tp.*, t.task_title, u.full_name AS assigned_to 
     FROM task_progress tp
     JOIN tasks t ON tp.task_id = t.task_id
     LEFT JOIN users u ON t.assigned_to = u.user_id
     ORDER BY tp.progress_id DESC"
);
$total = pg_num_rows($progress);

$page_title = "Task Progress";
$active_page = "task_progress";
include("includes/header.php");
?>

<div class="page-header">
    <h4><i class="bi bi-arrow-repeat text-primary me-2"></i>Task Progress</h4>
</div>
<?php if ($success): ?>
    <div class="alert alert-success">
        <?= $success ?>
    </div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<div class="card-panel">
    <div class="card-panel-header">
        <h5><i class="bi bi-pencil-square"></i> Update Progress</h5>
    </div>
    <div class="card-panel-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label">Task</label>
                    <select name="task_id" class="form-select" required>
                        <option value="">Select Task</option>
                        <?php while ($t = pg_fetch_assoc($tasks)): ?>
                            <option value="<?= $t['task_id'] ?>">
                                <?= htmlspecialchars($t['task_title']) . ' (' . htmlspecialchars($t['project_name'] ?? 'No project') . ')' ?>
                            </option>
                        <?php endwhile; ?>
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
                <button type="submit" name="update_progress" class="btn btn-success"><i class="bi bi-check-circle"></i>
                    Update</button>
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
                <?php else:
                    while ($row = pg_fetch_assoc($progress)): ?>
                        <tr>
                            <td>
                                <?= $row['progress_id'] ?>
                            </td>
                            <td><strong>
                                    <?= htmlspecialchars($row['task_title']) ?>
                                </strong></td>
                            <td><span class="badge-status <?= strtolower($row['status']) ?>">
                                    <?= htmlspecialchars($row['status']) ?>
                                </span></td>
                            <td>
                                <?= htmlspecialchars($row['notes'] ?? '—') ?>
                            </td>
                            <td>
                                <?= date('d M Y, h:i A', strtotime($row['updated_at'])) ?>
                            </td>
                        </tr>
                    <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include("includes/footer.php"); ?>