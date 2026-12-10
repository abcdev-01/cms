<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Report;

class ReportController extends Controller
{

    // View Inbox (Manager & IT)
    public function index()
    {
        if (!isset($_SESSION['user_id'])) $this->redirect('');

        $user_role = $_SESSION['role'];
        if ($user_role === 'Worker') $this->redirect('submit-report');

        $reportModel = new Report();

        // Handle Actions (Resolve / Escalate)
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['report_id'])) {
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                die("CSRF validation failed.");
            }

            $reportId = (int)$_POST['report_id'];
            $action = $_POST['action'];

            if ($action === 'resolve') {
                $reportModel->resolve($reportId);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Ticket marked as resolved.'];
            } elseif ($action === 'escalate' && $user_role === 'Manager') {
                $reportModel->escalate($reportId);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Ticket escalated to IT.'];
            }
            $this->redirect('reports');
        }

        $reports = $reportModel->getInbox($user_role);

        $this->view('reports/index', [
            'reports' => $reports,
            'user_role' => $user_role,
            'page_title' => 'Reports & Bugs',
            'active_page' => 'reports',
            'csrf_token' => $this->getCsrfToken()
        ]);
    }

    // Submit Report (Worker)
    public function submit()
    {
        if (!isset($_SESSION['user_id'])) $this->redirect('');

        $userId = $_SESSION['user_id'];
        $user_role = $_SESSION['role'];
        $reportModel = new Report();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_report'])) {
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                die("CSRF validation failed.");
            }

            $subject = trim($_POST['subject']);
            $message = trim($_POST['message']);
            $attachment = null;

            // Handle File Upload
            if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
                $filename = $_FILES['attachment']['name'];
                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

                if (in_array($ext, $allowed)) {
                    $new_filename = uniqid('bug_') . '.' . $ext;
                    // Path relative to public/ folder
                    $upload_dir = dirname(__DIR__, 2) . '/public/uploads/';

                    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

                    if (move_uploaded_file($_FILES['attachment']['tmp_name'], $upload_dir . $new_filename)) {
                        $attachment = $new_filename;
                    }
                }
            }

            if ($reportModel->submit($userId, $subject, $message, $attachment)) {
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Report submitted successfully.'];
            } else {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Failed to submit report.'];
            }
            $this->redirect('submit-report');
        }

        $my_reports = $reportModel->getMyReports($userId);

        $this->view('reports/submit', [
            'my_reports' => $my_reports,
            'user_role' => $user_role,
            'page_title' => 'Submit Bug',
            'active_page' => 'submit-report',
            'csrf_token' => $this->getCsrfToken()
        ]);
    }
}
