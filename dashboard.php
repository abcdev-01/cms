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
$active_page = "dashboard";
include("includes/header.php");
?>

<?php display_flash(); ?>

<div class="page-header">
  <h4>Dashboard</h4>
  <p>Overview of your workspace</p>
</div>

<!-- Quick Actions -->
<div class="quick-actions-panel">
  <h5>Quick Actions</h5>
  <p>Frequently used administrative functions</p>
  <div class="actions-row">
    <a href="projects.php" class="btn-pill"><i class="bi bi-plus-circle"></i> Add Project</a>
    <a href="tasks.php" class="btn-pill"><i class="bi bi-check-square"></i> Add Task</a>
    <a href="categories.php" class="btn-pill"><i class="bi bi-tag"></i> Manage Categories</a>
    <a href="task_progress.php" class="btn-pill"><i class="bi bi-arrow-repeat"></i> Update Progress</a>
  </div>
</div>

<!-- Stats -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-header"><i class="bi bi-folder-fill"></i> Total Projects</div>
    <h3 class="stat-value"><?= htmlspecialchars($total_projects) ?></h3>
    <div class="stat-trend positive"><i class="bi bi-graph-up-arrow"></i> Active projects</div>
  </div>
  <div class="stat-card">
    <div class="stat-header"><i class="bi bi-list-task"></i> Total Tasks</div>
    <h3 class="stat-value"><?= htmlspecialchars($total_tasks) ?></h3>
    <div class="stat-trend positive"><i class="bi bi-graph-up-arrow"></i> In the system</div>
  </div>
  <div class="stat-card">
    <div class="stat-header"><i class="bi bi-check-circle-fill"></i> Completed</div>
    <h3 class="stat-value"><?= htmlspecialchars($completed) ?></h3>
    <div class="stat-trend positive"><i class="bi bi-graph-up-arrow"></i> Tasks finished</div>
  </div>
  <div class="stat-card">
    <div class="stat-header"><i class="bi bi-clock-fill"></i> Pending</div>
    <h3 class="stat-value"><?= htmlspecialchars($pending) ?></h3>
    <div class="stat-trend"><i class="bi bi-dash"></i> Needs attention</div>
  </div>
</div>

<!-- Recent Tasks -->
<div class="card-panel">
  <div class="card-panel-header">
    <h5>Recent Tasks</h5>
    <a href="tasks.php" class="btn btn-outline-primary btn-sm">View All</a>
  </div>
  <div class="card-panel-body p-0">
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
            <td colspan="4" class="text-center py-4 text-muted">No tasks yet</td>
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

<?php include("includes/footer.php"); ?>