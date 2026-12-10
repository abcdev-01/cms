<?php
require_once "includes/connection.php";
require_once "includes/functions.php";
require_login();

$user_role = $_SESSION['role'] ?? 'Worker';
$user_id = $_SESSION['user_id'];

try {
  if ($user_role === 'Worker') {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ?");
    $stmt->execute([$user_id]);
    $total_tasks = $stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND status = 'Completed'");
    $stmt->execute([$user_id]);
    $completed = $stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND (status = 'Pending' OR status = 'In Progress')");
    $stmt->execute([$user_id]);
    $pending = $stmt->fetchColumn();
    $total_projects = $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn();

    $stmt = $pdo->prepare("SELECT t.task_title, p.project_name, t.status FROM tasks t LEFT JOIN projects p ON t.project_id = p.project_id WHERE t.assigned_to = ? ORDER BY t.created_at DESC LIMIT 6");
    $stmt->execute([$user_id]);
    $recent_tasks = $stmt->fetchAll();

    // Chart Data for Worker
    $chart_data = $pdo->prepare("SELECT status, COUNT(*) as count FROM tasks WHERE assigned_to = ? GROUP BY status");
    $chart_data->execute([$user_id]);
  } else {
    $total_projects = $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn();
    $total_tasks    = $pdo->query("SELECT COUNT(*) FROM tasks")->fetchColumn();
    $completed      = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status='Completed'")->fetchColumn();
    $pending        = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status='Pending' OR status='In Progress'")->fetchColumn();

    $recent_tasks = $pdo->query("SELECT t.task_title, p.project_name, t.status FROM tasks t LEFT JOIN projects p ON t.project_id = p.project_id ORDER BY t.created_at DESC LIMIT 6")->fetchAll();

    // Chart Data for Admin/Manager
    $chart_data = $pdo->query("SELECT status, COUNT(*) as count FROM tasks GROUP BY status");
  }

  // Prepare Chart Data
  $status_labels = [];
  $status_counts = [];
  $chart_colors = []; // NEW: Dynamic colors array

  // Define the exact colors for your statuses
  $color_map = [
    'Pending'     => '#f59e0b', // Warning Orange
    'In Progress' => '#3b82f6', // Info Blue
    'Completed'   => '#10b981', // Success Green
    'Blocked'     => '#ef4444'  // Danger Red
  ];

  while ($row = $chart_data->fetch()) {
    $status_labels[] = $row['status'];
    $status_counts[] = $row['count'];
    // Assign the mapped color, or gray if it's a new status we don't know
    $chart_colors[] = $color_map[$row['status']] ?? '#6b7280';
  }
} catch (PDOException $e) {
  die("Error: " . $e->getMessage());
}

$page_title = "Dashboard";
$active_page = "dashboard";
include("includes/header.php");
?>

<?php display_flash(); ?>

<div class="quick-actions">
  <h5>Quick Actions</h5>
  <p>Frequently used functions</p>
  <div class="action-buttons">
    <?php if ($user_role !== 'Worker'): ?>
      <a href="projects.php" class="btn-pill"><i class="bi bi-folder-plus"></i> New Project</a>
      <a href="tasks.php" class="btn-pill"><i class="bi bi-plus-square"></i> Add Task</a>
    <?php endif; ?>
    <a href="task-progress.php" class="btn-pill"><i class="bi bi-arrow-repeat"></i> Update Progress</a>
  </div>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-header"><i class="bi bi-folder-fill"></i> Total Projects</div>
    <h3 class="stat-value"><?= $total_projects ?></h3>
  </div>
  <div class="stat-card">
    <div class="stat-header"><i class="bi bi-list-task"></i> Total Tasks</div>
    <h3 class="stat-value"><?= $total_tasks ?></h3>
  </div>
  <div class="stat-card">
    <div class="stat-header"><i class="bi bi-check-circle-fill"></i> Completed</div>
    <h3 class="stat-value"><?= $completed ?></h3>
  </div>
  <div class="stat-card">
    <div class="stat-header"><i class="bi bi-clock-fill"></i> Pending</div>
    <h3 class="stat-value"><?= $pending ?></h3>
  </div>
</div>

<div class="dashboard-grid">
  <div class="card">
    <div class="card-header">
      <h5>Recent Tasks</h5><a href="tasks.php" class="btn btn-outline">View All</a>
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
            <?php foreach ($recent_tasks as $row): ?>
              <tr>
                <td><strong><?= htmlspecialchars($row['task_title']) ?></strong></td>
                <td><?= htmlspecialchars($row['project_name'] ?? '—') ?></td>
                <td><span class="badge <?= strtolower($row['status']) ?>"><?= htmlspecialchars($row['status']) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- NEW: CHART PANEL -->
  <div class="card">
    <div class="card-header">
      <h5>Task Analytics</h5>
    </div>
    <div class="card-body d-flex justify-content-center align-items-center">
      <div style="width: 100%; max-width: 250px;">
        <canvas id="taskChart"></canvas>
      </div>
    </div>
  </div>
</div>

<!-- Chart.js Script -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  document.addEventListener("DOMContentLoaded", function() {
    const ctx = document.getElementById('taskChart').getContext('2d');
    new Chart(ctx, {
      type: 'doughnut',
      data: {
        labels: <?= json_encode($status_labels) ?>,
        datasets: [{
          data: <?= json_encode($status_counts) ?>,
          backgroundColor: <?= json_encode($chart_colors) ?>,
          borderWidth: 0,
          hoverOffset: 4
        }]
      },
      options: {
        cutout: '70%',
        plugins: {
          legend: {
            position: 'bottom',
            labels: {
              boxWidth: 12,
              padding: 20
            }
          }
        }
      }
    });
  });
</script>

<?php include("includes/footer.php"); ?>