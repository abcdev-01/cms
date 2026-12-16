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
    // ADD: total count for pagination
    public function getCount(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM projects")->fetchColumn();
    }

    // ADD: paginated fetch
    public function getPaginated(int $limit, int $offset): array
    {
        $stmt = $this->db->prepare("
            SELECT p.*, u.full_name AS creator_name
            FROM projects p
            LEFT JOIN users u ON p.created_by = u.user_id
            ORDER BY p.project_id DESC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM projects WHERE project_id = ?");
        return $stmt->execute([$id]);
    }
}
