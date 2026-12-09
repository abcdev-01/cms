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

        <div class="search-box">
          <i class="bi bi-search"></i>
          <!-- ADDED ID HERE FOR THE SEARCH SCRIPT -->
          <input type="text" id="tableSearch" placeholder="Search records...">
        </div>

        <div class="nav-right">
          <i class="bi bi-bell nav-icon"></i>
          <div class="user-pill">
            <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['full_name'] ?? 'Admin') ?>&background=c2a578&color=fff" alt="User">
            <span><?= htmlspecialchars($_SESSION['full_name'] ?? 'Admin') ?></span>
          </div>
        </div>
      </header>

      <!-- PAGE CONTENT -->
      <main class="page-content">