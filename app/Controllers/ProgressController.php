<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Progress;

class ProgressController extends Controller
{

    public function index()
    {
        if (!isset($_SESSION['user_id'])) $this->redirect('');

        $user_role = $_SESSION['role'];
        $userId = $_SESSION['user_id'];
        $progressModel = new Progress();

        // Handle Progress Update
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_progress'])) {
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                die("CSRF validation failed.");
            }

            $taskId = (int)$_POST['task_id'];
            $status = $_POST['status'];
            $notes = trim($_POST['notes'] ?? '');

            if ($progressModel->updateProgress($taskId, $status, $notes, $user_role, $userId)) {
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Progress updated successfully.'];
            } else {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Failed to update. You may not have permission for this task.'];
            }
            $this->redirect('progress');
        }

        $tasks = $progressModel->getTasksForDropdown($user_role, $userId);
        $history = $progressModel->getProgressHistory($user_role, $userId);

        $this->view('progress/index', [
            'tasks' => $tasks,
            'history' => $history,
            'user_role' => $user_role,
            'page_title' => 'Task Progress',
            'active_page' => 'progress',
            'csrf_token' => $this->getCsrfToken()
        ]);
    }
}
