<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class Log extends Model
{

    public function getCount(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM activity_logs")->fetchColumn();
    }

    public function getPaginated(int $limit, int $offset): array
    {
        $stmt = $this->db->prepare("
            SELECT l.*, u.full_name, u.role
            FROM activity_logs l
            LEFT JOIN users u ON l.user_id = u.user_id
            ORDER BY l.created_at DESC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
