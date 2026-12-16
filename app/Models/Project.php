<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class Project extends Model
{

    public function getAll(): array
    {
        return $this->db->query("
            SELECT p.*, u.full_name AS creator_name
            FROM projects p
            LEFT JOIN users u ON p.created_by = u.user_id
            ORDER BY p.project_id DESC
        ")->fetchAll();
    }

    public function getCount(?string $search = null): int
    {
        if ($search !== null && trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $stmt = $this->db->prepare("
                SELECT COUNT(*) FROM projects p
                LEFT JOIN users u ON p.created_by = u.user_id
                WHERE (p.project_name ILIKE ? OR p.description ILIKE ? OR u.full_name ILIKE ?)
            ");
            $stmt->execute([$like, $like, $like]);
            return (int) $stmt->fetchColumn();
        }
        return (int) $this->db->query("SELECT COUNT(*) FROM projects")->fetchColumn();
    }

    public function getPaginated(int $limit, int $offset, ?string $search = null): array
    {
        $sql = "SELECT p.*, u.full_name AS creator_name
                FROM projects p
                LEFT JOIN users u ON p.created_by = u.user_id";
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $sql .= " WHERE (p.project_name ILIKE ? OR p.description ILIKE ? OR u.full_name ILIKE ?)";
            $params = [$like, $like, $like];
        }

        $sql .= " ORDER BY p.project_id DESC LIMIT " . intval($limit) . " OFFSET " . intval($offset);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function create(array $data): bool
    {
        $stmt = $this->db->prepare("
            INSERT INTO projects (project_name, description, start_date, end_date, created_by)
            VALUES (?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $data['name'],
            $data['desc'],
            $data['start_date'],
            $data['end_date'],
            $data['created_by']
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM projects WHERE project_id = ?");
        return $stmt->execute([$id]);
    }
    public function deleteMany(array $ids): int
    {
        if (empty($ids)) return 0;
        $ids = array_filter(array_map('intval', $ids), fn($v) => $v > 0);
        if (empty($ids)) return 0;
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("DELETE FROM projects WHERE project_id IN ($placeholders)");
        $stmt->execute($ids);
        return $stmt->rowCount();
    }
}
