<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;

class LogController extends Controller
{

    public function index()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'IT') {
            $this->redirect('dashboard');
        }

        $db = Database::getInstance();
        $logs = $db->query("
            SELECT l.*, u.full_name, u.role 
            FROM activity_logs l 
            LEFT JOIN users u ON l.user_id = u.user_id 
            ORDER BY l.created_at DESC 
            LIMIT 200
        ")->fetchAll();

        $this->view('logs/index', [
            'logs' => $logs,
            'user_role' => $_SESSION['role'],
            'page_title' => 'Activity Logs',
            'active_page' => 'logs'
        ]);
    }
}
