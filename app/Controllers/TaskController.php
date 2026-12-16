<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Task;
use App\Models\TaskComment;
use App\Core\Logger;
use App\Core\Mailer;
use App\Core\Database;

class TaskController extends Controller
{

    public function index()
    {
        if (!isset($_SESSION['user_id'])) $this->redirect('');

        $user_role = $_SESSION['role'];
        $userId = $_SESSION['user_id'];
        $taskModel = new Task();

        if (empty($_SESSION['recurrence_last_run']) || time() - $_SESSION['recurrence_last_run'] > 3600) {
            $taskModel->processRecurring();
            $_SESSION['recurrence_last_run'] = time();
        }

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
                'created_by' => $userId,
                'is_recurring' => !empty($_POST['is_recurring']),
                'recurrence_type' => $_POST['recurrence_type'] ?? null,
                'recurrence_interval' => (int)($_POST['recurrence_interval'] ?? 1),
                'recurrence_end_date' => !empty($_POST['recurrence_end_date']) ? $_POST['recurrence_end_date'] : null,
            ];

            if ($taskModel->create($data)) {
                Logger::log("Created Task", "Task: " . $data['title']);
                if (!empty($data['assigned_to'])) {
                    $db = Database::getInstance();
                    $stmt = $db->prepare("SELECT full_name, email FROM users WHERE user_id = ?");
                    $stmt->execute([$data['assigned_to']]);
                    $worker = $stmt->fetch();
                    if ($worker) {
                        Mailer::send(
                            $worker['email'],
                            $worker['full_name'],
                            "New Task Assigned: " . $data['title'],
                            "<div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                                <h2 style='color: #c2a578;'>TaskFlow</h2>
                                <p>Hello <strong>{$worker['full_name']}</strong>,</p>
                                <p>A new task has been assigned to you:</p>
                                <div style='background: #f4efe8; padding: 16px; border-radius: 8px; margin: 20px 0;'>
                                    <h3 style='margin: 0;'>{$data['title']}</h3>
                                    <p style='margin: 8px 0 0 0; color: #666;'>{$data['desc']}</p>
                                </div>
                                <p><strong>Priority:</strong> {$data['priority']}</p>
                                <p><strong>Due Date:</strong> " . ($data['due_date'] ?? 'Not set') . "</p>
                                <p style='margin-top: 30px;'>
                                    <a href='" . BASE_URL . "tasks' style='background: #1a1a1a; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px;'>View Task</a>
                                </p>
                            </div>"
                        );
                    }
                }
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Task created successfully.'];
            } else {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Failed to create task.'];
            }
            $this->redirect('tasks');
        }

        $perPage = 15;
        $page = max(1, (int)($_GET['page'] ?? 1));
        $search = trim($_GET['q'] ?? '');
        $dateFilter = trim($_GET['filter'] ?? '');
        $allowedFilters = ['overdue', 'today', 'week', 'month', 'no_due'];
        if (!in_array($dateFilter, $allowedFilters, true)) $dateFilter = '';

        $total = $taskModel->getTaskCount($user_role, $userId, $search, $dateFilter);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $tasks = $taskModel->getTasksPaginated($user_role, $userId, $perPage, $offset, $search, $dateFilter);
        $filterCounts = $taskModel->getFilterCounts($user_role, $userId);

        $taskIds = array_column($tasks, 'task_id');
        $commentModel = new TaskComment();
        $commentCounts = $commentModel->countsForTasks($taskIds);

        $projects = ($user_role !== 'Worker') ? $taskModel->getProjects() : [];
        $categories = ($user_role !== 'Worker') ? $taskModel->getCategories() : [];
        $workers = ($user_role !== 'Worker') ? $taskModel->getWorkers() : [];

        $this->view('tasks/index', [
            'tasks' => $tasks,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'perPage' => $perPage,
            'search' => $search,
            'dateFilter' => $dateFilter,
            'filterCounts' => $filterCounts,
            'commentCounts' => $commentCounts,
            'projects' => $projects,
            'categories' => $categories,
            'workers' => $workers,
            'user_role' => $user_role,
            'page_title' => 'Tasks',
            'active_page' => 'tasks',
            'csrf_token' => $this->getCsrfToken()
        ]);
    }

    public function show($id = null)
    {
        if (!isset($_SESSION['user_id']) || !$id) $this->redirect('tasks');
        $user_role = $_SESSION['role'];
        $userId = $_SESSION['user_id'];
        $taskModel = new Task();
        $commentModel = new TaskComment();
        $task = $taskModel->findWithDetails((int)$id);
        if (!$task) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Task not found.'];
            $this->redirect('tasks');
        }
        if ($user_role === 'Worker' && (int)$task['assigned_to'] !== $userId) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'You do not have access to this task.'];
            $this->redirect('tasks');
        }
        $comments = $commentModel->getByTask((int)$id);
        $this->view('tasks/view', [
            'task' => $task,
            'comments' => $comments,
            'user_role' => $user_role,
            'page_title' => 'Task #' . $task['task_id'],
            'active_page' => 'tasks',
            'csrf_token' => $this->getCsrfToken()
        ]);
    }

    public function addComment($id = null)
    {
        if (!isset($_SESSION['user_id']) || !$id) $this->redirect('tasks');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('tasks/show/' . $id);
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            die("CSRF validation failed.");
        }
        $user_role = $_SESSION['role'];
        $userId = $_SESSION['user_id'];
        $taskModel = new Task();
        $task = $taskModel->findWithDetails((int)$id);
        if (!$task) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Task not found.'];
            $this->redirect('tasks');
        }
        if ($user_role === 'Worker' && (int)$task['assigned_to'] !== $userId) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Access denied.'];
            $this->redirect('tasks');
        }
        $text = trim($_POST['comment_text'] ?? '');
        if ($text === '') {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Comment cannot be empty.'];
            $this->redirect('tasks/show/' . $id);
        }
        $commentModel = new TaskComment();
        if ($commentModel->add((int)$id, $userId, $text)) {
            Logger::log("Added Task Comment", "Task #{$id}: " . substr($text, 0, 60));
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Comment added.'];
        } else {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Failed to add comment.'];
        }
        $this->redirect('tasks/show/' . $id);
    }

    public function deleteComment($commentId = null)
    {
        if (!isset($_SESSION['user_id']) || !$commentId) $this->redirect('tasks');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('tasks');
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            die("CSRF validation failed.");
        }
        $commentModel = new TaskComment();
        $comment = $commentModel->findById((int)$commentId);
        if (!$comment) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Comment not found.'];
            $this->redirect('tasks');
        }
        $user_role = $_SESSION['role'];
        $userId = $_SESSION['user_id'];
        if ($user_role !== 'IT' && (int)$comment['user_id'] !== $userId) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'You can only delete your own comments.'];
            $this->redirect('tasks/show/' . $comment['task_id']);
        }
        if ($commentModel->delete((int)$commentId)) {
            Logger::log("Deleted Task Comment", "Comment ID: {$commentId}");
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Comment deleted.'];
        }
        $this->redirect('tasks/show/' . $comment['task_id']);
    }

    /**
     * BULK ACTIONS
     * URL: /tasks/bulk
     * POST: csrf_token, bulk_action (complete|in_progress|delete), task_ids[], return_url
     */
    public function bulk()
    {
        if (!isset($_SESSION['user_id'])) $this->redirect('');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('tasks');
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            die("CSRF validation failed.");
        }

        $user_role = $_SESSION['role'];
        $action = $_POST['bulk_action'] ?? '';
        $task_ids = $_POST['task_ids'] ?? [];
        $return_url = $_POST['return_url'] ?? 'tasks';

        // Sanitize return URL — must start with "tasks"
        if (!preg_match('/^tasks(\?[^\s]*)?$/', $return_url)) {
            $return_url = 'tasks';
        }

        // Role check — Workers can't bulk anything
        if ($user_role === 'Worker') {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Workers cannot perform bulk actions.'];
            $this->redirect($return_url);
        }

        if (empty($task_ids) || !is_array($task_ids) || !in_array($action, ['complete', 'in_progress', 'delete'], true)) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'No tasks selected or invalid action.'];
            $this->redirect($return_url);
        }

        $task_ids = array_filter(array_map('intval', $task_ids), fn($v) => $v > 0);
        if (empty($task_ids)) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'No valid task IDs provided.'];
            $this->redirect($return_url);
        }

        $taskModel = new Task();
        $count = 0;

        if ($action === 'delete') {
            foreach ($task_ids as $id) {
                if ($taskModel->delete($id)) $count++;
            }
            Logger::log("Bulk Deleted Tasks", "{$count} task(s) deleted");
            $_SESSION['flash'] = ['type' => 'success', 'message' => "Deleted <strong>{$count}</strong> task(s)."];
        } elseif ($action === 'complete') {
            foreach ($task_ids as $id) {
                if ($taskModel->updateStatus($id, 'Completed', 'Bulk status update by ' . ($_SESSION['full_name'] ?? 'user'))) $count++;
            }
            Logger::log("Bulk Completed Tasks", "{$count} task(s) marked Completed");
            $_SESSION['flash'] = ['type' => 'success', 'message' => "Marked <strong>{$count}</strong> task(s) as Completed."];
        } elseif ($action === 'in_progress') {
            foreach ($task_ids as $id) {
                if ($taskModel->updateStatus($id, 'In Progress', 'Bulk status update by ' . ($_SESSION['full_name'] ?? 'user'))) $count++;
            }
            Logger::log("Bulk In Progress", "{$count} task(s) marked In Progress");
            $_SESSION['flash'] = ['type' => 'success', 'message' => "Marked <strong>{$count}</strong> task(s) as In Progress."];
        }

        $this->redirect($return_url);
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
                Logger::log("Deleted Task", "Task ID: " . $id);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Task deleted.'];
            }
            $this->redirect('tasks');
        }
    }
}
