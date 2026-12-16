<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Models\User;
use App\Core\Logger;

class UserController extends Controller {

    public function index() {
        if (!isset($_SESSION['user_id'])) $this->redirect('');

        $user_role = $_SESSION['role'];
        if ($user_role !== 'IT' && $user_role !== 'Manager') $this->redirect('dashboard');

        $userModel = new User();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                die("CSRF validation failed.");
            }

            $new_role = $_POST['role'];

            if ($user_role === 'Manager' && $new_role !== 'Worker') {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Security violation: Managers can only add Workers.'];
            } else {
                $data = [
                    'full_name' => trim($_POST['full_name']),
                    'email' => trim($_POST['email']),
                    'password' => $_POST['password'],
                    'role' => $new_role
                ];

                if ($userModel->createUser($data)) {
                    Logger::log("Created User", "Name: {$data['full_name']}, Role: {$data['role']}");
                    $_SESSION['flash'] = ['type' => 'success', 'message' => 'User <strong>' . htmlspecialchars($data['full_name']) . '</strong> added successfully.'];
                } else {
                    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Error: Email is already in use.'];
                }
            }
            $this->redirect('users');
        }

        $perPage = 15;
        $page = max(1, (int)($_GET['page'] ?? 1));
        $search = trim($_GET['q'] ?? '');
        $total = $userModel->getCountForRole($user_role, $search);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $users = $userModel->getPaginated($user_role, $perPage, $offset, $search);

        $this->view('users/index', [
            'users' => $users,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'search' => $search,
            'user_role' => $user_role,
            'page_title' => 'Manage Users',
            'active_page' => 'users',
            'csrf_token' => $this->getCsrfToken()
        ]);
    }

    public function delete($id = null) {
        if (!isset($_SESSION['user_id'])) $this->redirect('');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$id) $this->redirect('users');
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            die("CSRF validation failed.");
        }

        $user_role = $_SESSION['role'];
        $callerId = $_SESSION['user_id'];
        if ($user_role !== 'IT' && $user_role !== 'Manager') $this->redirect('dashboard');

        $userModel = new User();
        $ok = $userModel->delete((int)$id, $user_role, $callerId);

        if ($ok) {
            Logger::log("Deleted User", "User ID: " . $id);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'User deleted.'];
        } else {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Could not delete this user (you cannot delete yourself, or they have higher privileges).'];
        }
        $this->redirect('users');
    }

    public function bulk() {
        if (!isset($_SESSION['user_id'])) $this->redirect('');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('users');
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            die("CSRF validation failed.");
        }

        $user_role = $_SESSION['role'];
        $callerId = $_SESSION['user_id'];
        if ($user_role !== 'IT' && $user_role !== 'Manager') $this->redirect('dashboard');

        $action = $_POST['bulk_action'] ?? '';
        $ids = $_POST['ids'] ?? [];
        $return_url = $_POST['return_url'] ?? 'users';
        if (!preg_match('/^users(\?[^\s]*)?$/', $return_url)) $return_url = 'users';

        $ids = array_filter(array_map('intval', (array)$ids), fn($v) => $v > 0);
        if (empty($ids) || $action !== 'delete') {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'No users selected or invalid action.'];
            $this->redirect($return_url);
        }

        $userModel = new User();
        $count = $userModel->deleteMany($ids, $user_role, $callerId);

        if ($count > 0) {
            Logger::log("Bulk Deleted Users", "{$count} user(s) deleted");
            $_SESSION['flash'] = ['type' => 'success', 'message' => "Deleted <strong>{$count}</strong> user(s)."];
        } else {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'No users could be deleted. You cannot delete yourself or higher-privileged accounts.'];
        }
        $this->redirect($return_url);
    }
}