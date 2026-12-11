<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;

class AuthController extends Controller
{
    public function index()
    {
        if (isset($_SESSION['user_id'])) $this->redirect('dashboard');

        // Pass the CSRF token to the view
        $this->view('auth/login', [
            'csrf_token' => $this->getCsrfToken()
        ]);
    }

    public function login()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Verify CSRF token
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                die("CSRF validation failed.");
            }

            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            $userModel = new User();
            $user = $userModel->findByEmail($email);

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                $this->redirect('dashboard');
            } else {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Invalid email or password.'];
                $this->redirect('auth');
            }
        }
    }

    public function logout()
    {
        session_destroy();
        $this->redirect('home');
    }
}
