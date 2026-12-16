<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Project;
use App\Core\Logger;

class ProjectController extends Controller
{

    public function index()
    {
        if (!isset($_SESSION['user_id'])) $this->redirect('');

        $user_role = $_SESSION['role'];
        $projectModel = new Project();

        // Handle Add Project
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_project']) && $user_role !== 'Worker') {
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                die("CSRF validation failed.");
            }

            $data = [
                'name' => trim($_POST['project_name']),
                'desc' => trim($_POST['description']),
                'start_date' => !empty($_POST['start_date']) ? $_POST['start_date'] : null,
                'end_date' => !empty($_POST['end_date']) ? $_POST['end_date'] : null,
                'created_by' => $_SESSION['user_id']
            ];

            if ($projectModel->create($data)) {
                Logger::log("Created Project", "Project: " . $data['name']);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Project created successfully.'];
            } else {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Failed to create project.'];
            }
            $this->redirect('projects');
        }

        // Pagination + Search
        $perPage = 15;
        $page = max(1, (int)($_GET['page'] ?? 1));
        $search = trim($_GET['q'] ?? '');
        $total = $projectModel->getCount($search);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $projects = $projectModel->getPaginated($perPage, $offset, $search);

        $this->view('projects/index', [
            'projects' => $projects,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'search' => $search,
            'user_role' => $user_role,
            'page_title' => 'Projects',
            'active_page' => 'projects',
            'csrf_token' => $this->getCsrfToken()
        ]);
    }

    public function delete($id = null)
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] === 'Worker') {
            $this->redirect('projects');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id) {
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                die("CSRF validation failed.");
            }

            $projectModel = new Project();
            if ($projectModel->delete((int)$id)) {
                Logger::log("Deleted Project", "Project ID: " . $id);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Project deleted.'];
            } else {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Failed to delete project.'];
            }
            $this->redirect('projects');
        }
        $this->redirect('projects');
    }
    public function bulk()
    {
        if (!isset($_SESSION['user_id'])) $this->redirect('');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('projects');
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            die("CSRF validation failed.");
        }

        $user_role = $_SESSION['role'];
        if ($user_role === 'Worker') {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Workers cannot perform bulk actions.'];
            $this->redirect('projects');
        }

        $action = $_POST['bulk_action'] ?? '';
        $ids = $_POST['ids'] ?? [];
        $return_url = $_POST['return_url'] ?? 'projects';
        if (!preg_match('/^projects(\?[^\s]*)?$/', $return_url)) $return_url = 'projects';

        $ids = array_filter(array_map('intval', (array)$ids), fn($v) => $v > 0);
        if (empty($ids) || $action !== 'delete') {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'No projects selected or invalid action.'];
            $this->redirect($return_url);
        }

        $projectModel = new Project();
        $count = $projectModel->deleteMany($ids);
        Logger::log("Bulk Deleted Projects", "{$count} project(s) deleted");
        $_SESSION['flash'] = ['type' => 'success', 'message' => "Deleted <strong>{$count}</strong> project(s) and their tasks."];
        $this->redirect($return_url);
    }
}
