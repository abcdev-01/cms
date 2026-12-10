<?php

use App\Core\Database;

$notif_count = 0;
$notifications = [];
$user_role = $_SESSION['role'] ?? 'Worker';

try {
    $db = Database::getInstance();
    if ($user_role === 'Worker') {
        $stmt = $db->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND (status = 'Pending' OR status = 'In Progress')");
        $stmt->execute([$_SESSION['user_id']]);
        $notif_count = $stmt->fetchColumn();

        $stmt = $db->prepare("SELECT task_id, task_title FROM tasks WHERE assigned_to = ? AND (status = 'Pending' OR status = 'In Progress') ORDER BY created_at DESC LIMIT 5");
        $stmt->execute([$_SESSION['user_id']]);
        $notifications = $stmt->fetchAll();
    } else {
        $notif_count = $db->query("SELECT COUNT(*) FROM tasks WHERE status = 'Pending' OR status = 'In Progress'")->fetchColumn();
        $notif_stmt = $db->query("SELECT task_id, task_title FROM tasks WHERE status = 'Pending' OR status = 'In Progress' ORDER BY created_at DESC LIMIT 5");
        $notifications = $notif_stmt->fetchAll();
    }
} catch (PDOException $e) {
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

    <!-- UPDATED: Point to the new public/css folder -->
    <link rel="stylesheet" href="<?= BASE_URL ?>css/style.css?v=<?= time() ?>">
</head>

<body>
    <div class="app-wrapper">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-brand">
                <i class="bi bi-hexagon-fill"></i> TaskFlow
            </div>

            <nav class="sidebar-nav">
                <!-- UPDATED: Base URL instead of .php -->
                <a href="<?= BASE_URL ?>dashboard" class="nav-item <?= ($active_page ?? '') === 'dashboard' ? 'active' : '' ?>">
                    <i class="bi bi-grid-1x2-fill"></i> Dashboard
                </a>
                <a href="<?= BASE_URL ?>projects" class="nav-item <?= ($active_page ?? '') === 'projects' ? 'active' : '' ?>">
                    <i class="bi bi-folder2"></i> Projects
                </a>
                <a href="<?= BASE_URL ?>tasks" class="nav-item <?= ($active_page ?? '') === 'tasks' ? 'active' : '' ?>">
                    <i class="bi bi-check2-square"></i> Tasks
                </a>
                <a href="<?= BASE_URL ?>categories" class="nav-item <?= ($active_page ?? '') === 'categories' ? 'active' : '' ?>">
                    <i class="bi bi-tags"></i> Categories
                </a>
                <a href="<?= BASE_URL ?>progress" class="nav-item <?= ($active_page ?? '') === 'progress' ? 'active' : '' ?>">
                    <i class="bi bi-bar-chart"></i> Progress
                </a>

                <?php if ($user_role === 'Manager' || $user_role === 'IT'): ?>
                    <div style="font-size: 0.7rem; font-weight: 700; color: var(--text-light); text-transform: uppercase; margin: 16px 0 8px 12px; letter-spacing: 1px;">Admin Panel</div>
                    <a href="<?= BASE_URL ?>users" class="nav-item <?= ($active_page ?? '') === 'users' ? 'active' : '' ?>">
                        <i class="bi bi-people"></i> Manage Users
                    </a>
                    <a href="<?= BASE_URL ?>reports" class="nav-item <?= ($active_page ?? '') === 'reports' ? 'active' : '' ?>">
                        <i class="bi bi-exclamation-triangle"></i> Reports & Bugs
                    </a>
                <?php endif; ?>

                <?php if ($user_role === 'Worker'): ?>
                    <div style="font-size: 0.7rem; font-weight: 700; color: var(--text-light); text-transform: uppercase; margin: 16px 0 8px 12px; letter-spacing: 1px;">Support</div>
                    <a href="<?= BASE_URL ?>submit-report" class="nav-item <?= ($active_page ?? '') === 'submit-report' ? 'active' : '' ?>">
                        <i class="bi bi-bug"></i> Submit Bug/Report
                    </a>
                <?php endif; ?>
            </nav>

            <div class="sidebar-footer">
                <div style="padding: 10px; font-size: 0.8rem; color: var(--text-muted); border-bottom: 1px solid var(--border); margin-bottom: 10px;">
                    Role: <strong><?= htmlspecialchars($user_role) ?></strong>
                </div>
                <a href="<?= BASE_URL ?>auth/logout" class="nav-item">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </aside>

        <div class="main-wrapper" id="mainWrapper">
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
                    <input type="text" id="tableSearch" placeholder="Search records...">
                </div>

                <div class="nav-right">
                    <div class="dropdown">
                        <button class="nav-icon-btn" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-bell"></i>
                            <?php if ($notif_count > 0): ?>
                                <span class="notification-badge"><?= $notif_count ?></span>
                            <?php endif; ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end notification-dropdown">
                            <li class="dropdown-header">Pending Tasks (<?= $notif_count ?>)</li>
                            <?php if (count($notifications) === 0): ?>
                                <li><a class="dropdown-item text-muted text-center py-3" href="#">No pending tasks. 🎉</a></li>
                            <?php else: ?>
                                <?php foreach ($notifications as $notif): ?>
                                    <li><a class="dropdown-item" href="<?= BASE_URL ?>tasks"><i class="bi bi-circle-fill text-warning me-2" style="font-size: 0.5rem;"></i> <?= htmlspecialchars($notif['task_title']) ?></a></li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
                    </div>
                    <div class="user-pill">
                        <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['full_name'] ?? 'Admin') ?>&background=c2a578&color=fff" alt="User">
                        <span><?= htmlspecialchars($_SESSION['full_name'] ?? 'Admin') ?></span>
                    </div>
                </div>
            </header>
            <main class="page-content">