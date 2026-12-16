<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Category;
use App\Core\Logger;

class CategoryController extends Controller
{

    public function index()
    {
        if (!isset($_SESSION['user_id'])) $this->redirect('');

        $user_role = $_SESSION['role'];
        $categoryModel = new Category();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category']) && $user_role !== 'Worker') {
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                die("CSRF validation failed.");
            }
            $name = trim($_POST['category_name']);
            $color = trim($_POST['color']);
            if ($categoryModel->create($name, $color)) {
                Logger::log("Created Category", "Category: " . $name);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Category created successfully.'];
            } else {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Failed to create category.'];
            }
            $this->redirect('categories');
        }

        $categories = $categoryModel->getAll();

        $this->view('categories/index', [
            'categories' => $categories,
            'user_role' => $user_role,
            'page_title' => 'Categories',
            'active_page' => 'categories',
            'csrf_token' => $this->getCsrfToken()
        ]);
    }

    public function delete($id = null)
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] === 'Worker') $this->redirect('categories');
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id) {
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                die("CSRF validation failed.");
            }
            $categoryModel = new Category();
            if ($categoryModel->delete((int)$id)) {
                Logger::log("Deleted Category", "Category ID: " . $id);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Category deleted.'];
            }
            $this->redirect('categories');
        }
    }

    public function bulk()
    {
        if (!isset($_SESSION['user_id'])) $this->redirect('');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('categories');
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            die("CSRF validation failed.");
        }

        $user_role = $_SESSION['role'];
        if ($user_role === 'Worker') {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Workers cannot perform bulk actions.'];
            $this->redirect('categories');
        }

        $action = $_POST['bulk_action'] ?? '';
        $ids = $_POST['ids'] ?? [];
        $return_url = $_POST['return_url'] ?? 'categories';
        if (!preg_match('/^categories(\?[^\s]*)?$/', $return_url)) $return_url = 'categories';

        $ids = array_filter(array_map('intval', (array)$ids), fn($v) => $v > 0);
        if (empty($ids) || $action !== 'delete') {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'No categories selected or invalid action.'];
            $this->redirect($return_url);
        }

        $categoryModel = new Category();
        $count = $categoryModel->deleteMany($ids);
        Logger::log("Bulk Deleted Categories", "{$count} category(ies) deleted");
        $_SESSION['flash'] = ['type' => 'success', 'message' => "Deleted <strong>{$count}</strong> category(ies)."];
        $this->redirect($return_url);
    }
}
