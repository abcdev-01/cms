<?php

namespace App\Models;

use App\Core\Model;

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
}
