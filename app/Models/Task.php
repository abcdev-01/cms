<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class Task extends Model
{

    /**
     * @param string $range  '' = all time | '7d' | '30d' | '90d'
     * Filters tasks AND projects by created_at.
     * Recent tasks list is NOT filtered — always shows latest.
     */
    public function getDashboardData(string $role, int $userId, string $range = ''): array
    {
        $data = [];

        $taskConditions = [];
        $taskParams = [];

        if ($role === 'Worker') {
            $taskConditions[] = 'assigned_to = ?';
            $taskParams[] = $userId;
        }
        if (in_array($range, ['7d', '30d', '90d'], true)) {
            $days = (int) substr($range, 0, -1);
            $taskConditions[] = "created_at >= CURRENT_DATE - INTERVAL '{$days} days'";
        }

        $taskWhere = $taskConditions ? 'WHERE ' . implode(' AND ', $taskConditions) : '';
        $andOrWhere = $taskConditions ? ' AND' : 'WHERE';

        // Total tasks
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM tasks $taskWhere");
        $stmt->execute($taskParams);
        $data['total_tasks'] = (int) $stmt->fetchColumn();

        // Completed
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM tasks $taskWhere$andOrWhere status = 'Completed'");
        $stmt->execute($taskParams);
        $data['completed'] = (int) $stmt->fetchColumn();

        // Pending / In Progress
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM tasks $taskWhere$andOrWhere (status = 'Pending' OR status = 'In Progress')");
        $stmt->execute($taskParams);
        $data['pending'] = (int) $stmt->fetchColumn();

        // Chart data
        $stmt = $this->db->prepare("SELECT status, COUNT(*) as count FROM tasks $taskWhere GROUP BY status");
        $stmt->execute($taskParams);
        $chart = $stmt;

        // Total projects — also filtered
        if (in_array($range, ['7d', '30d', '90d'], true)) {
            $days = (int) substr($range, 0, -1);
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM projects WHERE created_at >= CURRENT_DATE - INTERVAL '{$days} days'");
            $stmt->execute();
            $data['total_projects'] = (int) $stmt->fetchColumn();
        } else {
            $data['total_projects'] = (int) $this->db->query("SELECT COUNT(*) FROM projects")->fetchColumn();
        }

        // Recent tasks — NOT filtered
        if ($role === 'Worker') {
            $stmt = $this->db->prepare("
                SELECT t.task_title, p.project_name, t.status
                FROM tasks t
                LEFT JOIN projects p ON t.project_id = p.project_id
                WHERE t.assigned_to = ?
                ORDER BY t.created_at DESC LIMIT 6
            ");
            $stmt->execute([$userId]);
        } else {
            $stmt = $this->db->query("
                SELECT t.task_title, p.project_name, t.status
                FROM tasks t
                LEFT JOIN projects p ON t.project_id = p.project_id
                ORDER BY t.created_at DESC LIMIT 6
            ");
        }
        $data['recent_tasks'] = $stmt->fetchAll();

        // Chart labels + colors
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

    private function buildDateFilter(string $filter): array
    {
        switch ($filter) {
            case 'overdue':
                return ["t.due_date IS NOT NULL AND t.due_date < CURRENT_DATE AND t.status NOT IN ('Completed')", []];
            case 'today':
                return ["t.due_date = CURRENT_DATE", []];
            case 'week':
                return ["t.due_date BETWEEN CURRENT_DATE AND CURRENT_DATE + INTERVAL '7 days'", []];
            case 'month':
                return ["t.due_date BETWEEN CURRENT_DATE AND CURRENT_DATE + INTERVAL '30 days'", []];
            case 'no_due':
                return ["t.due_date IS NULL", []];
            default:
                return [null, []];
        }
    }

    public function getTasksPaginated(string $role, int $userId, int $limit, int $offset, ?string $search = null, string $dateFilter = ''): array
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
        [$dateSql, $dateParams] = $this->buildDateFilter($dateFilter);
        if ($dateSql) {
            $where[] = $dateSql;
            $params = array_merge($params, $dateParams);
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

    public function getTaskCount(string $role, int $userId, ?string $search = null, string $dateFilter = ''): int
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
        [$dateSql, $dateParams] = $this->buildDateFilter($dateFilter);
        if ($dateSql) {
            $where[] = $dateSql;
            $params = array_merge($params, $dateParams);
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

    public function getFilterCounts(string $role, int $userId): array
    {
        $counts = ['overdue' => 0, 'today' => 0, 'week' => 0, 'month' => 0, 'all' => 0];
        $baseWhere = ($role === 'Worker') ? 'WHERE assigned_to = ?' : '';
        $baseParams = ($role === 'Worker') ? [$userId] : [];
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM tasks $baseWhere");
        $stmt->execute($baseParams);
        $counts['all'] = (int) $stmt->fetchColumn();
        $filters = [
            'overdue' => "due_date IS NOT NULL AND due_date < CURRENT_DATE AND status NOT IN ('Completed')",
            'today'   => "due_date = CURRENT_DATE",
            'week'    => "due_date BETWEEN CURRENT_DATE AND CURRENT_DATE + INTERVAL '7 days'",
            'month'   => "due_date BETWEEN CURRENT_DATE AND CURRENT_DATE + INTERVAL '30 days'",
        ];
        foreach ($filters as $key => $cond) {
            $whereSql = ($role === 'Worker') ? "WHERE assigned_to = ? AND ($cond)" : "WHERE ($cond)";
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM tasks $whereSql");
            $stmt->execute($baseParams);
            $counts[$key] = (int) $stmt->fetchColumn();
        }
        return $counts;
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

    public function findWithDetails(int $id): array|false
    {
        $stmt = $this->db->prepare("
            SELECT t.*, p.project_name, c.category_name, c.color,
                   u.full_name AS assigned_name, cu.full_name AS creator_name
            FROM tasks t
            LEFT JOIN projects p ON t.project_id = p.project_id
            LEFT JOIN categories c ON t.category_id = c.category_id
            LEFT JOIN users u ON t.assigned_to = u.user_id
            LEFT JOIN users cu ON t.created_by = cu.user_id
            WHERE t.task_id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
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
                $first_due = !empty($data['due_date']) ? $data['due_date'] : date('Y-m-d');
                $data['due_date'] = $first_due;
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
            $prog_note = $is_recurring ? "Recurring task created (repeats {$recurrence_type} every {$recurrence_interval})" : "Task created";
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

    public function updateStatus(int $id, string $status, string $note = 'Bulk status update'): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("UPDATE tasks SET status = ? WHERE task_id = ?");
            $stmt->execute([$status, $id]);
            $prog = $this->db->prepare("INSERT INTO task_progress (task_id, status, notes) VALUES (?, ?, ?)");
            $prog->execute([$id, $status, $note]);
            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            error_log("Task updateStatus error: " . $e->getMessage());
            return false;
        }
    }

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
