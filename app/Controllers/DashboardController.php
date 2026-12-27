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

        if (empty($_SESSION['recurrence_last_run']) || time() - $_SESSION['recurrence_last_run'] > 3600) {
            $taskModel->processRecurring();
            $_SESSION['recurrence_last_run'] = time();
        }

        // Date range filter
        $range = trim($_GET['range'] ?? '');
        $allowedRanges = ['7d', '30d', '90d'];
        if (!in_array($range, $allowedRanges, true)) $range = '';

        $data = $taskModel->getDashboardData($_SESSION['role'], $_SESSION['user_id'], $range);

        $data['page_title'] = 'Dashboard';
        $data['active_page'] = 'dashboard';
        $data['user_role'] = $_SESSION['role'];
        $data['range'] = $range;

        $this->view('dashboard/index', $data);
    }
}
