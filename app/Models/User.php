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

    public function getUsersForRole(string $role): array
    {
        if ($role === 'IT') {
            return $this->db->query("SELECT user_id, full_name, email, role, created_at FROM users ORDER BY user_id DESC")->fetchAll();
        }
        return $this->db->query("SELECT user_id, full_name, email, role, created_at FROM users WHERE role = 'Worker' ORDER BY user_id DESC")->fetchAll();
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

    public function createUser(array $data): bool
    {
        try {
            $stmt = $this->db->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, ?)");
            return $stmt->execute([
                $data['full_name'],
                $data['email'],
                password_hash($data['password'], PASSWORD_DEFAULT),
                $data['role']
            ]);
        } catch (\PDOException $e) {
            if ($e->getCode() == 23505) return false;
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

    /**
     * Delete a single user — with role-based safety.
     * Rules:
     *  - Nobody can delete themselves
     *  - IT can delete anyone except themselves
     *  - Manager can only delete Workers
     */
    public function delete(int $id, string $callerRole, int $callerId): bool
    {
        if ($id === $callerId) return false;

        if ($callerRole !== 'IT') {
            $stmt = $this->db->prepare("SELECT role FROM users WHERE user_id = ?");
            $stmt->execute([$id]);
            $target = $stmt->fetch();
            if (!$target || $target['role'] !== 'Worker') return false;
        }

        $stmt = $this->db->prepare("DELETE FROM users WHERE user_id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Bulk delete — same rules as delete(), applied to each ID.
     * Returns count of actually-deleted users.
     */
    public function deleteMany(array $ids, string $callerRole, int $callerId): int
    {
        $ids = array_filter(array_map('intval', $ids), fn($v) => $v > 0);
        // Remove self — cannot delete yourself
        $ids = array_filter($ids, fn($v) => $v !== $callerId);
        if (empty($ids)) return 0;

        // If not IT, restrict to Workers only
        if ($callerRole !== 'IT') {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $this->db->prepare("SELECT user_id FROM users WHERE user_id IN ($placeholders) AND role = 'Worker'");
            $stmt->execute(array_values($ids));
            $ids = array_column($stmt->fetchAll(), 'user_id');
            if (empty($ids)) return 0;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("DELETE FROM users WHERE user_id IN ($placeholders)");
        $stmt->execute(array_values($ids));
        return $stmt->rowCount();
    }
}
