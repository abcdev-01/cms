<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Notification;
use App\Core\Database;

class NotificationController extends Controller
{

    /**
     * GET /notifications/read/{id}
     * Marks notification as read, then redirects to its target link.
     */
    public function read($id = null)
    {
        if (!isset($_SESSION['user_id']) || !$id) $this->redirect('');

        $userId = (int) $_SESSION['user_id'];

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM notifications WHERE notification_id = ? AND user_id = ?");
        $stmt->execute([(int)$id, $userId]);
        $notif = $stmt->fetch();

        if (!$notif) {
            $this->redirect('dashboard');
        }

        $model = new Notification();
        $model->markAsRead((int)$id, $userId);

        // Validate link — must be a relative internal path
        $target = $notif['link'] ?? 'dashboard';
        if (!preg_match('/^[a-zA-Z0-9_\/-]+(\?[^\s]*)?(#[a-zA-Z0-9_-]+)?$/', $target)) {
            $target = 'dashboard';
        }

        $this->redirect($target);
    }

    /**
     * POST /notifications/readAll
     * Marks all unread notifications as read for current user.
     */
    public function readAll()
    {
        if (!isset($_SESSION['user_id'])) $this->redirect('');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('dashboard');
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            die("CSRF validation failed.");
        }

        $model = new Notification();
        $count = $model->markAllAsRead((int)$_SESSION['user_id']);

        $_SESSION['flash'] = ['type' => 'success', 'message' => "Marked <strong>{$count}</strong> notification(s) as read."];
        $this->redirect('dashboard');
    }
}
