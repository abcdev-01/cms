<?php
require_once "includes/connection.php";
require_once "includes/functions.php";
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_project'])) {
    verify_csrf($_POST['csrf_token']);
    $name = trim($_POST['project_name']);
    $desc = trim($_POST['description']);
    $start = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
    $end = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
    $created_by = $_SESSION['user_id'];

    try {
        $stmt = $pdo->prepare("INSERT INTO projects (project_name, description, start_date, end_date, created_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $desc, $start, $end, $created_by]);
        set_flash('success', "Project added.");
    } catch (PDOException $e) {
        error_log("Project Add Error: " . $e->getMessage());
        set_flash('danger', "Failed to add project.");
    }
    header("Location: projects.php");
    exit();
}

$projects = $pdo->query("SELECT * FROM projects ORDER BY project_id DESC")->fetchAll();
$total = count($projects);

$page_title = "Projects";
$active_page = "projects";
include("includes/header.php");
?>

<?php display_flash(); ?>

<div class="card">
    <div class="card-header">
        <h5>All Projects (<?= $total ?>)</h5>
        <!-- THE NEW ADD BUTTON -->
        <button class="btn-add-icon" data-bs-toggle="offcanvas" data-bs-target="#addProjectCanvas" title="Add Project">
            <i class="bi bi-plus-lg"></i>
        </button>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($total === 0): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No projects yet</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($projects as $row): ?>
                            <tr>
                                <td><?= $row['project_id'] ?></td>
                                <td><strong><?= htmlspecialchars($row['project_name']) ?></strong></td>
                                <td><?= htmlspecialchars($row['description'] ?: '—') ?></td>
                                <td><?= $row['start_date'] ? date('d M Y', strtotime($row['start_date'])) : '—' ?></td>
                                <td><?= $row['end_date'] ? date('d M Y', strtotime($row['end_date'])) : '—' ?></td>
                                <td>
                                    <form method="POST" action="delete-project.php" onsubmit="return confirm('Delete this project?')" style="display:inline">
                                        <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">
                                        <input type="hidden" name="id" value="<?= $row['project_id'] ?>">
                                        <button type="submit" class="btn-icon"><i class="bi bi-trash"></i></button>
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

<!-- SLIDE-OUT DRAWER FOR ADD PROJECT (RIGHT SIDE) -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="addProjectCanvas" style="width: 400px;">
    <div class="offcanvas-header">
        <h5><i class="bi bi-folder-plus text-success"></i> New Project</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">

            <div class="mb-3">
                <label class="form-label">Project Name</label>
                <input type="text" name="project_name" class="form-control" required autofocus>
            </div>

            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="3"></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Start Date</label>
                <input type="date" name="start_date" class="form-control">
            </div>

            <div class="mb-4">
                <label class="form-label">End Date</label>
                <input type="date" name="end_date" class="form-control">
            </div>

            <button type="submit" name="add_project" class="btn btn-primary w-100">Create Project</button>
        </form>
    </div>
</div>

<?php include("includes/footer.php"); ?>