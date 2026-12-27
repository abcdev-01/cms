<?php

use App\Core\Database;

$notif_count = 0;
$notifications = [];
$reports_count = 0;
$report_notifications = [];
$mention_count = 0;
$mention_notifications = [];
$user_avatar = null;
$user_role = $_SESSION['role'] ?? 'Guest';
$is_logged_in = isset($_SESSION['user_id']);

$page_theme = 'light';
try {
    $db = Database::getInstance();

    if ($is_logged_in) {
        $stmt = $db->prepare("SELECT theme, avatar FROM users WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $row = $stmt->fetch();
        if ($row) {
            if (($row['theme'] ?? 'light') === 'dark') $page_theme = 'dark';
            $user_avatar = $row['avatar'];
        }

        try {
            $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = FALSE");
            $stmt->execute([(int)$_SESSION['user_id']]);
            $mention_count = (int) $stmt->fetchColumn();

            $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? AND is_read = FALSE ORDER BY created_at DESC LIMIT 5");
            $stmt->execute([(int)$_SESSION['user_id']]);
            $mention_notifications = $stmt->fetchAll();
        } catch (PDOException $e) {
        }
    }

    if ($user_role === 'Worker') {
        $stmt = $db->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND (status = 'Pending' OR status = 'In Progress')");
        $stmt->execute([$_SESSION['user_id'] ?? 0]);
        $notif_count = $stmt->fetchColumn();

        $stmt = $db->prepare("SELECT task_id, task_title FROM tasks WHERE assigned_to = ? AND (status = 'Pending' OR status = 'In Progress') ORDER BY created_at DESC LIMIT 5");
        $stmt->execute([$_SESSION['user_id'] ?? 0]);
        $notifications = $stmt->fetchAll();
    } elseif ($user_role === 'Manager' || $user_role === 'IT') {
        $notif_count = $db->query("SELECT COUNT(*) FROM tasks WHERE status = 'Pending' OR status = 'In Progress'")->fetchColumn();
        $notif_stmt = $db->query("SELECT task_id, task_title FROM tasks WHERE status = 'Pending' OR status = 'In Progress' ORDER BY created_at DESC LIMIT 5");
        $notifications = $notif_stmt->fetchAll();
    }

    if ($user_role === 'Manager' || $user_role === 'IT') {
        $stmt = $db->prepare("SELECT COUNT(*) FROM reports WHERE LOWER(target_role) = LOWER(?) AND (status IS NULL OR LOWER(status) != 'resolved')");
        $stmt->execute([$user_role]);
        $reports_count = (int) $stmt->fetchColumn();

        $stmt = $db->prepare("SELECT report_id, subject FROM reports WHERE LOWER(target_role) = LOWER(?) AND (status IS NULL OR LOWER(status) != 'resolved') ORDER BY created_at DESC LIMIT 5");
        $stmt->execute([$user_role]);
        $report_notifications = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    error_log("Header Error: " . $e->getMessage());
}

$total_badge = $notif_count + $reports_count + $mention_count;

$has_avatar = false;
if ($is_logged_in && !empty($user_avatar)) {
    $avatar_path = dirname(__DIR__, 3) . '/public/uploads/avatars/' . $user_avatar;
    $has_avatar = file_exists($avatar_path);
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$searchable_pages = ['projects', 'tasks', 'users', 'reports', 'logs'];
$show_search = $is_logged_in && in_array($active_page ?? '', $searchable_pages);
$current_path = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= htmlspecialchars($page_theme) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'TaskFlow' ?> — TaskFlow</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>css/style.css?v=<?= time() ?>">

    <script>
        window.TASKFLOW = {
            loggedIn: <?= $is_logged_in ? 'true' : 'false' ?>,
            baseUrl: '<?= BASE_URL ?>',
            csrfToken: '<?= $csrf_token ?>'
        };
    </script>
</head>

<body>
    <div class="app-wrapper">
        <aside class="sidebar" id="sidebar">
            <a href="<?= BASE_URL ?>dashboard" class="sidebar-brand" style="text-decoration: none; color: inherit; cursor: pointer;">
                <i class="bi bi-hexagon-fill"></i> TaskFlow
            </a>

            <nav class="sidebar-nav">
                <?php if ($is_logged_in): ?>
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
                        <a href="<?= BASE_URL ?>reports" class="nav-item <?= ($active_page ?? '') === 'reports' ? 'active' : '' ?>" style="display: flex; align-items: center;">
                            <i class="bi bi-exclamation-triangle"></i>
                            <span>Reports &amp; Bugs</span>
                            <?php if ($reports_count > 0): ?>
                                <span class="badge blocked ms-auto" style="font-size: 0.65rem; padding: 2px 8px;"><?= $reports_count ?></span>
                            <?php endif; ?>
                        </a>
                        <?php if ($user_role === 'IT'): ?>
                            <a href="<?= BASE_URL ?>logs" class="nav-item <?= ($active_page ?? '') === 'logs' ? 'active' : '' ?>">
                                <i class="bi bi-journal-text"></i> Activity Logs
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($user_role === 'Worker'): ?>
                        <div style="font-size: 0.7rem; font-weight: 700; color: var(--text-light); text-transform: uppercase; margin: 16px 0 8px 12px; letter-spacing: 1px;">Support</div>
                        <a href="<?= BASE_URL ?>reports/submit" class="nav-item <?= ($active_page ?? '') === 'submit-report' ? 'active' : '' ?>">
                            <i class="bi bi-bug"></i> Submit Bug/Report
                        </a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>" class="nav-item"><i class="bi bi-house-door"></i> Home</a>
                    <a href="<?= BASE_URL ?>page/privacy" class="nav-item <?= ($active_page ?? '') === 'privacy' ? 'active' : '' ?>"><i class="bi bi-shield-lock"></i> Privacy</a>
                    <a href="<?= BASE_URL ?>page/terms" class="nav-item <?= ($active_page ?? '') === 'terms' ? 'active' : '' ?>"><i class="bi bi-file-text"></i> Terms</a>
                    <a href="<?= BASE_URL ?>page/support" class="nav-item <?= ($active_page ?? '') === 'support' ? 'active' : '' ?>"><i class="bi bi-life-preserver"></i> Support</a>
                <?php endif; ?>
            </nav>

            <div class="sidebar-footer">
                <div style="padding: 10px; font-size: 0.8rem; color: var(--text-muted); border-bottom: 1px solid var(--border); margin-bottom: 10px;">
                    Role: <strong><?= htmlspecialchars($user_role) ?></strong>
                </div>
                <?php if ($is_logged_in): ?>
                    <a href="<?= BASE_URL ?>auth/logout" class="nav-item"><i class="bi bi-box-arrow-right"></i> Logout</a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>auth" class="nav-item" style="background: var(--accent-light); color: var(--accent); font-weight: 600;">
                        <i class="bi bi-box-arrow-in-right"></i> Login
                    </a>
                <?php endif; ?>
            </div>
        </aside>

        <div class="main-wrapper" id="mainWrapper">
            <header class="top-navbar">
                <div class="nav-left">
                    <button class="menu-btn" id="menuToggle"><i class="bi bi-list"></i></button>
                    <div class="nav-title"><i class="bi bi-grid-1x2"></i> <?= $page_title ?? 'TaskFlow' ?></div>
                </div>

                <?php if ($show_search): ?>
                    <form method="GET" action="<?= htmlspecialchars($current_path) ?>" class="search-box">
                        <i class="bi bi-search"></i>
                        <input type="text" name="q" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" placeholder="Search records...">
                    </form>
                <?php else: ?>
                    <div></div>
                <?php endif; ?>

                <div class="nav-right">
                    <?php if ($is_logged_in): ?>
                        <button class="nav-icon-btn" id="themeToggle" title="Toggle Dark Mode" type="button">
                            <i class="bi bi-moon-fill theme-icon-light"></i>
                            <i class="bi bi-sun-fill theme-icon-dark"></i>
                        </button>

                        <!-- FULLSCREEN TOGGLE -->
                        <button class="nav-icon-btn" id="fullscreenToggle" title="Toggle Fullscreen" type="button">
                            <i class="bi bi-fullscreen" id="fullscreenIcon"></i>
                        </button>

                        <div class="dropdown">
                            <button class="nav-icon-btn" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-bell"></i>
                                <?php if ($total_badge > 0): ?>
                                    <span class="notification-badge"><?= $total_badge ?></span>
                                <?php endif; ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end notification-dropdown" style="min-width: 320px;">

                                <?php if ($mention_count > 0): ?>
                                    <li class="dropdown-header">
                                        <i class="bi bi-at me-1" style="color: var(--accent);"></i> Mentions (<?= $mention_count ?>)
                                    </li>
                                    <?php foreach ($mention_notifications as $mn): ?>
                                        <li>
                                            <a class="dropdown-item" href="<?= BASE_URL ?>notifications/read/<?= $mn['notification_id'] ?>" style="white-space: normal;">
                                                <div style="display: flex; gap: 8px; align-items: flex-start;">
                                                    <i class="bi bi-chat-left-text-fill" style="color: var(--accent); font-size: 0.85rem; margin-top: 2px;"></i>
                                                    <div style="flex: 1;">
                                                        <div style="font-weight: 500; font-size: 0.85rem;"><?= htmlspecialchars($mn['title']) ?></div>
                                                        <?php if (!empty($mn['message'])): ?>
                                                            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 2px;">
                                                                <?= htmlspecialchars(mb_substr($mn['message'], 0, 60)) ?><?= mb_strlen($mn['message']) > 60 ? '…' : '' ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                    <li>
                                        <form method="POST" action="<?= BASE_URL ?>notifications/readAll" style="display: block;">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                            <button type="submit" class="dropdown-item text-center fw-bold" style="color: var(--accent); font-size: 0.8rem; background: none; border: none; width: 100%; padding: 8px 20px; cursor: pointer;">
                                                Mark all as read
                                            </button>
                                        </form>
                                    </li>
                                <?php endif; ?>

                                <?php if ($notif_count > 0): ?>
                                    <?php if ($mention_count > 0): ?><li>
                                            <hr class="dropdown-divider my-1">
                                        </li><?php endif; ?>
                                    <li class="dropdown-header">
                                        <i class="bi bi-check2-square me-1"></i> Pending Tasks (<?= $notif_count ?>)
                                    </li>
                                    <?php foreach ($notifications as $notif): ?>
                                        <li>
                                            <a class="dropdown-item" href="<?= BASE_URL ?>tasks">
                                                <i class="bi bi-circle-fill text-warning me-2" style="font-size: 0.5rem;"></i>
                                                <?= htmlspecialchars($notif['task_title']) ?>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                <?php endif; ?>

                                <?php if (($user_role === 'Manager' || $user_role === 'IT') && $reports_count > 0): ?>
                                    <?php if ($mention_count > 0 || $notif_count > 0): ?><li>
                                            <hr class="dropdown-divider my-1">
                                        </li><?php endif; ?>
                                    <li class="dropdown-header">
                                        <i class="bi bi-exclamation-triangle me-1 text-danger"></i> Open Reports (<?= $reports_count ?>)
                                    </li>
                                    <?php foreach ($report_notifications as $report): ?>
                                        <li>
                                            <a class="dropdown-item" href="<?= BASE_URL ?>reports" style="white-space: normal;">
                                                <i class="bi bi-bug-fill text-danger me-2" style="font-size: 0.6rem;"></i>
                                                <?= htmlspecialchars($report['subject']) ?>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                    <li>
                                        <a class="dropdown-item text-center fw-bold" href="<?= BASE_URL ?>reports" style="color: var(--accent); font-size: 0.85rem;">
                                            View All Reports →
                                        </a>
                                    </li>
                                <?php endif; ?>

                                <?php if ($total_badge === 0): ?>
                                    <li class="dropdown-header">Notifications</li>
                                    <li><a class="dropdown-item text-muted text-center py-3" href="#">You're all caught up! ✓</a></li>
                                <?php endif; ?>
                            </ul>
                        </div>

                        <a href="<?= BASE_URL ?>profile" class="user-pill" style="text-decoration: none;">
                            <?php if ($has_avatar): ?>
                                <img src="<?= BASE_URL ?>uploads/avatars/<?= htmlspecialchars($user_avatar) ?>?v=<?= time() ?>" alt="User" style="object-fit: cover;">
                            <?php else: ?>
                                <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['full_name'] ?? 'Admin') ?>&background=c2a578&color=fff" alt="User">
                            <?php endif; ?>
                            <span><?= htmlspecialchars($_SESSION['full_name'] ?? 'Admin') ?></span>
                        </a>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>auth" class="btn btn-primary btn-sm">Login</a>
                    <?php endif; ?>
                </div>
            </header>
            <main class="page-content">