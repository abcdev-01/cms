<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class TaskComment extends Model
{

    public function getByTask(int $taskId): array
    {
        $stmt = $this->db->prepare("
            SELECT tc.*, u.full_name, u.role, u.avatar
            FROM task_comments tc
            LEFT JOIN users u ON tc.user_id = u.user_id
            WHERE tc.task_id = ?
            ORDER BY tc.created_at ASC
        ");
        $stmt->execute([$taskId]);
        return $stmt->fetchAll();
    }

    public function findById(int $id): array|false
    {
        $stmt = $this->db->prepare("SELECT * FROM task_comments WHERE comment_id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function add(int $taskId, int $userId, string $text): bool
    {
        $stmt = $this->db->prepare("INSERT INTO task_comments (task_id, user_id, comment_text) VALUES (?, ?, ?)");
        return $stmt->execute([$taskId, $userId, $text]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM task_comments WHERE comment_id = ?");
        return $stmt->execute([$id]);
    }

    public function countByTask(int $taskId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM task_comments WHERE task_id = ?");
        $stmt->execute([$taskId]);
        return (int) $stmt->fetchColumn();
    }

    /** Comment counts for a batch of task IDs — used on the Tasks list */
    public function countsForTasks(array $taskIds): array
    {
        if (empty($taskIds)) return [];
        $placeholders = implode(',', array_fill(0, count($taskIds), '?'));
        $stmt = $this->db->prepare("SELECT task_id, COUNT(*) as cnt FROM task_comments WHERE task_id IN ($placeholders) GROUP BY task_id");
        $stmt->execute($taskIds);
        $out = [];
        while ($r = $stmt->fetch()) $out[(int)$r['task_id']] = (int)$r['cnt'];
        return $out;
    }
}
