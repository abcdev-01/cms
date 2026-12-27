<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Report;
use App\Core\Logger;
use App\Core\Mailer;
use App\Core\Database;

class ReportController extends Controller
{

    public function index()
    {
        if (!isset($_SESSION['user_id'])) $this->redirect('');

        $user_role = $_SESSION['role'];
        if ($user_role === 'Worker') $this->redirect('reports/submit');

        $reportModel = new Report();

        // Handle single-row resolve/escalate (from inline row form)
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['report_id'])) {
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                die("CSRF validation failed.");
            }

            $reportId = (int)$_POST['report_id'];
            $action = $_POST['action'];

            if ($action === 'resolve') {
                $reportModel->resolve($reportId);
                Logger::log("Resolved Ticket", "Report ID: " . $reportId);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Ticket marked as resolved.'];
            } elseif ($action === 'escalate' && $user_role === 'Manager') {
                $reportModel->escalate($reportId);
                Logger::log("Escalated Ticket", "Report ID: " . $reportId);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Ticket escalated to IT.'];
            }
            $this->redirect('reports');
        }

        $perPage = 15;
        $page = max(1, (int)($_GET['page'] ?? 1));
        $search = trim($_GET['q'] ?? '');
        $showOld = !empty($_GET['show_old']);   // true → include old resolved
        $hideOld = !$showOld;                   // default: hide

        $total = $reportModel->getInboxCount($user_role, $search, $hideOld);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $reports = $reportModel->getInboxPaginated($user_role, $perPage, $offset, $search, $hideOld);

        $this->view('reports/index', [
            'reports' => $reports,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'search' => $search,
            'showOld' => $showOld,
            'user_role' => $user_role,
            'page_title' => 'Reports & Bugs',
            'active_page' => 'reports',
            'csrf_token' => $this->getCsrfToken()
        ]);
    }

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

            $subject = trim($_POST['subject'] ?? '');
            $message = trim($_POST['message'] ?? '');

            if (empty($subject) || empty($message)) {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Subject and message are required.'];
                $this->redirect('reports/submit');
            }

            $attachment = null;

            if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
                $ext = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, $allowed)) {
                    $new_filename = uniqid('bug_') . '.' . $ext;
                    $upload_dir = dirname(__DIR__, 2) . '/public/uploads/';
                    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                    if (move_uploaded_file($_FILES['attachment']['tmp_name'], $upload_dir . $new_filename)) {
                        $attachment = $new_filename;
                    }
                }
            }

            if ($reportModel->submit($userId, $subject, $message, $attachment)) {
                Logger::log("Submitted Bug Report", "Subject: " . $subject);

                try {
                    $db = Database::getInstance();
                    $manager = $db->query("SELECT full_name, email FROM users WHERE role = 'Manager' LIMIT 1")->fetch();
                    if ($manager) {
                        $emailSubject = "New Bug Report: " . $subject;
                        $emailBody = "
                            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                                <h2 style='color: #c2a578;'>TaskFlow</h2>
                                <p>Hello <strong>{$manager['full_name']}</strong>,</p>
                                <p>A new bug report has been submitted by <strong>{$_SESSION['full_name']}</strong>:</p>
                                <div style='background: #f4efe8; padding: 16px; border-radius: 8px; margin: 20px 0;'>
                                    <h3 style='margin: 0;'>{$subject}</h3>
                                    <p style='margin: 8px 0 0 0; color: #666;'>{$message}</p>
                                </div>
                                <p style='margin-top: 30px;'>
                                    <a href='" . BASE_URL . "reports' style='background: #1a1a1a; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px;'>View Inbox</a>
                                </p>
                            </div>
                        ";
                        Mailer::send($manager['email'], $manager['full_name'], $emailSubject, $emailBody);
                    }
                } catch (\Exception $e) {
                    error_log("Email send failed: " . $e->getMessage());
                }

                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Report submitted successfully.'];
            } else {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Failed to submit report.'];
            }
            $this->redirect('reports/submit');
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

    public function bulk()
    {
        if (!isset($_SESSION['user_id'])) $this->redirect('');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('reports');
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            die("CSRF validation failed.");
        }

        $user_role = $_SESSION['role'];
        if ($user_role === 'Worker') $this->redirect('reports/submit');

        $action = $_POST['bulk_action'] ?? '';
        $ids = $_POST['ids'] ?? [];
        $return_url = $_POST['return_url'] ?? 'reports';
        if (!preg_match('/^reports(\?[^\s]*)?$/', $return_url)) $return_url = 'reports';

        $ids = array_filter(array_map('intval', (array)$ids), fn($v) => $v > 0);
        if (empty($ids)) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'No reports selected.'];
            $this->redirect($return_url);
        }

        $reportModel = new Report();
        $count = 0;

        if ($action === 'resolve') {
            $count = $reportModel->bulkResolve($ids);
            Logger::log("Bulk Resolved Reports", "{$count} report(s) resolved");
            $_SESSION['flash'] = ['type' => 'success', 'message' => "Resolved <strong>{$count}</strong> report(s)."];
        } elseif ($action === 'escalate' && $user_role === 'Manager') {
            $count = $reportModel->bulkEscalate($ids);
            Logger::log("Bulk Escalated Reports", "{$count} report(s) escalated to IT");
            $_SESSION['flash'] = ['type' => 'success', 'message' => "Escalated <strong>{$count}</strong> report(s) to IT."];
        } elseif ($action === 'delete' && $user_role === 'IT') {
            $count = $reportModel->bulkDelete($ids);
            Logger::log("Bulk Deleted Reports", "{$count} report(s) deleted");
            $_SESSION['flash'] = ['type' => 'success', 'message' => "Deleted <strong>{$count}</strong> report(s)."];
        } else {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Invalid action or insufficient permissions.'];
        }

        $this->redirect($return_url);
    }
}
