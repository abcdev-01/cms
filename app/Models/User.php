<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class User extends Model
{

    public function findByEmail(string $email): array|false
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    public function findById(int $id): array|false
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    public function getCountForRole(string $role, ?string $search = null): int
    {
        $where = [];
        $params = [];
        if ($role !== 'IT') $where[] = "role = 'Worker'";
        if ($search !== null && trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $where[] = "(full_name ILIKE ? OR email ILIKE ? OR role ILIKE ?)";
            $params = [$like, $like, $like];
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users $whereSql");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getPaginated(string $role, int $limit, int $offset, ?string $search = null): array
    {
        $where = [];
        $params = [];
        if ($role !== 'IT') $where[] = "role = 'Worker'";
        if ($search !== null && trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $where[] = "(full_name ILIKE ? OR email ILIKE ? OR role ILIKE ?)";
            $params = [$like, $like, $like];
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $sql = "SELECT user_id, full_name, email, role, created_at FROM users $whereSql ORDER BY user_id DESC LIMIT " . intval($limit) . " OFFSET " . intval($offset);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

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
            if ($e->getCode() == 23505) {
                return false;
            }
            throw $e;
        }
    }

    public function updatePassword(int $userId, string $newPassword): bool
    {
        $stmt = $this->db->prepare("UPDATE users SET password = ? WHERE user_id = ?");
        return $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $userId]);
    }

    public function updateAvatar(int $userId, string $filename): bool
    {
        $stmt = $this->db->prepare("UPDATE users SET avatar = ? WHERE user_id = ?");
        return $stmt->execute([$filename, $userId]);
    }
    public function updateTheme(int $userId, string $theme): bool
    {
        $stmt = $this->db->prepare("UPDATE users SET theme = ? WHERE user_id = ?");
        return $stmt->execute([$theme, $userId]);
    }
    // ADD: total count for role-scoped pagination
    public function getCountForRole(string $role): int
    {
        if ($role === 'IT') {
            return (int) $this->db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        }
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE role = 'Worker'");
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    // ADD: paginated fetch (role-scoped)
    public function getPaginated(string $role, int $limit, int $offset): array
    {
        if ($role === 'IT') {
            $stmt = $this->db->prepare("
                SELECT user_id, full_name, email, role, created_at
                FROM users
                ORDER BY user_id DESC
                LIMIT :limit OFFSET :offset
            ");
        } else {
            $stmt = $this->db->prepare("
                SELECT user_id, full_name, email, role, created_at
                FROM users
                WHERE role = 'Worker'
                ORDER BY user_id DESC
                LIMIT :limit OFFSET :offset
            ");
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
