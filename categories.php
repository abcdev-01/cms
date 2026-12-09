<?php
require_once "includes/connection.php";
require_once "includes/functions.php";
require_login();

try {
    $total_projects = $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn();
    $total_tasks    = $pdo->query("SELECT COUNT(*) FROM tasks")->fetchColumn();
    $completed      = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status='Completed'")->fetchColumn();
    $pending        = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status='Pending' OR status='In Progress'")->fetchColumn();

    $recent_tasks = $pdo->query("
        SELECT t.task_title, p.project_name, u.full_name AS assigned_to, t.status
        FROM tasks t
        LEFT JOIN projects p ON t.project_id = p.project_id
        LEFT JOIN users u ON t.assigned_to = u.user_id
        ORDER BY t.created_at DESC LIMIT 8
    ")->fetchAll();
} catch (PDOException $e) {
    error_log("Dashboard Error: " . $e->getMessage());
    die("Error loading dashboard data.");
}

$page_title = "Dashboard";
$page_subtitle = "Overview of your projects and tasks";
$active_page = "dashboard";
include("includes/header.php");
?>

<div class="stats-grid">
    <!-- Stat Cards (Same HTML as before) -->
    <div class="stat-card">
        <div class="stat-icon projects"><i class="bi bi-folder-fill"></i></div>
        <div class="stat-info">
            <h3><?= htmlspecialchars($total_projects) ?></h3>
            <p>Projects</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon tasks"><i class="bi bi-list-ul"></i></div>
        <div class="stat-info">
            <h3><?= htmlspecialchars($total_tasks) ?></h3>
            <p>Total Tasks</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon completed"><i class="bi bi-check-circle-fill"></i></div>
        <div class="stat-info">
            <h3><?= htmlspecialchars($completed) ?></h3>
            <p>Completed</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon pending"><i class="bi bi-clock-fill"></i></div>
        <div class="stat-info">
            <h3><?= htmlspecialchars($pending) ?></h3>
            <p>Pending</p>
        </div>
    </div>
</div>

<div class="card-panel">
    <div class="card-panel-header">
        <h5><i class="bi bi-clock-history"></i> Recent Tasks</h5><a href="tasks.php" class="btn btn-outline-primary btn-sm">View All</a>
    </div>
    <div class="card-panel-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Task</th>
                        <th>Project</th>
                        <th>Assigned To</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($recent_tasks) === 0): ?>
                        <tr>
                            <td colspan="4" class="table-empty"><i class="bi bi-inbox"></i> No tasks yet</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recent_tasks as $row): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($row['task_title']) ?></strong></td>
                                <td><?= htmlspecialchars($row['project_name'] ?? '—') ?></td>
                                <td><?= htmlspecialchars($row['assigned_to'] ?? 'Unassigned') ?></td>
                                <td><span class="badge-status <?= strtolower($row['status']) ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include("includes/footer.php"); ?>