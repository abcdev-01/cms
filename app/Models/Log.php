<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class Log extends Model
{

    public function getCount(?string $search = null): int
    {
        if ($search !== null && trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $stmt = $this->db->prepare("
                SELECT COUNT(*) FROM activity_logs l
                LEFT JOIN users u ON l.user_id = u.user_id
                WHERE (l.action ILIKE ? OR COALESCE(l.details, '') ILIKE ? OR COALESCE(u.full_name, '') ILIKE ?)
            ");
            $stmt->execute([$like, $like, $like]);
            return (int) $stmt->fetchColumn();
        }
        return (int) $this->db->query("SELECT COUNT(*) FROM activity_logs")->fetchColumn();
    }

    public function getPaginated(int $limit, int $offset, ?string $search = null): array
    {
        $sql = "SELECT l.*, u.full_name, u.role
                FROM activity_logs l
                LEFT JOIN users u ON l.user_id = u.user_id";
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $sql .= " WHERE (l.action ILIKE ? OR COALESCE(l.details, '') ILIKE ? OR COALESCE(u.full_name, '') ILIKE ?)";
            $params = [$like, $like, $like];
        }

        $sql .= " ORDER BY l.created_at DESC LIMIT " . intval($limit) . " OFFSET " . intval($offset);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
