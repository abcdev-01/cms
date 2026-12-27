<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class TaskAttachment extends Model
{

    public function getByTask(int $taskId): array
    {
        $stmt = $this->db->prepare("
            SELECT ta.*, u.full_name AS uploader_name
            FROM task_attachments ta
            LEFT JOIN users u ON ta.user_id = u.user_id
            WHERE ta.task_id = ?
            ORDER BY ta.uploaded_at DESC
        ");
        $stmt->execute([$taskId]);
        return $stmt->fetchAll();
    }

    public function findById(int $id): array|false
    {
        $stmt = $this->db->prepare("SELECT * FROM task_attachments WHERE attachment_id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function add(int $taskId, int $userId, string $filename, string $originalName, int $size): bool
    {
        $stmt = $this->db->prepare("
            INSERT INTO task_attachments (task_id, user_id, filename, original_name, file_size)
            VALUES (?, ?, ?, ?, ?)
        ");
        return $stmt->execute([$taskId, $userId, $filename, $originalName, $size]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM task_attachments WHERE attachment_id = ?");
        return $stmt->execute([$id]);
    }

    public function countByTask(int $taskId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM task_attachments WHERE task_id = ?");
        $stmt->execute([$taskId]);
        return (int) $stmt->fetchColumn();
    }

    /** For list pages — batch count */
    public function countsForTasks(array $taskIds): array
    {
        if (empty($taskIds)) return [];
        $placeholders = implode(',', array_fill(0, count($taskIds), '?'));
        $stmt = $this->db->prepare("SELECT task_id, COUNT(*) as cnt FROM task_attachments WHERE task_id IN ($placeholders) GROUP BY task_id");
        $stmt->execute($taskIds);
        $out = [];
        while ($r = $stmt->fetch()) $out[(int)$r['task_id']] = (int)$r['cnt'];
        return $out;
    }
}
