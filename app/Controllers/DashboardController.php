<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Task;

class DashboardController extends Controller
{
    public function index()
    {
        if (!isset($_SESSION['user_id'])) $this->redirect('');

        $taskModel = new Task();
        $data = $taskModel->getDashboardData($_SESSION['role'], $_SESSION['user_id']);

        // Add page info for the header
        $data['page_title'] = 'Dashboard';
        $data['active_page'] = 'dashboard';
        $data['user_role'] = $_SESSION['role'];

        $this->view('dashboard/index', $data);
    }
}
