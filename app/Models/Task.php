<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class Task extends Model
{

    public function getDashboardData(string $role, int $userId): array
    {
        $data = [];
        if ($role === 'Worker') {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ?");
            $stmt->execute([$userId]);
            $data['total_tasks'] = $stmt->fetchColumn();
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND status = 'Completed'");
            $stmt->execute([$userId]);
            $data['completed'] = $stmt->fetchColumn();
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND (status = 'Pending' OR status = 'In Progress')");
            $stmt->execute([$userId]);
            $data['pending'] = $stmt->fetchColumn();
            $stmt = $this->db->prepare("SELECT t.task_title, p.project_name, t.status FROM tasks t LEFT JOIN projects p ON t.project_id = p.project_id WHERE t.assigned_to = ? ORDER BY t.created_at DESC LIMIT 6");
            $stmt->execute([$userId]);
            $data['recent_tasks'] = $stmt->fetchAll();
            $chart = $this->db->prepare("SELECT status, COUNT(*) as count FROM tasks WHERE assigned_to = ? GROUP BY status");
            $chart->execute([$userId]);
        } else {
            $data['total_tasks'] = $this->db->query("SELECT COUNT(*) FROM tasks")->fetchColumn();
            $data['completed']   = $this->db->query("SELECT COUNT(*) FROM tasks WHERE status='Completed'")->fetchColumn();
            $data['pending']     = $this->db->query("SELECT COUNT(*) FROM tasks WHERE status='Pending' OR status='In Progress'")->fetchColumn();
            $data['recent_tasks'] = $this->db->query("SELECT t.task_title, p.project_name, t.status FROM tasks t LEFT JOIN projects p ON t.project_id = p.project_id ORDER BY t.created_at DESC LIMIT 6")->fetchAll();
            $chart = $this->db->query("SELECT status, COUNT(*) as count FROM tasks GROUP BY status");
        }
        $data['total_projects'] = $this->db->query("SELECT COUNT(*) FROM projects")->fetchColumn();
        $status_labels = [];
        $status_counts = [];
        $color_map = ['Pending' => '#f59e0b', 'In Progress' => '#3b82f6', 'Completed' => '#10b981', 'Blocked' => '#ef4444'];
        $chart_colors = [];
        while ($row = $chart->fetch()) {
            $status_labels[] = $row['status'];
            $status_counts[] = $row['count'];
            $chart_colors[] = $color_map[$row['status']] ?? '#6b7280';
        }
        $data['chart_labels'] = $status_labels;
        $data['chart_counts'] = $status_counts;
        $data['chart_colors'] = $chart_colors;
        return $data;
    }

    public function getTasksPaginated(string $role, int $userId, int $limit, int $offset, ?string $search = null): array
    {
        $where = [];
        $params = [];
        if ($role === 'Worker') {
            $where[] = 't.assigned_to = ?';
            $params[] = $userId;
        }
        if ($search !== null && trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $where[] = '(t.task_title ILIKE ? OR t.description ILIKE ? OR p.project_name ILIKE ? OR c.category_name ILIKE ? OR u.full_name ILIKE ?)';
            for ($i = 0; $i < 5; $i++) $params[] = $like;
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $sql = "SELECT t.*, p.project_name, c.category_name, c.color, u.full_name AS assigned_name
                FROM tasks t
                LEFT JOIN projects p ON t.project_id = p.project_id
                LEFT JOIN categories c ON t.category_id = c.category_id
                LEFT JOIN users u ON t.assigned_to = u.user_id
                $whereSql
                ORDER BY t.task_id DESC
                LIMIT " . intval($limit) . " OFFSET " . intval($offset);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getTaskCount(string $role, int $userId, ?string $search = null): int
    {
        $where = [];
        $params = [];
        if ($role === 'Worker') {
            $where[] = 't.assigned_to = ?';
            $params[] = $userId;
        }
        if ($search !== null && trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $where[] = '(t.task_title ILIKE ? OR t.description ILIKE ? OR p.project_name ILIKE ? OR c.category_name ILIKE ? OR u.full_name ILIKE ?)';
            for ($i = 0; $i < 5; $i++) $params[] = $like;
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $sql = "SELECT COUNT(*) FROM tasks t
                LEFT JOIN projects p ON t.project_id = p.project_id
                LEFT JOIN categories c ON t.category_id = c.category_id
                LEFT JOIN users u ON t.assigned_to = u.user_id
                $whereSql";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getProjects(): array
    {
        return $this->db->query("SELECT project_id, project_name FROM projects ORDER BY project_name")->fetchAll();
    }
    public function getCategories(): array
    {
        return $this->db->query("SELECT category_id, category_name FROM categories ORDER BY category_name")->fetchAll();
    }
    public function getWorkers(): array
    {
        return $this->db->query("SELECT user_id, full_name FROM users WHERE role = 'Worker' ORDER BY full_name")->fetchAll();
    }

    public function create(array $data): bool
    {
        $this->db->beginTransaction();
        try {
            $is_recurring = !empty($data['is_recurring']);
            $recurrence_type = null;
            $recurrence_interval = 1;
            $recurrence_end = null;
            $next_recurrence = null;

            if ($is_recurring) {
                $recurrence_type = $data['recurrence_type'] ?? 'weekly';
                $recurrence_interval = max(1, (int)($data['recurrence_interval'] ?? 1));
                $recurrence_end = !empty($data['recurrence_end_date']) ? $data['recurrence_end_date'] : null;

                // First due date — default to today if not provided
                $first_due = !empty($data['due_date']) ? $data['due_date'] : date('Y-m-d');
                $data['due_date'] = $first_due;

                // Next occurrence = first due + interval
                $next_recurrence = $this->calculateNextDate($first_due, $recurrence_type, $recurrence_interval);
            }

            $stmt = $this->db->prepare("
                INSERT INTO tasks (task_title, description, project_id, category_id, assigned_to, priority, status, due_date, created_by, is_recurring, recurrence_type, recurrence_interval, recurrence_end_date, next_recurrence_date)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['title'],
                $data['desc'],
                $data['project_id'],
                $data['category_id'],
                $data['assigned_to'],
                $data['priority'],
                $data['status'],
                $data['due_date'],
                $data['created_by'],
                $is_recurring ? 1 : 0,
                $recurrence_type,
                $recurrence_interval,
                $recurrence_end,
                $next_recurrence
            ]);

            $task_id = $this->db->lastInsertId();

            $prog_note = $is_recurring
                ? "Recurring task created (repeats {$recurrence_type} every {$recurrence_interval})"
                : "Task created";
            $prog = $this->db->prepare("INSERT INTO task_progress (task_id, status, notes) VALUES (?, ?, ?)");
            $prog->execute([$task_id, $data['status'], $prog_note]);

            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            error_log("Task create error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Creates new task instances for any recurring parents whose next_recurrence_date has arrived.
     * Idempotent — safe to call multiple times.
     * Returns number of instances created.
     */
    public function processRecurring(): int
    {
        $today = date('Y-m-d');
        $stmt = $this->db->prepare("
            SELECT * FROM tasks
            WHERE is_recurring = TRUE
              AND next_recurrence_date IS NOT NULL
              AND next_recurrence_date <= ?
              AND (recurrence_end_date IS NULL OR recurrence_end_date >= ?)
        ");
        $stmt->execute([$today, $today]);
        $dueTasks = $stmt->fetchAll();

        $createdCount = 0;

        foreach ($dueTasks as $parent) {
            $iterations = 0;
            $next = $parent['next_recurrence_date'];
            $endDate = $parent['recurrence_end_date'];
            $stopped = false;

            while ($next <= $today && $iterations < 30) {
                $this->createInstance($parent, $next);
                $createdCount++;
                $iterations++;

                $next = $this->calculateNextDate($next, $parent['recurrence_type'], (int)$parent['recurrence_interval']);

                if ($endDate && $next > $endDate) {
                    $stop = $this->db->prepare("UPDATE tasks SET is_recurring = FALSE, next_recurrence_date = NULL WHERE task_id = ?");
                    $stop->execute([$parent['task_id']]);
                    $stopped = true;
                    break;
                }
            }

            if (!$stopped && $iterations < 30) {
                $update = $this->db->prepare("UPDATE tasks SET next_recurrence_date = ? WHERE task_id = ?");
                $update->execute([$next, $parent['task_id']]);
            }
        }

        return $createdCount;
    }

    private function createInstance(array $parent, string $dueDate): void
    {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO tasks (task_title, description, project_id, category_id, assigned_to, priority, status, due_date, created_by, parent_task_id)
                VALUES (?, ?, ?, ?, ?, ?, 'Pending', ?, ?, ?)
            ");
            $stmt->execute([
                $parent['task_title'],
                $parent['description'],
                $parent['project_id'],
                $parent['category_id'],
                $parent['assigned_to'],
                $parent['priority'],
                $dueDate,
                $parent['created_by'],
                $parent['task_id']
            ]);
            $newId = $this->db->lastInsertId();

            $prog = $this->db->prepare("INSERT INTO task_progress (task_id, status, notes) VALUES (?, 'Pending', 'Recurring instance created')");
            $prog->execute([$newId]);
        } catch (\Exception $e) {
            error_log("Recurrence instance error: " . $e->getMessage());
        }
    }

    /**
     * Calculates the next date based on recurrence type.
     * Handles month-end overflow (Jan 31 + 1 month = Feb 28, not Mar 3).
     */
    private function calculateNextDate(string $from, string $type, int $interval): string
    {
        $dt = new \DateTime($from);
        switch ($type) {
            case 'daily':
                $dt->modify("+{$interval} day");
                break;
            case 'weekly':
                $dt->modify("+{$interval} week");
                break;
            case 'monthly':
                $day = (int)$dt->format('d');
                $dt->modify('first day of this month');
                $dt->modify("+{$interval} month");
                $lastDay = (int)$dt->format('t');
                $dt->setDate((int)$dt->format('Y'), (int)$dt->format('m'), min($day, $lastDay));
                break;
            case 'yearly':
                $day = (int)$dt->format('d');
                $month = (int)$dt->format('m');
                $dt->modify('first day of this month');
                $dt->modify("+{$interval} year");
                $lastDay = (int)$dt->format('t');
                $dt->setDate((int)$dt->format('Y'), $month, min($day, $lastDay));
                break;
            default:
                $dt->modify("+{$interval} day");
        }
        return $dt->format('Y-m-d');
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM tasks WHERE task_id = ?");
        return $stmt->execute([$id]);
    }
}
