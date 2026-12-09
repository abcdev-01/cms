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
        ORDER BY t.created_at DESC LIMIT 6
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

<!-- Quick Actions -->
<div class="quick-actions">
  <h5>Quick Actions</h5>
  <p>Frequently used administrative functions</p>
  <div class="action-buttons">
    <a href="projects.php" class="btn-pill"><i class="bi bi-folder-plus"></i> New Project</a>
    <a href="tasks.php" class="btn-pill"><i class="bi bi-plus-square"></i> Add Task</a>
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

<!-- Bottom Grid -->
<div class="dashboard-grid">

  <!-- Left: Recent Tasks -->
  <div class="card">
    <div class="card-header">
      <h5>Recent Tasks</h5>
      <a href="tasks.php" class="btn btn-outline">View All</a>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Task</th>
              <th>Project</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($recent_tasks) === 0): ?>
              <tr>
                <td colspan="3" class="text-center py-4 text-muted">No tasks yet</td>
              </tr>
            <?php else: ?>
              <?php foreach ($recent_tasks as $row): ?>
                <tr>
                  <td><strong><?= htmlspecialchars($row['task_title']) ?></strong></td>
                  <td><?= htmlspecialchars($row['project_name'] ?? '—') ?></td>
                  <td><span class="badge <?= strtolower($row['status']) ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Right: Overview -->
  <div class="card">
    <div class="card-header">
      <h5>Task Overview</h5>
    </div>
    <div class="card-body">
      <p class="text-muted mb-2" style="font-size: 0.85rem;">Completion Rate</p>
      <?php
      $completion_rate = $total_tasks > 0 ? round(($completed / $total_tasks) * 100) : 0;
      ?>
      <div class="d-flex align-items-center gap-3 mb-4">
        <div class="progress flex-grow-1" style="height: 8px; border-radius: 4px; background: var(--bg-hover);">
          <div class="progress-bar" role="progressbar" style="width: <?= $completion_rate ?>%; background: var(--success); border-radius: 4px;" aria-valuenow="<?= $completion_rate ?>" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
        <strong style="font-size: 0.9rem;"><?= $completion_rate ?>%</strong>
      </div>

      <div class="d-flex justify-content-between py-2 border-bottom" style="font-size: 0.9rem;">
        <span class="text-muted">Total Tasks</span>
        <strong><?= $total_tasks ?></strong>
      </div>
      <div class="d-flex justify-content-between py-2 border-bottom" style="font-size: 0.9rem;">
        <span class="text-muted">Completed</span>
        <strong style="color: var(--success);"><?= $completed ?></strong>
      </div>
      <div class="d-flex justify-content-between py-2" style="font-size: 0.9rem;">
        <span class="text-muted">Pending / In Progress</span>
        <strong style="color: var(--text-muted);"><?= $pending ?></strong>
      </div>
    </div>
  </div>

</div>

<?php include("includes/footer.php"); ?>