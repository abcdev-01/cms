<?php
require_once "includes/connection.php";
require_once "includes/functions.php";
require_login();

$user_role = $_SESSION['role'] ?? 'Worker';
$user_id = $_SESSION['user_id'];

// Handle Form (Only if not a worker)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_task']) && $user_role !== 'Worker') {
    verify_csrf($_POST['csrf_token']);
    $title = trim($_POST['task_title']);
    $desc = trim($_POST['description']);
    $project_id = !empty($_POST['project_id']) ? $_POST['project_id'] : null;
    $category_id = !empty($_POST['category_id']) ? $_POST['category_id'] : null;
    $assigned_to = !empty($_POST['assigned_to']) ? $_POST['assigned_to'] : null;
    $priority = $_POST['priority'] ?? 'Medium';
    $status = $_POST['status'] ?? 'Pending';
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
    $created_by = $user_id;

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO tasks (task_title, description, project_id, category_id, assigned_to, priority, status, due_date, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $desc, $project_id, $category_id, $assigned_to, $priority, $status, $due_date, $created_by]);
        $new_task_id = $pdo->lastInsertId();

        $progress_stmt = $pdo->prepare("INSERT INTO task_progress (task_id, status, notes) VALUES (?, ?, 'Task created')");
        $progress_stmt->execute([$new_task_id, $status]);

        $pdo->commit();
        set_flash('success', "Task added.");
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Task Add Error: " . $e->getMessage());
        set_flash('danger', "Failed to add task.");
    }
    header("Location: tasks.php");
    exit();
}

try {
    // Dropdowns only needed for Managers/IT
    if ($user_role !== 'Worker') {
        $projects = $pdo->query("SELECT project_id, project_name FROM projects ORDER BY project_name")->fetchAll();
        $categories = $pdo->query("SELECT category_id, category_name FROM categories ORDER BY category_name")->fetchAll();
        $users = $pdo->query("SELECT user_id, full_name FROM users WHERE role = 'Worker' ORDER BY full_name")->fetchAll();
    }

    // DATA SEGREGATION: Workers only see their tasks
    if ($user_role === 'Worker') {
        $stmt = $pdo->prepare("
            SELECT t.*, p.project_name, c.category_name, u.full_name AS assigned_name
            FROM tasks t
            LEFT JOIN projects p ON t.project_id = p.project_id
            LEFT JOIN categories c ON t.category_id = c.category_id
            LEFT JOIN users u ON t.assigned_to = u.user_id
            WHERE t.assigned_to = ?
            ORDER BY t.task_id DESC
        ");
        $stmt->execute([$user_id]);
        $tasks = $stmt->fetchAll();
    } else {
        $tasks = $pdo->query("
            SELECT t.*, p.project_name, c.category_name, u.full_name AS assigned_name
            FROM tasks t
            LEFT JOIN projects p ON t.project_id = p.project_id
            LEFT JOIN categories c ON t.category_id = c.category_id
            LEFT JOIN users u ON t.assigned_to = u.user_id
            ORDER BY t.task_id DESC
        ")->fetchAll();
    }

    $total = count($tasks);
} catch (PDOException $e) {
    error_log("Task Fetch Error: " . $e->getMessage());
    die("Error loading tasks.");
}

$page_title = "Tasks";
$active_page = "tasks";
include("includes/header.php");
?>

<?php display_flash(); ?>

<div class="card">
    <div class="card-header">
        <h5><?= $user_role === 'Worker' ? 'My Assigned Tasks' : 'All Tasks' ?> (<?= $total ?>)</h5>
        <?php if ($user_role !== 'Worker'): ?>
            <button class="btn-add-icon" data-bs-toggle="offcanvas" data-bs-target="#addTaskCanvas" title="Add Task">
                <i class="bi bi-plus-lg"></i>
            </button>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Title</th>
                        <th>Project</th>
                        <th>Category</th>
                        <!-- NEW: SHOW ASSIGNED TO COLUMN FOR MANAGERS AND IT -->
                        <?php if ($user_role !== 'Worker'): ?>
                            <th>Assigned To</th>
                        <?php endif; ?>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Due Date</th>
                        <?php if ($user_role !== 'Worker'): ?><th>Action</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($total === 0): ?>
                        <!-- Update colspan based on role -->
                        <tr>
                            <td colspan="<?= $user_role === 'Worker' ? '7' : '9' ?>" class="text-center py-4 text-muted">No tasks found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tasks as $row): ?>
                            <tr>
                                <td><?= $row['task_id'] ?></td>
                                <td><strong><?= htmlspecialchars($row['task_title']) ?></strong></td>
                                <td><?= htmlspecialchars($row['project_name'] ?? '—') ?></td>
                                <td><span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:<?= htmlspecialchars($row['color'] ?? '#6c757d') ?>;margin-right:4px;"></span><?= htmlspecialchars($row['category_name'] ?? '—') ?></td>

                                <!-- NEW: DISPLAY THE WORKER'S NAME -->
                                <?php if ($user_role !== 'Worker'): ?>
                                    <td>
                                        <?php if ($row['assigned_name']): ?>
                                            <i class="bi bi-person-fill" style="color: var(--accent);"></i> <?= htmlspecialchars($row['assigned_name']) ?>
                                        <?php else: ?>
                                            <span class="text-muted">Unassigned</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>

                                <td><span class="badge <?= strtolower($row['priority']) ?>"><?= htmlspecialchars($row['priority']) ?></span></td>
                                <td><span class="badge <?= strtolower($row['status']) ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                                <td><?= $row['due_date'] ? date('d M Y', strtotime($row['due_date'])) : '—' ?></td>
                                <?php if ($user_role !== 'Worker'): ?>
                                    <td>
                                        <form method="POST" action="delete_task.php" onsubmit="return confirm('Delete this task?')" style="display:inline">
                                            <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
                                            <input type="hidden" name="id" value="<?= $row['task_id'] ?>">
                                            <button type="submit" class="btn-icon"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ADD TASK DRAWER (Only visible to Managers/IT) -->
<?php if ($user_role !== 'Worker'): ?>
    <div class="offcanvas offcanvas-end" tabindex="-1" id="addTaskCanvas" style="width: 400px;">
        <div class="offcanvas-header">
            <h5><i class="bi bi-check-square-fill text-success"></i> New Task</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
                <div class="mb-3"><label class="form-label">Task Title</label><input type="text" name="task_title" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
                <div class="mb-3">
                    <label class="form-label">Project</label>
                    <select name="project_id" class="form-select">
                        <option value="">None</option><?php foreach ($projects as $p): ?><option value="<?= $p['project_id'] ?>"><?= htmlspecialchars($p['project_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Assign To (Worker)</label>
                    <select name="assigned_to" class="form-select">
                        <option value="">Unassigned</option><?php foreach ($users as $u): ?><option value="<?= $u['user_id'] ?>"><?= htmlspecialchars($u['full_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="row">
                    <div class="col-6 mb-3"><label class="form-label">Priority</label><select name="priority" class="form-select">
                            <option>Low</option>
                            <option selected>Medium</option>
                            <option>High</option>
                        </select></div>
                    <div class="col-6 mb-3"><label class="form-label">Status</label><select name="status" class="form-select">
                            <option>Pending</option>
                            <option>In Progress</option>
                            <option>Completed</option>
                        </select></div>
                </div>
                <div class="mb-4"><label class="form-label">Due Date</label><input type="date" name="due_date" class="form-control"></div>
                <button type="submit" name="add_task" class="btn btn-primary w-100">Create Task</button>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php include("includes/footer.php"); ?>