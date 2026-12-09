<?php
require_once "includes/connection.php";
require_once "includes/functions.php";
require_role(['IT', 'Manager']);

$current_role = $_SESSION['role'];

// Handle Adding a User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    verify_csrf($_POST['csrf_token']);

    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $new_role = $_POST['role'];

    // Security: Managers can ONLY create Workers
    if ($current_role === 'Manager' && $new_role !== 'Worker') {
        set_flash('danger', "Security violation: Managers can only add Workers.");
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$full_name, $email, $password, $new_role]);
            set_flash('success', "User <strong>" . htmlspecialchars($full_name) . "</strong> added successfully.");
        } catch (PDOException $e) {
            if ($e->getCode() == 23505) { // PostgreSQL Unique violation
                set_flash('danger', "Error: Email is already in use.");
            } else {
                error_log("User Add Error: " . $e->getMessage());
                set_flash('danger', "Failed to add user.");
            }
        }
    }
    header("Location: users.php");
    exit();
}

// Fetch all users
// Fetch users based on role (IT sees everyone, Manager sees only Workers)
if ($current_role === 'IT') {
    $users = $pdo->query("SELECT user_id, full_name, email, role, created_at FROM users ORDER BY user_id DESC")->fetchAll();
} else {
    $users = $pdo->query("SELECT user_id, full_name, email, role, created_at FROM users WHERE role = 'Worker' ORDER BY user_id DESC")->fetchAll();
}

$page_title = "Manage Users";
$active_page = "users";
include("includes/header.php");
?>

<?php display_flash(); ?>

<div class="card">
    <div class="card-header">
        <h5>System Users (<?= count($users) ?>)</h5>
        <button class="btn-add-icon" data-bs-toggle="offcanvas" data-bs-target="#addUserCanvas" title="Add User">
            <i class="bi bi-plus-lg"></i>
        </button>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $row): ?>
                        <tr>
                            <td><?= $row['user_id'] ?></td>
                            <td><strong><?= htmlspecialchars($row['full_name']) ?></strong></td>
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
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- SLIDE-OUT DRAWER FOR ADD USER -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="addUserCanvas" style="width: 400px;">
    <div class="offcanvas-header">
        <h5><i class="bi bi-person-plus-fill text-success"></i> Add New User</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">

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
                    <?php if ($current_role === 'IT'): ?>
                        <option value="Manager">Manager (Add Users & View Reports)</option>
                        <option value="IT">IT Admin (Full System Power)</option>
                    <?php endif; ?>
                </select>
            </div>

            <button type="submit" name="add_user" class="btn btn-primary w-100">Create User</button>
        </form>
    </div>
</div>

<?php include("includes/footer.php"); ?>