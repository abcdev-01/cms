<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Task;
use App\Models\Report;

class CsvController extends Controller
{

    public function tasks()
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
        $tasks = $taskModel->getTasksPaginated($user_role, $userId, max($total, 1), 0, $search, $dateFilter);

        $filename = 'taskflow_tasks_' . date('Y-m-d_His') . '.csv';

        $this->outputCsv($filename, $tasks, [
            'ID'          => 'task_id',
            'Title'       => 'task_title',
            'Description' => 'description',
            'Project'     => 'project_name',
            'Category'    => 'category_name',
            'Assigned To' => 'assigned_name',
            'Priority'    => 'priority',
            'Status'      => 'status',
            'Due Date'    => 'due_date',
            'Recurring'   => 'is_recurring',
            'Created At'  => 'created_at',
        ]);
        exit;
    }

    public function reports()
    {
        if (!isset($_SESSION['user_id'])) $this->redirect('');
        if ($_SESSION['role'] === 'Worker') $this->redirect('dashboard');

        $user_role = $_SESSION['role'];
        $search = trim($_GET['q'] ?? '');
        $hideOld = empty($_GET['show_old']);

        $reportModel = new Report();
        $total = $reportModel->getInboxCount($user_role, $search, $hideOld);
        $reports = $reportModel->getInboxPaginated($user_role, max($total, 1), 0, $search, $hideOld);

        $filename = 'taskflow_reports_' . date('Y-m-d_His') . '.csv';

        $this->outputCsv($filename, $reports, [
            'ID'         => 'report_id',
            'From'       => 'sender_name',
            'Subject'    => 'subject',
            'Message'    => 'message',
            'Attachment' => 'attachment',
            'Target'     => 'target_role',
            'Status'     => 'status',
            'Created At' => 'created_at',
        ]);
        exit;
    }

    /**
     * Outputs a CSV download.
     */
    private function outputCsv(string $filename, array $rows, array $columns): void
    {
        // Clear any accidentally-buffered output
        while (ob_get_level()) {
            ob_end_clean();
        }

        // Suppress any PHP warnings/deprecations from leaking into CSV
        error_reporting(0);

        // Download headers
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');

        // UTF-8 BOM for Excel
        fwrite($out, "\xEF\xBB\xBF");

        // Column headers — escape parameter MUST be provided in PHP 8.4+
        fputcsv($out, array_keys($columns), ',', '"', '');

        // Data rows
        foreach ($rows as $row) {
            $line = [];
            foreach ($columns as $header => $key) {
                $val = $row[$key] ?? '';

                if ($key === 'is_recurring') {
                    $val = !empty($val) ? 'Yes' : 'No';
                }

                $line[] = $val;
            }
            fputcsv($out, $line, ',', '"', '');
        }

        fclose($out);
    }
}
