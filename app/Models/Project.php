<?php

namespace App\Models;

use App\Core\Model;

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

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM projects WHERE project_id = ?");
        return $stmt->execute([$id]);
    }
}
