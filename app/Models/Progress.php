<?php

namespace App\Models;

use App\Core\Model;

class Progress extends Model
{

    // Get tasks for the dropdown (Workers see only theirs, Managers/IT see all)
    public function getTasksForDropdown(string $role, int $userId): array
    {
        if ($role === 'Worker') {
            $stmt = $this->db->prepare("
                SELECT t.task_id, t.task_title, p.project_name 
                FROM tasks t 
                LEFT JOIN projects p ON t.project_id = p.project_id 
                WHERE t.assigned_to = ?
                ORDER BY t.task_id DESC
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll();
        } else {
            return $this->db->query("
                SELECT t.task_id, t.task_title, p.project_name 
                FROM tasks t 
                LEFT JOIN projects p ON t.project_id = p.project_id 
                ORDER BY t.task_id DESC
            ")->fetchAll();
        }
    }

    // Get progress history (Workers see only theirs, Managers/IT see all)
    public function getProgressHistory(string $role, int $userId): array
    {
        if ($role === 'Worker') {
            $stmt = $this->db->prepare("
                SELECT tp.*, t.task_title 
                FROM task_progress tp 
                JOIN tasks t ON tp.task_id = t.task_id 
                WHERE t.assigned_to = ?
                ORDER BY tp.progress_id DESC
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll();
        } else {
            return $this->db->query("
                SELECT tp.*, t.task_title, u.full_name AS worker_name
                FROM task_progress tp 
                JOIN tasks t ON tp.task_id = t.task_id 
                LEFT JOIN users u ON t.assigned_to = u.user_id
                ORDER BY tp.progress_id DESC
            ")->fetchAll();
        }
    }

    // Update progress with security check
    public function updateProgress(int $taskId, string $status, string $notes, string $role, int $userId): bool
    {
        // Security: Workers can only update their own tasks
        if ($role === 'Worker') {
            $check = $this->db->prepare("SELECT task_id FROM tasks WHERE task_id = ? AND assigned_to = ?");
            $check->execute([$taskId, $userId]);
            if (!$check->fetch()) {
                return false;
            }
        }

        $this->db->beginTransaction();
        try {
            $stmt1 = $this->db->prepare("UPDATE tasks SET status = ? WHERE task_id = ?");
            $stmt1->execute([$status, $taskId]);

            $stmt2 = $this->db->prepare("INSERT INTO task_progress (task_id, status, notes) VALUES (?, ?, ?)");
            $stmt2->execute([$taskId, $status, $notes]);

            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }
}
