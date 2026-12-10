<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;

class UserController extends Controller
{

    public function index()
    {
        if (!isset($_SESSION['user_id'])) $this->redirect('');

        $user_role = $_SESSION['role'];

        // Only IT and Manager can access Users page
        if ($user_role !== 'IT' && $user_role !== 'Manager') {
            $this->redirect('dashboard');
        }

        $userModel = new User();

        // Handle Add User
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                die("CSRF validation failed.");
            }

            $new_role = $_POST['role'];

            // Security: Managers can ONLY create Workers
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
                    $_SESSION['flash'] = ['type' => 'success', 'message' => 'User <strong>' . htmlspecialchars($data['full_name']) . '</strong> added successfully.'];
                } else {
                    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Error: Email is already in use.'];
                }
            }
            $this->redirect('users');
        }

        $users = $userModel->getUsersForRole($user_role);

        $this->view('users/index', [
            'users' => $users,
            'user_role' => $user_role,
            'page_title' => 'Manage Users',
            'active_page' => 'users',
            'csrf_token' => $this->getCsrfToken()
        ]);
    }
}
