<?php

/**
 * @var array $task
 * @var array $comments
 * @var string $user_role
 * @var string $csrf_token
 */
require_once dirname(__DIR__) . '/layout/header.php';

$isOverdue = $task['due_date'] && strtotime($task['due_date']) < strtotime(date('Y-m-d')) && strtolower($task['status']) !== 'completed';
$currentUserId = $_SESSION['user_id'] ?? 0;
?>

<?php if (isset($_SESSION['flash'])): ?>
    <div class='alert alert-<?= $_SESSION['flash']['type'] ?> alert-dismissible fade show' role='alert'>
        <?= $_SESSION['flash']['message'] ?>
        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
    </div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<div class="mb-3">
    <a href="<?= BASE_URL ?>tasks" class="btn btn-outline btn-sm">
        <i class="bi bi-arrow-left"></i> Back to Tasks
    </a>
</div>

<!-- TASK DETAILS -->
<div class="card mb-4">
    <div class="card-header" style="flex-direction: column; align-items: flex-start; gap: 12px;">
        <div style="display: flex; justify-content: space-between; align-items: center; width: 100%; flex-wrap: wrap; gap: 12px;">
            <h5 style="margin: 0;">
                <span class="text-muted" style="font-weight: 400;">#<?= $task['task_id'] ?></span>
                <?= htmlspecialchars($task['task_title']) ?>
                <?php if (!empty($task['is_recurring'])): ?>
                    <i class="bi bi-arrow-repeat" title="Recurring: <?= htmlspecialchars($task['recurrence_type'] ?? '') ?> every <?= (int)($task['recurrence_interval'] ?? 1) ?>" style="color: var(--accent); font-size: 0.9rem;"></i>
                <?php endif; ?>
                <?php if (!empty($task['parent_task_id'])): ?>
                    <i class="bi bi-link-45deg" title="Instance of recurring task #<?= $task['parent_task_id'] ?>" style="color: var(--text-light); font-size: 0.9rem;"></i>
                <?php endif; ?>
            </h5>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <span class="badge <?= strtolower($task['priority']) ?>"><?= htmlspecialchars($task['priority']) ?></span>
                <span class="badge <?= strtolower($task['status']) ?>"><?= htmlspecialchars($task['status']) ?></span>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="task-detail-meta">
            <div class="task-meta-item">
                <span class="meta-label">Project</span>
                <span class="meta-value"><?= htmlspecialchars($task['project_name'] ?? '—') ?></span>
            </div>
            <div class="task-meta-item">
                <span class="meta-label">Category</span>
                <span class="meta-value">
                    <?php if ($task['category_name']): ?>
                        <span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:<?= htmlspecialchars($task['color'] ?? '#6c757d') ?>;margin-right:6px;"></span>
                        <?= htmlspecialchars($task['category_name']) ?>
                        <?php else: ?>—<?php endif; ?>
                </span>
            </div>
            <div class="task-meta-item">
                <span class="meta-label">Assigned To</span>
                <span class="meta-value">
                    <?php if ($task['assigned_name']): ?>
                        <i class="bi bi-person-fill" style="color: var(--accent);"></i> <?= htmlspecialchars($task['assigned_name']) ?>
                    <?php else: ?><span class="text-muted">Unassigned</span><?php endif; ?>
                </span>
            </div>
            <div class="task-meta-item">
                <span class="meta-label">Due Date</span>
                <span class="meta-value" style="<?= $isOverdue ? 'color: var(--danger); font-weight: 600;' : '' ?>">
                    <?= $task['due_date'] ? date('d M Y', strtotime($task['due_date'])) : '—' ?>
                    <?php if ($isOverdue): ?><i class="bi bi-exclamation-circle" title="Overdue"></i><?php endif; ?>
                </span>
            </div>
            <div class="task-meta-item">
                <span class="meta-label">Created By</span>
                <span class="meta-value"><?= htmlspecialchars($task['creator_name'] ?? 'Unknown') ?></span>
            </div>
            <div class="task-meta-item">
                <span class="meta-label">Created</span>
                <span class="meta-value"><?= date('d M Y, h:i A', strtotime($task['created_at'])) ?></span>
            </div>
            <?php if (!empty($task['is_recurring']) && !empty($task['next_recurrence_date'])): ?>
                <div class="task-meta-item">
                    <span class="meta-label">Next Recurrence</span>
                    <span class="meta-value"><?= date('d M Y', strtotime($task['next_recurrence_date'])) ?></span>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($task['description'])): ?>
            <div style="margin-top: 16px;">
                <h6 style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); margin-bottom: 8px;">Description</h6>
                <p style="white-space: pre-wrap; line-height: 1.6;"><?= htmlspecialchars($task['description']) ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- COMMENTS -->
<div class="card">
    <div class="card-header">
        <h5><i class="bi bi-chat-dots"></i> Comments (<?= count($comments) ?>)</h5>
    </div>
    <div class="card-body p-0">
        <?php if (count($comments) === 0): ?>
            <div class="text-center text-muted py-5">
                <i class="bi bi-chat-square-text" style="font-size: 2rem; display: block; margin-bottom: 8px; opacity: 0.4;"></i>
                No comments yet. Be the first to start the discussion.
            </div>
        <?php else: ?>
            <?php foreach ($comments as $c): ?>
                <?php
                $avatarPath = dirname(__DIR__, 3) . '/public/uploads/avatars/' . ($c['avatar'] ?? '');
                $hasAvatar = !empty($c['avatar']) && file_exists($avatarPath);
                $canDelete = ($user_role === 'IT' || (int)$c['user_id'] === (int)$currentUserId);
                ?>
                <div class="comment-item">
                    <?php if ($hasAvatar): ?>
                        <img src="<?= BASE_URL ?>uploads/avatars/<?= htmlspecialchars($c['avatar']) ?>" class="comment-avatar" alt="Avatar">
                    <?php else: ?>
                        <img src="https://ui-avatars.com/api/?name=<?= urlencode($c['full_name'] ?? 'User') ?>&background=c2a578&color=fff&size=64" class="comment-avatar" alt="Avatar">
                    <?php endif; ?>
                    <div class="comment-body">
                        <div class="comment-header">
                            <div>
                                <span class="comment-author"><?= htmlspecialchars($c['full_name'] ?? 'Unknown') ?></span>
                                <?php if (($c['role'] ?? '') === 'IT'): ?>
                                    <span class="badge blocked" style="font-size: 0.65rem; padding: 2px 6px;">IT</span>
                                <?php elseif (($c['role'] ?? '') === 'Manager'): ?>
                                    <span class="badge in-progress" style="font-size: 0.65rem; padding: 2px 6px;">Manager</span>
                                <?php endif; ?>
                                <span class="comment-meta"> • <?= date('d M Y, h:i A', strtotime($c['created_at'])) ?></span>
                            </div>
                            <?php if ($canDelete): ?>
                                <form method="POST" action="<?= BASE_URL ?>tasks/deleteComment/<?= $c['comment_id'] ?>" onsubmit="return confirm('Delete this comment?')" style="display: inline;">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                    <button type="submit" class="btn-icon" title="Delete comment" style="font-size: 0.85rem;">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                        <div class="comment-text"><?= htmlspecialchars($c['comment_text']) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- ADD COMMENT FORM -->
    <div class="card-body" style="border-top: 1px solid var(--border);">
        <form method="POST" action="<?= BASE_URL ?>tasks/addComment/<?= $task['task_id'] ?>">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <label class="form-label" style="font-weight: 600;">
                <i class="bi bi-chat-square-text"></i> Add a comment
            </label>
            <textarea name="comment_text" class="form-control mb-3" rows="3" placeholder="Write your comment..." required></textarea>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-send"></i> Post Comment
            </button>
        </form>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layout/footer.php'; ?>