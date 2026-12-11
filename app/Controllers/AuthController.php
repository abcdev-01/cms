<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;
use App\Core\Logger;

class AuthController extends Controller
{
    public function index()
    {
        if (isset($_SESSION['user_id'])) $this->redirect('dashboard');

        $this->view('auth/login', [
            'csrf_token' => $this->getCsrfToken()
        ]);
    }

    public function login()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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

                Logger::log("User Login", "User: " . $user['full_name']);

                $this->redirect('dashboard');
            } else {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Invalid email or password.'];
                $this->redirect('auth');
            }
        }
    }

    public function logout()
    {
        Logger::log("User Logout", "User: " . ($_SESSION['full_name'] ?? 'Unknown'));
        session_destroy();
        $this->redirect('home');
    }
}
