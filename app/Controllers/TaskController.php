<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Task;

class TaskController extends Controller
{

    public function index()
    {
        if (!isset($_SESSION['user_id'])) $this->redirect('');

        $user_role = $_SESSION['role'];
        $userId = $_SESSION['user_id'];
        $taskModel = new Task();

        // Handle Add Task POST
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_task']) && $user_role !== 'Worker') {
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                die("CSRF validation failed.");
            }

            $data = [
                'title' => trim($_POST['task_title']),
                'desc' => trim($_POST['description']),
                'project_id' => !empty($_POST['project_id']) ? $_POST['project_id'] : null,
                'category_id' => !empty($_POST['category_id']) ? $_POST['category_id'] : null,
                'assigned_to' => !empty($_POST['assigned_to']) ? $_POST['assigned_to'] : null,
                'priority' => $_POST['priority'] ?? 'Medium',
                'status' => $_POST['status'] ?? 'Pending',
                'due_date' => !empty($_POST['due_date']) ? $_POST['due_date'] : null,
                'created_by' => $userId
            ];

            if ($taskModel->create($data)) {
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Task created successfully.'];
            } else {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Failed to create task.'];
            }
            $this->redirect('tasks');
        }

        // Fetch Data
        $tasks = $taskModel->getTasks($user_role, $userId);

        // Dropdowns for Managers/IT
        $projects = ($user_role !== 'Worker') ? $taskModel->getProjects() : [];
        $categories = ($user_role !== 'Worker') ? $taskModel->getCategories() : [];
        $workers = ($user_role !== 'Worker') ? $taskModel->getWorkers() : [];

        $this->view('tasks/index', [
            'tasks' => $tasks,
            'projects' => $projects,
            'categories' => $categories,
            'workers' => $workers,
            'user_role' => $user_role,
            'page_title' => 'Tasks',
            'active_page' => 'tasks',
            'csrf_token' => $this->getCsrfToken()
        ]);
    }

    public function delete($id = null)
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] === 'Worker') $this->redirect('tasks');

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id) {
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                die("CSRF validation failed.");
            }
            $taskModel = new Task();
            if ($taskModel->delete((int)$id)) {
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Task deleted.'];
            }
        }
        $this->redirect('tasks');
    }
}
