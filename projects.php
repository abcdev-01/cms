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

// Add project
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_project'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("CSRF validation failed.");
    }
    $name = trim($_POST['project_name']);
    $desc = trim($_POST['description']);
    $start = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
    $end = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
    $created_by = $_SESSION['user_id'];

    $result = pg_prepare(
        $conn,
        "add_project",
        "INSERT INTO projects (project_name, description, start_date, end_date, created_by) VALUES ($1, $2, $3, $4, $5)"
    );
    $result = pg_execute($conn, "add_project", array($name, $desc, $start, $end, $created_by));
    if ($result) {
        $success = "Project <strong>" . htmlspecialchars($name) . "</strong> added successfully.";
    } else {
        $error = "Failed to add project.";
    }
}

// Fetch projects
$projects = pg_query($conn, "SELECT * FROM projects ORDER BY project_id DESC");
$total = pg_num_rows($projects);

$page_title = "Projects";
$page_subtitle = "Manage all projects";
$active_page = "projects";
include("includes/header.php");
?>

<div class="page-header">
    <div>
        <h4><i class="bi bi-folder text-primary me-2"></i>Projects</h4>
        <p>
            <?= $total ?> project
            <?= $total !== 1 ? 's' : '' ?> in the system
        </p>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><i class="bi bi-check-circle-fill me-2"></i>
        <?= $success ?>
    </div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><i class="bi bi-exclamation-circle-fill me-2"></i>
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<!-- Add Project Form -->
<div class="card-panel">
    <div class="card-panel-header">
        <h5><i class="bi bi-plus-circle-fill"></i> Add New Project</h5>
    </div>
    <div class="card-panel-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Project Name</label>
                    <input type="text" name="project_name" class="form-control" placeholder="e.g. Website Redesign"
                        required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" placeholder="Brief description"></textarea>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control">
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" name="add_project" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Add Project
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Projects Table -->
<div class="card-panel">
    <div class="card-panel-header">
        <h5><i class="bi bi-table"></i> All Projects</h5>
        <span class="text-muted">
            <?= $total ?> records
        </span>
    </div>
    <div class="card-panel-body p-0">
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
                            <td colspan="6" class="table-empty"><i class="bi bi-folder-x"></i> No projects yet</td>
                        </tr>
                    <?php else:
                        while ($row = pg_fetch_assoc($projects)): ?>
                            <tr>
                                <td>
                                    <?= $row['project_id'] ?>
                                </td>
                                <td><strong>
                                        <?= htmlspecialchars($row['project_name']) ?>
                                    </strong></td>
                                <td>
                                    <?= htmlspecialchars($row['description'] ?: '—') ?>
                                </td>
                                <td>
                                    <?= $row['start_date'] ? date('d M Y', strtotime($row['start_date'])) : '—' ?>
                                </td>
                                <td>
                                    <?= $row['end_date'] ? date('d M Y', strtotime($row['end_date'])) : '—' ?>
                                </td>
                                <td>
                                    <form method="POST" action="delete_project.php"
                                        onsubmit="return confirm('Delete this project?')" style="display:inline">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                        <input type="hidden" name="id" value="<?= $row['project_id'] ?>">
                                        <button type="submit" class="btn-icon delete"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>