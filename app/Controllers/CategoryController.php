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
}
