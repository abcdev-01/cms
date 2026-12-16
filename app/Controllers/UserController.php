<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;
use App\Core\Logger;

class UserController extends Controller
{

    public function index()
    {
        if (!isset($_SESSION['user_id'])) $this->redirect('');

        $user_role = $_SESSION['role'];
        if ($user_role !== 'IT' && $user_role !== 'Manager') $this->redirect('dashboard');

        $userModel = new User();

        // Handle Add User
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
            'search' => $search,
            'totalPages' => $totalPages,
            'user_role' => $user_role,
            'page_title' => 'Manage Users',
            'active_page' => 'users',
            'csrf_token' => $this->getCsrfToken()
        ]);
    }
}
