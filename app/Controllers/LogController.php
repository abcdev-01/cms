<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Log;

class LogController extends Controller
{

    public function index()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'IT') {
            $this->redirect('dashboard');
        }

        $logModel = new Log();

        // PAGINATION
        $perPage = 25;
        $page = max(1, (int)($_GET['page'] ?? 1));
        $total = $logModel->getCount();
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $logs = $logModel->getPaginated($perPage, $offset);

        $this->view('logs/index', [
            'logs' => $logs,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'user_role' => $_SESSION['role'],
            'page_title' => 'Activity Logs',
            'active_page' => 'logs'
        ]);
    }
}
