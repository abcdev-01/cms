<?php
session_start();
include("includes/connection.php");
if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit();
}

// Stats
$total_projects = pg_fetch_assoc(pg_query($conn, "SELECT COUNT(*) AS n FROM projects"))['n'];
$total_tasks = pg_fetch_assoc(pg_query($conn, "SELECT COUNT(*) AS n FROM tasks"))['n'];
$completed = pg_fetch_assoc(pg_query($conn, "SELECT COUNT(*) AS n FROM tasks WHERE status='Completed'"))['n'];
$pending = pg_fetch_assoc(pg_query($conn, "SELECT COUNT(*) AS n FROM tasks WHERE status='Pending' OR status='In Progress'"))['n'];

$recent_tasks = pg_query($conn, "SELECT t.task_title, p.project_name, u.full_name AS assigned_to, t.status
                                 FROM tasks t
                                 LEFT JOIN projects p ON t.project_id = p.project_id
                                 LEFT JOIN users u ON t.assigned_to = u.user_id
                                 ORDER BY t.created_at DESC LIMIT 8");

$page_title = "Dashboard";
$page_subtitle = "Overview of your projects and tasks";
$active_page = "dashboard";
include("includes/header.php");
?>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon projects"><i class="bi bi-folder-fill"></i></div>
    <div class="stat-info">
      <h3>
        <?= $total_projects ?>
      </h3>
      <p>Projects</p>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon tasks"><i class="bi bi-list-ul"></i></div>
    <div class="stat-info">
      <h3>
        <?= $total_tasks ?>
      </h3>
      <p>Total Tasks</p>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon completed"><i class="bi bi-check-circle-fill"></i></div>
    <div class="stat-info">
      <h3>
        <?= $completed ?>
      </h3>
      <p>Completed</p>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon pending"><i class="bi bi-clock-fill"></i></div>
    <div class="stat-info">
      <h3>
        <?= $pending ?>
      </h3>
      <p>Pending</p>
    </div>
  </div>
</div>

<div class="card-panel">
  <div class="card-panel-header">
    <h5><i class="bi bi-clock-history"></i> Recent Tasks</h5>
    <a href="tasks.php" class="btn btn-outline-primary btn-sm">View All</a>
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
          <?php if (pg_num_rows($recent_tasks) === 0): ?>
            <tr>
              <td colspan="4" class="table-empty"><i class="bi bi-inbox"></i> No tasks yet</td>
            </tr>
          <?php else:
            while ($row = pg_fetch_assoc($recent_tasks)): ?>
              <tr>
                <td><strong>
                    <?= htmlspecialchars($row['task_title']) ?>
                  </strong></td>
                <td>
                  <?= htmlspecialchars($row['project_name'] ?? '—') ?>
                </td>
                <td>
                  <?= htmlspecialchars($row['assigned_to'] ?? 'Unassigned') ?>
                </td>
                <td>
                  <span class="badge-status <?= strtolower($row['status']) ?>">
                    <?= htmlspecialchars($row['status']) ?>
                  </span>
                </td>
              </tr>
            <?php endwhile; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include("includes/footer.php"); ?>