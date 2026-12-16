<?php

/** 
 * @var array $user
 * @var string $csrf_token
 */
require_once dirname(__DIR__) . '/layout/header.php';
?>

<?php if (isset($_SESSION['flash'])): ?>
    <div class='alert alert-<?= $_SESSION['flash']['type'] ?> alert-dismissible fade show' role='alert'>
        <?= $_SESSION['flash']['message'] ?>
        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
    </div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<div class="dashboard-grid">

    <!-- LEFT: Avatar & Info -->
    <div class="card">
        <div class="card-header">
            <h5><i class="bi bi-person-circle"></i> Profile Picture</h5>
        </div>
        <div class="card-body text-center">
            <?php
            $avatarPath = dirname(__DIR__, 3) . '/public/uploads/avatars/' . ($user['avatar'] ?? '');
            $hasAvatar = !empty($user['avatar']) && file_exists($avatarPath);
            ?>

            <div class="mb-4">
                <?php if ($hasAvatar): ?>
                    <img src="<?= BASE_URL ?>uploads/avatars/<?= htmlspecialchars($user['avatar']) ?>?v=<?= time() ?>"
                        alt="Avatar"
                        style="width: 140px; height: 140px; border-radius: 50%; object-fit: cover; border: 4px solid var(--accent-light);">
                <?php else: ?>
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($user['full_name']) ?>&background=c2a578&color=fff&size=140"
                        alt="Avatar"
                        style="width: 140px; height: 140px; border-radius: 50%; border: 4px solid var(--accent-light);">
                <?php endif; ?>
            </div>

            <h4 style="font-weight: 600; margin-bottom: 4px;"><?= htmlspecialchars($user['full_name']) ?></h4>
            <p class="text-muted" style="font-size: 0.9rem; margin-bottom: 12px;"><?= htmlspecialchars($user['email']) ?></p>

            <?php if ($user['role'] === 'IT'): ?>
                <span class="badge blocked">IT Admin</span>
            <?php elseif ($user['role'] === 'Manager'): ?>
                <span class="badge in-progress">Manager</span>
            <?php else: ?>
                <span class="badge completed">Worker</span>
            <?php endif; ?>

            <hr style="margin: 24px 0;">

            <form method="POST" action="<?= BASE_URL ?>profile/updateAvatar" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                <label class="form-label text-start">Upload New Picture</label>
                <input type="file" name="avatar" class="form-control mb-2" accept="image/*" required>
                <small class="text-muted d-block mb-3 text-start">JPG, PNG, GIF, WEBP. Max 5MB.</small>

                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-upload"></i> Update Picture
                </button>
            </form>
        </div>
    </div>

    <!-- RIGHT: Password & Account Info -->
    <div class="card">
        <div class="card-header">
            <h5><i class="bi bi-shield-lock"></i> Security</h5>
        </div>
        <div class="card-body">

            <h6 style="font-weight: 600; margin-bottom: 8px;">Change Password</h6>
            <p class="text-muted mb-4" style="font-size: 0.85rem;">
                Choose a strong password. Minimum 6 characters.
            </p>

            <form method="POST" action="<?= BASE_URL ?>profile/updatePassword">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                <div class="mb-3">
                    <label class="form-label">Current Password</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">New Password</label>
                    <input type="password" name="new_password" class="form-control" required minlength="6">
                </div>

                <div class="mb-4">
                    <label class="form-label">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" required minlength="6">
                </div>

                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-check-circle"></i> Change Password
                </button>
            </form>

            <hr style="margin: 24px 0;">

            <h6 style="font-weight: 600; margin-bottom: 12px;">
                <i class="bi bi-info-circle"></i> Account Info
            </h6>
            <div class="d-flex justify-content-between py-2 border-bottom" style="font-size: 0.85rem;">
                <span class="text-muted">Member Since</span>
                <strong><?= date('F j, Y', strtotime($user['created_at'])) ?></strong>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom" style="font-size: 0.85rem;">
                <span class="text-muted">User ID</span>
                <strong>#<?= $user['user_id'] ?></strong>
            </div>
            <div class="d-flex justify-content-between py-2" style="font-size: 0.85rem;">
                <span class="text-muted">Role</span>
                <strong><?= htmlspecialchars($user['role']) ?></strong>
            </div>
        </div>
    </div>

</div>

<?php require_once dirname(__DIR__) . '/layout/footer.php'; ?>