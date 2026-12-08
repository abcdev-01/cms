<?php
/* Expects: $page_title, $active_page, $page_subtitle (optional) */
$page_subtitle = $page_subtitle ?? 'Task Management System';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>
    <?= htmlspecialchars($page_title) ?> — TaskFlow
  </title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="style.css">
</head>

<body>

  <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

  <aside class="sidebar" id="sidebar">
    <button class="sidebar-close" onclick="closeSidebar()">×</button>
    <div class="sidebar-brand">
      <div class="brand-icon"><i class="bi bi-list-task"></i></div>
      <div>
        <h4>TaskFlow</h4>
        <span>Task Management</span>
      </div>
    </div>
    <nav class="sidebar-nav">
      <div class="nav-section">Main</div>
      <a href="dashboard.php" class="<?= $active_page === 'dashboard' ? 'active' : '' ?>"><i
          class="bi bi-speedometer2"></i> Dashboard</a>
      <div class="nav-section">Manage</div>
      <a href="projects.php" class="<?= $active_page === 'projects' ? 'active' : '' ?>"><i class="bi bi-folder"></i>
        Projects</a>
      <a href="categories.php" class="<?= $active_page === 'categories' ? 'active' : '' ?>"><i class="bi bi-tags"></i>
        Categories</a>
      <a href="tasks.php" class="<?= $active_page === 'tasks' ? 'active' : '' ?>"><i class="bi bi-list-ul"></i>
        Tasks</a>
      <a href="task_progress.php" class="<?= $active_page === 'task_progress' ? 'active' : '' ?>"><i
          class="bi bi-arrow-repeat"></i> Progress</a>
      <div class="nav-section">Account</div>
      <a href="logout.php" class="logout-link"><i class="bi bi-box-arrow-right"></i> Logout</a>
    </nav>
    <div class="sidebar-footer">
      <div class="sidebar-user">
        <div class="avatar">
          <img src="assets/images/logo.jpg" alt="logo" onerror="this.style.display='none'">
        </div>
        <div>
          <div class="u-name">
            <?= htmlspecialchars($_SESSION['full_name'] ?? 'User') ?>
          </div>
          <div class="u-role">Administrator</div>
        </div>
      </div>
    </div>
  </aside>

  <div class="main-wrap">
    <header class="topbar">
      <button class="topbar-toggle" onclick="openSidebar()"><i class="bi bi-list"></i></button>
      <div class="topbar-info">
        <h5>
          <?= htmlspecialchars($page_title) ?>
        </h5>
        <p>
          <?= htmlspecialchars($page_subtitle) ?>
        </p>
      </div>
      <div class="topbar-right">
        <span class="topbar-name">
          <?= htmlspecialchars(explode(' ', $_SESSION['full_name'] ?? 'User')[0]) ?>
        </span>
        <div class="topbar-avatar"><img src="assets/images/logo.jpg" alt="logo" onerror="this.style.display='none'">
        </div>
      </div>
    </header>
    <main class="page-content">