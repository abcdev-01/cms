<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;

class AuthController extends Controller
{
    public function index()
    {
        if (isset($_SESSION['user_id'])) $this->redirect('dashboard');
        $this->view('auth/login');
    }

    public function login()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $userModel = new User();
            $user = $userModel->findByEmail(trim($_POST['email']));

            if ($user && password_verify($_POST['password'], $user['password'])) {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                $this->redirect('dashboard');
            } else {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Invalid credentials.'];
                $this->redirect('');
            }
        }
    }

    public function logout()
    {
        session_destroy();
        $this->redirect('');
    }
}
