<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class Category extends Model
{

    public function getAll(): array
    {
        return $this->db->query("SELECT * FROM categories ORDER BY category_id")->fetchAll();
    }

    public function create(string $name, string $color): bool
    {
        $stmt = $this->db->prepare("INSERT INTO categories (category_name, color) VALUES (?, ?)");
        return $stmt->execute([$name, $color]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM categories WHERE category_id = ?");
        return $stmt->execute([$id]);
    }

    public function deleteMany(array $ids): int
    {
        $ids = array_filter(array_map('intval', $ids), fn($v) => $v > 0);
        if (empty($ids)) return 0;
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("DELETE FROM categories WHERE category_id IN ($placeholders)");
        $stmt->execute(array_values($ids));
        return $stmt->rowCount();
    }
}
