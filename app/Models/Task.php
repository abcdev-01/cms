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

    // === PAGINATED FETCH ===
    public function getTasksPaginated(string $role, int $userId, int $limit, int $offset): array
    {
        if ($role === 'Worker') {
            $stmt = $this->db->prepare("
                SELECT t.*, p.project_name, c.category_name, c.color, u.full_name AS assigned_name
                FROM tasks t
                LEFT JOIN projects p ON t.project_id = p.project_id
                LEFT JOIN categories c ON t.category_id = c.category_id
                LEFT JOIN users u ON t.assigned_to = u.user_id
                WHERE t.assigned_to = ?
                ORDER BY t.task_id DESC
                LIMIT :limit OFFSET :offset
            ");
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->bindValue(1, $userId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } else {
            $stmt = $this->db->prepare("
                SELECT t.*, p.project_name, c.category_name, c.color, u.full_name AS assigned_name
                FROM tasks t
                LEFT JOIN projects p ON t.project_id = p.project_id
                LEFT JOIN categories c ON t.category_id = c.category_id
                LEFT JOIN users u ON t.assigned_to = u.user_id
                ORDER BY t.task_id DESC
                LIMIT :limit OFFSET :offset
            ");
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        }
    }

    public function getTaskCount(string $role, int $userId): int
    {
        if ($role === 'Worker') {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ?");
            $stmt->execute([$userId]);
            return (int) $stmt->fetchColumn();
        } else {
            return (int) $this->db->query("SELECT COUNT(*) FROM tasks")->fetchColumn();
        }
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
            $stmt = $this->db->prepare("INSERT INTO tasks (task_title, description, project_id, category_id, assigned_to, priority, status, due_date, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$data['title'], $data['desc'], $data['project_id'], $data['category_id'], $data['assigned_to'], $data['priority'], $data['status'], $data['due_date'], $data['created_by']]);
            $task_id = $this->db->lastInsertId();
            $prog = $this->db->prepare("INSERT INTO task_progress (task_id, status, notes) VALUES (?, ?, 'Task created')");
            $prog->execute([$task_id, $data['status']]);
            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM tasks WHERE task_id = ?");
        return $stmt->execute([$id]);
    }
}
