<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;
use App\Core\Logger;

class ProfileController extends Controller
{

    public function index()
    {
        if (!isset($_SESSION['user_id'])) $this->redirect('');

        $userModel = new User();
        $user = $userModel->findById($_SESSION['user_id']);

        if (!$user) {
            session_destroy();
            $this->redirect('auth');
        }

        $this->view('profile/index', [
            'user' => $user,
            'page_title' => 'My Profile',
            'active_page' => 'profile',
            'csrf_token' => $this->getCsrfToken()
        ]);
    }

    public function updatePassword()
    {
        if (!isset($_SESSION['user_id'])) $this->redirect('');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('profile');
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            die("CSRF validation failed.");
        }

        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $userModel = new User();
        $user = $userModel->findById($_SESSION['user_id']);

        if (!$user || !password_verify($current, $user['password'])) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Current password is incorrect.'];
            $this->redirect('profile');
        }
        if ($new !== $confirm) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'New passwords do not match.'];
            $this->redirect('profile');
        }
        if (strlen($new) < 6) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Password must be at least 6 characters.'];
            $this->redirect('profile');
        }

        if ($userModel->updatePassword($_SESSION['user_id'], $new)) {
            Logger::log("Changed Password", "User: " . $_SESSION['full_name']);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Password changed successfully.'];
        } else {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Failed to change password.'];
        }
        $this->redirect('profile');
    }

    public function updateAvatar()
    {
        if (!isset($_SESSION['user_id'])) $this->redirect('');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('profile');
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            die("CSRF validation failed.");
        }

        if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Please select a file.'];
            $this->redirect('profile');
        }
        if ($_FILES['avatar']['size'] > 5 * 1024 * 1024) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'File too large. Max 5MB.'];
            $this->redirect('profile');
        }

        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Invalid file type. Allowed: JPG, PNG, GIF, WEBP.'];
            $this->redirect('profile');
        }

        $upload_dir = dirname(__DIR__, 2) . '/public/uploads/avatars/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

        $new_filename = 'avatar_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
        $target = $upload_dir . $new_filename;

        $userModel = new User();
        $user = $userModel->findById($_SESSION['user_id']);

        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $target)) {
            if (!empty($user['avatar'])) {
                $old_file = $upload_dir . $user['avatar'];
                if (file_exists($old_file)) unlink($old_file);
            }
            if ($userModel->updateAvatar($_SESSION['user_id'], $new_filename)) {
                Logger::log("Updated Avatar", "");
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Profile picture updated successfully.'];
            } else {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Failed to update avatar in database.'];
            }
        } else {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Failed to upload file.'];
        }
        $this->redirect('profile');
    }

    /**
     * Saves dark/light theme via fetch() from footer.js.
     * URL: /profile/theme  →  ProfileController::theme()
     */
    public function theme()
    {
        if (!isset($_SESSION['user_id'])) {
            http_response_code(403);
            exit('Unauthorized');
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed');
        }
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            http_response_code(403);
            exit('CSRF failed');
        }

        $theme = $_POST['theme'] ?? 'light';
        if (!in_array($theme, ['light', 'dark'], true)) $theme = 'light';

        $userModel = new User();
        $userModel->updateTheme($_SESSION['user_id'], $theme);

        http_response_code(200);
        echo 'OK';
        exit;
    }
}
