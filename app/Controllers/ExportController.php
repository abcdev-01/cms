<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\Task;
use App\Models\Report;
use Dompdf\Dompdf;

class ExportController extends Controller
{
    /* ======================================================================
       PDF EXPORTS
       ====================================================================== */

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
            WHERE LOWER(r.target_role) = LOWER(?) 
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

    /* ======================================================================
       CSV EXPORTS
       ====================================================================== */

    /**
     * GET /export/csvTasks
     * Honours ?q= and ?filter= from the current page
     */
    public function csvTasks()
    {
        if (!isset($_SESSION['user_id'])) $this->redirect('');

        $user_role = $_SESSION['role'];
        $userId = $_SESSION['user_id'];

        $search = trim($_GET['q'] ?? '');
        $dateFilter = trim($_GET['filter'] ?? '');
        $allowedFilters = ['overdue', 'today', 'week', 'month', 'no_due'];
        if (!in_array($dateFilter, $allowedFilters, true)) $dateFilter = '';

        $taskModel = new Task();
        $total = $taskModel->getTaskCount($user_role, $userId, $search, $dateFilter);
        // Use max($total, 1) as limit — if 0 tasks, query returns empty (no crash)
        $tasks = $taskModel->getTasksPaginated($user_role, $userId, max($total, 1), 0, $search, $dateFilter);

        $filename = 'taskflow_tasks_' . date('Y-m-d_His') . '.csv';
        $this->sendCsvHeaders($filename);

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel

        fputcsv($out, [
            'ID',
            'Title',
            'Description',
            'Project',
            'Category',
            'Assigned To',
            'Priority',
            'Status',
            'Due Date',
            'Recurring',
            'Created At'
        ]);

        foreach ($tasks as $t) {
            fputcsv($out, [
                $t['task_id'],
                $t['task_title'],
                $t['description'] ?? '',
                $t['project_name'] ?? '',
                $t['category_name'] ?? '',
                $t['assigned_name'] ?? 'Unassigned',
                $t['priority'],
                $t['status'],
                $t['due_date'] ?? '',
                !empty($t['is_recurring']) ? 'Yes' : 'No',
                $t['created_at'] ?? '',
            ]);
        }

        fclose($out);
        exit;
    }

    /**
     * GET /export/csvReports
     * Honours ?q= from the current page
     */
    public function csvReports()
    {
        if (!isset($_SESSION['user_id'])) $this->redirect('');
        if ($_SESSION['role'] === 'Worker') $this->redirect('dashboard');

        $user_role = $_SESSION['role'];
        $search = trim($_GET['q'] ?? '');

        $reportModel = new Report();
        $total = $reportModel->getInboxCount($user_role, $search);
        $reports = $reportModel->getInboxPaginated($user_role, max($total, 1), 0, $search);

        $filename = 'taskflow_reports_' . date('Y-m-d_His') . '.csv';
        $this->sendCsvHeaders($filename);

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, [
            'ID',
            'From',
            'Subject',
            'Message',
            'Attachment',
            'Target Role',
            'Status',
            'Created At'
        ]);

        foreach ($reports as $r) {
            fputcsv($out, [
                $r['report_id'],
                $r['sender_name'] ?? 'Unknown',
                $r['subject'],
                $r['message'],
                !empty($r['attachment']) ? $r['attachment'] : '',
                $r['target_role'],
                $r['status'],
                $r['created_at'] ?? '',
            ]);
        }

        fclose($out);
        exit;
    }

    /**
     * Sends HTTP headers for CSV download.
     */
    private function sendCsvHeaders(string $filename): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        // Prevent Apache/proxy from corrupting output
        while (ob_get_level()) ob_end_clean();
    }
}
