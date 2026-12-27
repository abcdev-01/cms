<?php

/**
 * @var array $task
 * @var array $comments
 * @var array $attachments
 * @var string $user_role
 * @var string $csrf_token
 */
require_once dirname(__DIR__) . '/layout/header.php';

$isOverdue = $task['due_date'] && strtotime($task['due_date']) < strtotime(date('Y-m-d')) && strtolower($task['status']) !== 'completed';
$currentUserId = $_SESSION['user_id'] ?? 0;

function fmtSize(int $bytes): string
{
    if ($bytes < 1024) return $bytes . ' B';
    if ($bytes < 1048576) return round($bytes / 1024, 1) . ' KB';
    return round($bytes / 1048576, 2) . ' MB';
}

function fileIcon(string $name): string
{
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $map = [
        'pdf' => 'bi-file-earmark-pdf',
        'doc' => 'bi-file-earmark-word',
        'docx' => 'bi-file-earmark-word',
        'xls' => 'bi-file-earmark-excel',
        'xlsx' => 'bi-file-earmark-excel',
        'zip' => 'bi-file-earmark-zip',
        'jpg' => 'bi-file-earmark-image',
        'jpeg' => 'bi-file-earmark-image',
        'png' => 'bi-file-earmark-image',
        'gif' => 'bi-file-earmark-image',
        'webp' => 'bi-file-earmark-image',
        'txt' => 'bi-file-earmark-text',
    ];
    return $map[$ext] ?? 'bi-file-earmark';
}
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
                    <i class="bi bi-arrow-repeat" title="Recurring" style="color: var(--accent); font-size: 0.9rem;"></i>
                <?php endif; ?>
                <?php if (!empty($task['parent_task_id'])): ?>
                    <a href="<?= BASE_URL ?>tasks/show/<?= $task['parent_task_id'] ?>"
                        title="Instance of recurring task #<?= $task['parent_task_id'] ?>"
                        style="color: var(--text-light); font-size: 0.9rem; text-decoration: none;">
                        <i class="bi bi-link-45deg"></i>
                    </a>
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
            <div class="task-meta-item"><span class="meta-label">Project</span><span class="meta-value"><?= htmlspecialchars($task['project_name'] ?? '—') ?></span></div>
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
            <div class="task-meta-item"><span class="meta-label">Created By</span><span class="meta-value"><?= htmlspecialchars($task['creator_name'] ?? 'Unknown') ?></span></div>
            <div class="task-meta-item"><span class="meta-label">Created</span><span class="meta-value"><?= date('d M Y, h:i A', strtotime($task['created_at'])) ?></span></div>
        </div>

        <?php if (!empty($task['description'])): ?>
            <div style="margin-top: 16px;">
                <h6 style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); margin-bottom: 8px;">Description</h6>
                <p style="white-space: pre-wrap; line-height: 1.6;"><?= htmlspecialchars($task['description']) ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- ATTACHMENTS -->
<div class="card mb-4" id="attachments">
    <div class="card-header">
        <h5><i class="bi bi-paperclip"></i> Attachments (<?= count($attachments) ?>)</h5>
    </div>
    <div class="card-body">
        <?php if (count($attachments) === 0): ?>
            <p class="text-muted mb-3" style="font-size: 0.9rem;">No attachments yet. Upload files to share documents, screenshots, or reports.</p>
        <?php else: ?>
            <div class="attachment-list mb-3">
                <?php foreach ($attachments as $a): ?>
                    <?php $canDel = ($user_role === 'IT' || $user_role === 'Manager' || (int)$a['user_id'] === (int)$currentUserId); ?>
                    <div class="attachment-item">
                        <div class="attachment-icon">
                            <i class="bi <?= fileIcon($a['filename']) ?>"></i>
                        </div>
                        <div class="attachment-info">
                            <a href="<?= BASE_URL ?>uploads/tasks/<?= htmlspecialchars($a['filename']) ?>" target="_blank" class="attachment-name">
                                <?= htmlspecialchars($a['original_name']) ?>
                            </a>
                            <div class="attachment-meta">
                                <?= fmtSize((int)$a['file_size']) ?>
                                • Uploaded by <strong><?= htmlspecialchars($a['uploader_name'] ?? 'Unknown') ?></strong>
                                • <?= date('d M Y, h:i A', strtotime($a['uploaded_at'])) ?>
                            </div>
                        </div>
                        <?php if ($canDel): ?>
                            <form method="POST" action="<?= BASE_URL ?>tasks/deleteAttachment/<?= $a['attachment_id'] ?>"
                                onsubmit="return confirm('Delete this attachment?')" style="display: inline;">
                                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                <button type="submit" class="btn-icon" title="Delete attachment"><i class="bi bi-trash"></i></button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <hr style="margin: 20px 0; border-color: var(--border);">

        <form method="POST" action="<?= BASE_URL ?>tasks/uploadAttachment/<?= $task['task_id'] ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <label class="form-label" style="font-weight: 600;">
                <i class="bi bi-cloud-upload"></i> Upload a file
            </label>
            <div class="d-flex gap-2 flex-wrap align-items-end">
                <input type="file" name="attachment" class="form-control" required style="flex: 1; min-width: 250px;"
                    accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.txt,.zip">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-upload"></i> Upload
                </button>
            </div>
            <small class="text-muted" style="display: block; margin-top: 6px;">
                Allowed: JPG, PNG, GIF, WEBP, PDF, DOC, DOCX, XLS, XLSX, TXT, ZIP — Max 10 MB
            </small>
        </form>
    </div>
</div>

<!-- COMMENTS -->
<div class="card" id="comments">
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
                        <div class="comment-text"><?= preg_replace('/@([a-zA-Z0-9._-]+)/', '<span class="mention">@$1</span>', htmlspecialchars($c['comment_text'])) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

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