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

        // Run recurrence check (once per hour per session)
        if (empty($_SESSION['recurrence_last_run']) || time() - $_SESSION['recurrence_last_run'] > 3600) {
            $taskModel->processRecurring();
            $_SESSION['recurrence_last_run'] = time();
        }

        $data = $taskModel->getDashboardData($_SESSION['role'], $_SESSION['user_id']);

        $data['page_title'] = 'Dashboard';
        $data['active_page'] = 'dashboard';
        $data['user_role'] = $_SESSION['role'];

        $this->view('dashboard/index', $data);
    }
}
