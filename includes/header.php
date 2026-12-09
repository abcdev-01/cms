<?php
// Fetch notifications (Pending / In Progress tasks)
$notif_count = 0;
$notifications = [];

if (isset($pdo)) {
  try {
    // Get count of uncompleted tasks
    $notif_count = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'Pending' OR status = 'In Progress'")->fetchColumn();

    // Get the 5 most recent uncompleted tasks
    $notif_stmt = $pdo->query("SELECT task_id, task_title FROM tasks WHERE status = 'Pending' OR status = 'In Progress' ORDER BY created_at DESC LIMIT 5");
    $notifications = $notif_stmt->fetchAll();
  } catch (PDOException $e) {
    // Fail silently if no DB connection (e.g. on login page)
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $page_title ?? 'TaskFlow' ?> — TaskFlow</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

  <!-- CACHE BUSTER -->
  <link rel="stylesheet" href="style.css?v=<?= time() ?>">
</head>

<body>
  <div class="app-wrapper">

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
      <div class="sidebar-brand">
        <i class="bi bi-hexagon-fill"></i> TaskFlow
      </div>

      <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-item <?= ($active_page ?? '') === 'dashboard' ? 'active' : '' ?>">
          <i class="bi bi-grid-1x2-fill"></i> Dashboard
        </a>
        <a href="projects.php" class="nav-item <?= ($active_page ?? '') === 'projects' ? 'active' : '' ?>">
          <i class="bi bi-folder2"></i> Projects
        </a>
        <a href="tasks.php" class="nav-item <?= ($active_page ?? '') === 'tasks' ? 'active' : '' ?>">
          <i class="bi bi-check2-square"></i> Tasks
        </a>
        <a href="categories.php" class="nav-item <?= ($active_page ?? '') === 'categories' ? 'active' : '' ?>">
          <i class="bi bi-tags"></i> Categories
        </a>
        <a href="task_progress.php" class="nav-item <?= ($active_page ?? '') === 'task_progress' ? 'active' : '' ?>">
          <i class="bi bi-bar-chart"></i> Progress
        </a>
      </nav>

      <div class="sidebar-footer">
        <a href="logout.php" class="nav-item">
          <i class="bi bi-box-arrow-right"></i> Logout
        </a>
      </div>
    </aside>

    <!-- MAIN WRAPPER -->
    <div class="main-wrapper" id="mainWrapper">

      <!-- TOP NAVBAR -->
      <header class="top-navbar">
        <div class="nav-left">
          <button class="menu-btn" id="menuToggle">
            <i class="bi bi-list"></i>
          </button>
          <div class="nav-title">
            <i class="bi bi-grid-1x2"></i> <?= $page_title ?? 'Dashboard' ?>
          </div>
        </div>

        <!-- Hides search on Dashboard, shows on all other pages -->
        <?php if (($active_page ?? '') !== 'dashboard'): ?>
          <div class="search-box">
            <i class="bi bi-search"></i>
            <input type="text" id="tableSearch" placeholder="Search records...">
          </div>
        <?php endif; ?>

        <div class="nav-right">

          <!-- FUNCTIONAL NOTIFICATION BELL -->
          <div class="dropdown">
            <button class="nav-icon-btn" data-bs-toggle="dropdown" aria-expanded="false" title="Notifications">
              <i class="bi bi-bell"></i>
              <?php if ($notif_count > 0): ?>
                <span class="notification-badge"><?= $notif_count ?></span>
              <?php endif; ?>
            </button>

            <ul class="dropdown-menu dropdown-menu-end notification-dropdown">
              <li class="dropdown-header">Pending Tasks (<?= $notif_count ?>)</li>

              <?php if (count($notifications) === 0): ?>
                <li><a class="dropdown-item text-muted text-center py-3" href="#">No pending tasks. You're all caught up! 🎉</a></li>
              <?php else: ?>
                <?php foreach ($notifications as $notif): ?>
                  <li>
                    <a class="dropdown-item" href="tasks.php">
                      <i class="bi bi-circle-fill text-warning me-2" style="font-size: 0.5rem;"></i>
                      <?= htmlspecialchars($notif['task_title']) ?>
                    </a>
                  </li>
                <?php endforeach; ?>
                <li>
                  <hr class="dropdown-divider">
                </li>
                <li><a class="dropdown-item text-center fw-bold" href="tasks.php" style="color: var(--accent);">View All Tasks</a></li>
              <?php endif; ?>
            </ul>
          </div>

          <!-- USER PROFILE -->
          <div class="user-pill">
            <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['full_name'] ?? 'Admin') ?>&background=c2a578&color=fff" alt="User">
            <span><?= htmlspecialchars($_SESSION['full_name'] ?? 'Admin') ?></span>
          </div>
        </div>
      </header>

      <!-- PAGE CONTENT -->
      <main class="page-content">