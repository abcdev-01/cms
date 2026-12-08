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

// Add task
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_task'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) die("CSRF validation failed.");
    $title = trim($_POST['task_title']);
    $desc = trim($_POST['description']);
    $project_id = !empty($_POST['project_id']) ? $_POST['project_id'] : null;
    $category_id = !empty($_POST['category_id']) ? $_POST['category_id'] : null;
    $assigned_to = !empty($_POST['assigned_to']) ? $_POST['assigned_to'] : null;
    $priority = $_POST['priority'] ?? 'Medium';
    $status = $_POST['status'] ?? 'Pending';
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
    $created_by = $_SESSION['user_id'];

    try {
        // 1. Insert the task
        $stmt = $pdo->prepare("
            INSERT INTO tasks (task_title, description, project_id, category_id, assigned_to, priority, status, due_date, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $result = $stmt->execute([$title, $desc, $project_id, $category_id, $assigned_to, $priority, $status, $due_date, $created_by]);
        
        if ($result) {
            $success = "Task <strong>" . htmlspecialchars($title) . "</strong> added.";
            
            // 2. Insert initial progress record
            // Fixed SQL injection risk here by using a prepared statement
            $progress_stmt = $pdo->prepare("INSERT INTO task_progress (task_id, status, notes) VALUES (currval('tasks_task_id_seq'), ?, 'Task created')");
            $progress_stmt->execute([$status]);
        } else {
            $error = "Failed to add task.";
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

try {
    // Fetch dropdown data
    $projects = $pdo->query("SELECT project_id, project_name FROM projects ORDER BY project_name")->fetchAll();
    $categories = $pdo->query("SELECT category_id, category_name FROM categories ORDER BY category_name")->fetchAll();
    $users = $pdo->query("SELECT user_id, full_name FROM users ORDER BY full_name")->fetchAll();

    // Fetch tasks
    $stmt = $pdo->query("
        SELECT t.*, p.project_name, c.category_name, u.full_name AS assigned_name
        FROM tasks t
        LEFT JOIN projects p ON t.project_id = p.project_id
        LEFT JOIN categories c ON t.category_id = c.category_id
        LEFT JOIN users u ON t.assigned_to = u.user_id
        ORDER BY t.task_id DESC
    ");
    $tasks = $stmt->fetchAll();
    $total = count($tasks);

} catch (PDOException $e) {
    die("Error loading tasks data: " . $e->getMessage());
}

$page_title = "Tasks";
$active_page = "tasks";
include("includes/header.php");
?>

<div class="page-header">
    <h4><i class="bi bi-list-ul text-primary me-2"></i>Tasks</h4>
    <p><?= $total ?> task<?= $total !== 1 ? 's' : '' ?> in the system</p>
</div>
<?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<!-- Add Task Form -->
<div class="card-panel">
    <div class="card-panel-header"><h5><i class="bi bi-plus-circle"></i> Add New Task</h5></div>
    <div class="card-panel-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Task Title</label>
                    <input type="text" name="task_title" class="form-control" placeholder="e.g. Fix login bug" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" placeholder="Details"></textarea>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Project</label>
                    <select name="project_id" class="form-select">
                        <option value="">None</option>
                        <?php foreach ($projects as $p): ?>
                            <option value="<?= $p['project_id'] ?>"><?= htmlspecialchars($p['project_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Category</label>
                    <select name="category_id" class="form-select">
                        <option value="">None</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['category_id'] ?>"><?= htmlspecialchars($c['category_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Assign To</label>
                    <select name="assigned_to" class="form-select">
                        <option value="">Unassigned</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= $u['user_id'] ?>"><?= htmlspecialchars($u['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Priority</label>
                    <select name="priority" class="form-select">
                        <option>Low</option>
                        <option selected>Medium</option>
                        <option>High</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option>Pending</option>
                        <option>In Progress</option>
                        <option>Completed</option>
                        <option>Blocked</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Due Date</label>
                    <input type="date" name="due_date" class="form-control">
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" name="add_task" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Add Task</button>
            </div>
        </form>
    </div>
</div>

<!-- Tasks Table -->
<div class="card-panel">
    <div class="card-panel-header"><h5><i class="bi bi-table"></i> All Tasks</h5></div>
    <div class="card-panel-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Title</th>
                        <th>Project</th>
                        <th>Category</th>
                        <th>Assigned To</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Due Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($total === 0): ?>
                        <tr><td colspan="9" class="table-empty"><i class="bi bi-clipboard-x"></i> No tasks yet</td></tr>
                    <?php else: ?>
                        <?php foreach ($tasks as $row): ?>
                        <tr>
                            <td><?= $row['task_id'] ?></td>
                            <td><strong><?= htmlspecialchars($row['task_title']) ?></strong></td>
                            <td><?= htmlspecialchars($row['project_name'] ?? '—') ?></td>
                            <td><span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:<?= htmlspecialchars($row['color'] ?? '#6c757d') ?>;margin-right:4px;"></span><?= htmlspecialchars($row['category_name'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($row['assigned_name'] ?? 'Unassigned') ?></td>
                            <td><span class="badge-status <?= strtolower($row['priority']) ?>"><?= htmlspecialchars($row['priority']) ?></span></td>
                            <td><span class="badge-status <?= strtolower($row['status']) ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                            <td><?= $row['due_date'] ? date('d M Y', strtotime($row['due_date'])) : '—' ?></td>
                            <td>
                                <form method="POST" action="delete_task.php" onsubmit="return confirm('Delete this task?')" style="display:inline">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                    <input type="hidden" name="id" value="<?= $row['task_id'] ?>">
                                    <button type="submit" class="btn-icon delete"><i class="bi bi-trash"></i></button>
                                </form>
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