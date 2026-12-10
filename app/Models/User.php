<?php

namespace App\Models;

use App\Core\Model;

class User extends Model
{
    public function findByEmail(string $email): array|false
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    // NEW: Get users based on role
    public function getUsersForRole(string $role): array
    {
        if ($role === 'IT') {
            return $this->db->query("
                SELECT user_id, full_name, email, role, created_at 
                FROM users 
                ORDER BY user_id DESC
            ")->fetchAll();
        } else {
            return $this->db->query("
                SELECT user_id, full_name, email, role, created_at 
                FROM users 
                WHERE role = 'Worker' 
                ORDER BY user_id DESC
            ")->fetchAll();
        }
    }

    // NEW: Create a new user
    public function createUser(array $data): bool
    {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO users (full_name, email, password, role) 
                VALUES (?, ?, ?, ?)
            ");
            return $stmt->execute([
                $data['full_name'],
                $data['email'],
                password_hash($data['password'], PASSWORD_DEFAULT),
                $data['role']
            ]);
        } catch (\PDOException $e) {
            // PostgreSQL unique violation
            if ($e->getCode() == 23505) {
                return false;
            }
            throw $e;
        }
    }
}
