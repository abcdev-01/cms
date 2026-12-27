<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;
use App\Models\PasswordReset;
use App\Core\Logger;
use App\Core\Mailer;
use App\Core\Database;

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

    /* ======================================================================
       FORGOT PASSWORD
       URL: /auth/forgot  (GET = form, POST = send email)
       ====================================================================== */

    public function forgot()
    {
        if (isset($_SESSION['user_id'])) $this->redirect('dashboard');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                die("CSRF validation failed.");
            }

            $email = trim($_POST['email'] ?? '');

            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Please enter a valid email address.'];
                $this->redirect('auth/forgot');
            }

            try {
                $userModel = new User();
                $user = $userModel->findByEmail($email);

                // Always show the same message — don't leak whether email exists
                $genericMessage = 'If that email is registered, we sent a reset link. Check your inbox (and spam folder).';

                if ($user) {
                    $resetModel = new PasswordReset();
                    $rawToken = $resetModel->createForUser((int)$user['user_id']);

                    $resetUrl = BASE_URL . 'auth/reset?token=' . $rawToken;

                    $subject = 'Reset your TaskFlow password';
                    $body = "
                        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                            <h2 style='color: #c2a578;'>TaskFlow</h2>
                            <p>Hello <strong>" . htmlspecialchars($user['full_name']) . "</strong>,</p>
                            <p>We received a request to reset your password. Click the button below to set a new password:</p>
                            <p style='margin: 30px 0; text-align: center;'>
                                <a href='" . htmlspecialchars($resetUrl) . "' 
                                   style='background: #1a1a1a; color: white; padding: 14px 28px; text-decoration: none; border-radius: 6px; display: inline-block;'>
                                    Reset Password
                                </a>
                            </p>
                            <p style='color: #666; font-size: 13px;'>This link expires in <strong>1 hour</strong>.</p>
                            <p style='color: #666; font-size: 13px;'>If you didn't request this, you can safely ignore this email.</p>
                            <hr style='border: none; border-top: 1px solid #eee; margin: 30px 0;'>
                            <p style='color: #999; font-size: 12px;'>If the button doesn't work, copy and paste this link:<br>
                                <span style='word-break: break-all;'>" . htmlspecialchars($resetUrl) . "</span>
                            </p>
                        </div>
                    ";

                    $sent = Mailer::send($user['email'], $user['full_name'], $subject, $body);

                    if (!$sent) {
                        error_log("Password reset email failed for user_id=" . $user['user_id']);

                        // Dev fallback — show link in flash on localhost
                        if (strpos(BASE_URL, 'localhost') !== false) {
                            $_SESSION['flash'] = [
                                'type' => 'warning',
                                'message' => "Email delivery failed.<br>
                                    <small style='color: #666;'>Dev link (localhost only — won't show in production):</small><br>
                                    <a href='$resetUrl' style='word-break: break-all; font-size: 0.85rem;'>$resetUrl</a>"
                            ];
                        } else {
                            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Could not send reset email. Please contact IT.'];
                        }
                    } else {
                        Logger::log("Password Reset Requested", "User: " . $user['full_name']);
                        $_SESSION['flash'] = ['type' => 'success', 'message' => $genericMessage];
                    }
                } else {
                    // Email not found — same generic message
                    $_SESSION['flash'] = ['type' => 'success', 'message' => $genericMessage];
                }
            } catch (\Exception $e) {
                error_log("Password reset error: " . $e->getMessage());
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'An error occurred. Please try again.'];
            }

            $this->redirect('auth/forgot');
        }

        $this->view('auth/forgot', [
            'csrf_token' => $this->getCsrfToken()
        ]);
    }

    /* ======================================================================
       RESET PASSWORD
       URL: /auth/reset?token=... (GET = form, POST = save new password)
       ====================================================================== */

    public function reset()
    {
        if (isset($_SESSION['user_id'])) $this->redirect('dashboard');

        $token = $_POST['token'] ?? $_GET['token'] ?? '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                die("CSRF validation failed.");
            }

            $newPassword = $_POST['password'] ?? '';
            $confirm = $_POST['confirm_password'] ?? '';

            if (strlen($newPassword) < 6) {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Password must be at least 6 characters.'];
                $this->redirect('auth/reset?token=' . urlencode($token));
            }

            if ($newPassword !== $confirm) {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Passwords do not match.'];
                $this->redirect('auth/reset?token=' . urlencode($token));
            }

            try {
                $resetModel = new PasswordReset();
                $userId = $resetModel->validateToken($token);

                if (!$userId) {
                    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Invalid or expired reset link. Please request a new one.'];
                    $this->redirect('auth');
                }

                $userModel = new User();
                $userModel->updatePassword($userId, $newPassword);
                $resetModel->markUsed($token);

                Logger::log("Password Reset Success", "User ID: " . $userId);

                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Password updated successfully. You can now log in.'];
                $this->redirect('auth');
            } catch (\Exception $e) {
                error_log("Password reset save error: " . $e->getMessage());
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'An error occurred. Please try again.'];
                $this->redirect('auth/forgot');
            }
        }

        // GET — validate token for UI hint
        $tokenValid = false;
        if (!empty($token)) {
            try {
                $resetModel = new PasswordReset();
                $tokenValid = ($resetModel->validateToken($token) !== null);
            } catch (\Exception $e) {
                error_log("Token validation error: " . $e->getMessage());
            }
        }

        $this->view('auth/reset', [
            'token' => $token,
            'tokenValid' => $tokenValid,
            'csrf_token' => $this->getCsrfToken()
        ]);
    }
}
