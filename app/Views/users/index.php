<?php

/**
 * @var array $users
 * @var int $total
 * @var int $page
 * @var int $totalPages
 * @var string $search
 * @var string $user_role
 * @var string $csrf_token
 */
require_once dirname(__DIR__) . '/layout/header.php';

$queryString = $_SERVER['QUERY_STRING'] ?? '';
$returnUrl = 'users' . ($queryString ? '?' . $queryString : '');
$currentUserId = $_SESSION['user_id'] ?? 0;
?>

<?php if (isset($_SESSION['flash'])): ?>
    <div class='alert alert-<?= $_SESSION['flash']['type'] ?> alert-dismissible fade show' role='alert'>
        <?= $_SESSION['flash']['message'] ?>
        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
    </div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<?php if (!empty($search)): ?>
    <div class="alert" style="background: var(--accent-light); border: 1px solid var(--accent); color: var(--accent); display: flex; justify-content: space-between; align-items: center;">
        <span><i class="bi bi-search"></i> Search results for "<strong><?= htmlspecialchars($search) ?></strong>" — <?= $total ?> user<?= $total !== 1 ? 's' : '' ?> found</span>
        <a href="<?= BASE_URL ?>users" class="btn btn-sm btn-outline">Clear</a>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h5>System Users <span class="text-muted" style="font-weight: 400; font-size: 0.9rem;">(<?= $total ?> total)</span></h5>
        <button class="btn-add-icon" data-bs-toggle="offcanvas" data-bs-target="#addUserCanvas" title="Add User">
            <i class="bi bi-plus-lg"></i>
        </button>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 40px;">
                            <input type="checkbox" id="selectAll" title="Select all"
                                style="width: 16px; height: 16px; cursor: pointer; vertical-align: middle;">
                        </th>
                        <th>#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Joined</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($users) === 0): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <?= !empty($search) ? 'No users match your search.' : 'No users found.' ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $row): ?>
                            <?php
                            $isSelf = ((int)$row['user_id'] === (int)$currentUserId);
                            $canDeleteRow = !$isSelf && (
                                $user_role === 'IT' ||
                                ($user_role === 'Manager' && $row['role'] === 'Worker')
                            );
                            ?>
                            <tr>
                                <td>
                                    <input type="checkbox" class="bulk-checkbox" value="<?= $row['user_id'] ?>"
                                        <?= $isSelf ? 'disabled title="You cannot select yourself"' : '' ?>
                                        style="width: 16px; height: 16px; cursor: pointer; vertical-align: middle;">
                                </td>
                                <td><?= $row['user_id'] ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($row['full_name']) ?></strong>
                                    <?php if ($isSelf): ?>
                                        <span class="badge completed" style="font-size: 0.65rem; padding: 2px 6px; margin-left: 4px;">You</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($row['email']) ?></td>
                                <td>
                                    <?php if ($row['role'] === 'IT'): ?>
                                        <span class="badge blocked">IT Access</span>
                                    <?php elseif ($row['role'] === 'Manager'): ?>
                                        <span class="badge in-progress">Manager</span>
                                    <?php else: ?>
                                        <span class="badge completed">Worker</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
                                <td>
                                    <?php if ($canDeleteRow): ?>
                                        <form method="POST" action="<?= BASE_URL ?>users/delete/<?= $row['user_id'] ?>" onsubmit="return confirm('Delete user <?= htmlspecialchars(addslashes($row['full_name'])) ?>? This cannot be undone.')" style="display:inline">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                            <button type="submit" class="btn-icon" title="Delete user"><i class="bi bi-trash"></i></button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted" style="font-size: 0.85rem;">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php require dirname(__DIR__) . '/layout/pagination.php'; ?>
    </div>
</div>

<!-- BULK BAR -->
<div class="bulk-bar" id="bulkBar" style="display: none;">
    <span class="bulk-count"><strong id="selectedCount">0</strong> selected</span>
    <div class="bulk-actions">
        <button type="button" class="btn btn-sm btn-outline bulk-delete"
            data-bulk-action="delete"
            data-confirm="Delete {count} user(s)? Tasks assigned to them will become unassigned. This cannot be undone.">
            <i class="bi bi-trash"></i> Delete Selected
        </button>
        <button type="button" class="btn-icon" id="bulkClearBtn" title="Clear selection">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
</div>

<!-- BULK FORM -->
<form id="bulkForm" method="POST" action="<?= BASE_URL ?>users/bulk" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
    <input type="hidden" name="bulk_action" value="">
    <input type="hidden" name="return_url" value="<?= htmlspecialchars($returnUrl) ?>">
</form>

<!-- ADD USER DRAWER -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="addUserCanvas" style="width: 400px;">
    <div class="offcanvas-header">
        <h5><i class="bi bi-person-plus-fill text-success"></i> Add New User</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <form method="POST" action="<?= BASE_URL ?>users">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" name="full_name" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Temporary Password</label>
                <input type="text" name="password" class="form-control" required minlength="6">
            </div>
            <div class="mb-4">
                <label class="form-label">System Role</label>
                <select name="role" class="form-select" required>
                    <option value="Worker" selected>Worker (Standard Access)</option>
                    <?php if ($user_role === 'IT'): ?>
                        <option value="Manager">Manager (Add Workers & View Reports)</option>
                        <option value="IT">IT Admin (Full System Power)</option>
                    <?php endif; ?>
                </select>
            </div>
            <button type="submit" name="add_user" class="btn btn-primary w-100">Create User</button>
        </form>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layout/footer.php'; ?>