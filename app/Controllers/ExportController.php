<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use Dompdf\Dompdf;

class ExportController extends Controller
{

    public function tasks()
    {
        if (!isset($_SESSION['user_id'])) $this->redirect('');

        $db = Database::getInstance();
        $user_role = $_SESSION['role'];
        $userId = $_SESSION['user_id'];

        if ($user_role === 'Worker') {
            $stmt = $db->prepare("
                SELECT t.task_title, p.project_name, u.full_name AS assigned, t.priority, t.status, t.due_date 
                FROM tasks t 
                LEFT JOIN projects p ON t.project_id = p.project_id 
                LEFT JOIN users u ON t.assigned_to = u.user_id 
                WHERE t.assigned_to = ? 
                ORDER BY t.task_id DESC
            ");
            $stmt->execute([$userId]);
            $tasks = $stmt->fetchAll();
        } else {
            $tasks = $db->query("
                SELECT t.task_title, p.project_name, u.full_name AS assigned, t.priority, t.status, t.due_date 
                FROM tasks t 
                LEFT JOIN projects p ON t.project_id = p.project_id 
                LEFT JOIN users u ON t.assigned_to = u.user_id 
                ORDER BY t.task_id DESC
            ")->fetchAll();
        }

        $html = '<h1 style="color: #c2a578;">TaskFlow - Task Report</h1>';
        $html .= '<p>Generated on: ' . date('F j, Y g:i A') . '</p>';
        $html .= '<table border="1" cellpadding="8" cellspacing="0" style="width:100%; border-collapse: collapse; font-size: 12px;">';
        $html .= '<tr style="background:#f4efe8;">';
        $html .= '<th>Task</th><th>Project</th><th>Assigned To</th><th>Priority</th><th>Status</th><th>Due Date</th>';
        $html .= '</tr>';

        foreach ($tasks as $t) {
            $html .= '<tr>';
            $html .= '<td>' . htmlspecialchars($t['task_title']) . '</td>';
            $html .= '<td>' . htmlspecialchars($t['project_name'] ?? '—') . '</td>';
            $html .= '<td>' . htmlspecialchars($t['assigned'] ?? 'Unassigned') . '</td>';
            $html .= '<td>' . htmlspecialchars($t['priority']) . '</td>';
            $html .= '<td>' . htmlspecialchars($t['status']) . '</td>';
            $html .= '<td>' . ($t['due_date'] ? date('d M Y', strtotime($t['due_date'])) : '—') . '</td>';
            $html .= '</tr>';
        }
        $html .= '</table>';

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        $dompdf->stream("taskflow_tasks_" . date('Y-m-d') . ".pdf", ["Attachment" => true]);
        exit;
    }

    public function reports()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] === 'Worker') $this->redirect('dashboard');

        $db = Database::getInstance();
        $user_role = $_SESSION['role'];

        $stmt = $db->prepare("
            SELECT r.*, u.full_name AS sender 
            FROM reports r 
            LEFT JOIN users u ON r.user_id = u.user_id 
            WHERE r.target_role = ? 
            ORDER BY r.created_at DESC
        ");
        $stmt->execute([$user_role]);
        $reports = $stmt->fetchAll();

        $html = '<h1 style="color: #c2a578;">TaskFlow - Bug Reports</h1>';
        $html .= '<p>Generated on: ' . date('F j, Y g:i A') . '</p>';
        $html .= '<table border="1" cellpadding="8" cellspacing="0" style="width:100%; border-collapse: collapse; font-size: 12px;">';
        $html .= '<tr style="background:#f4efe8;"><th>From</th><th>Subject</th><th>Message</th><th>Status</th><th>Date</th></tr>';

        foreach ($reports as $r) {
            $html .= '<tr>';
            $html .= '<td>' . htmlspecialchars($r['sender'] ?? 'Unknown') . '</td>';
            $html .= '<td>' . htmlspecialchars($r['subject']) . '</td>';
            $html .= '<td>' . htmlspecialchars($r['message']) . '</td>';
            $html .= '<td>' . htmlspecialchars($r['status']) . '</td>';
            $html .= '<td>' . date('d M Y', strtotime($r['created_at'])) . '</td>';
            $html .= '</tr>';
        }
        $html .= '</table>';

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        $dompdf->stream("taskflow_reports_" . date('Y-m-d') . ".pdf", ["Attachment" => true]);
        exit;
    }
}
