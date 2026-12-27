<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class Report extends Model
{

    public function submit(int $userId, string $subject, string $message, ?string $attachment): bool
    {
        $stmt = $this->db->prepare("INSERT INTO reports (user_id, target_role, subject, message, attachment) VALUES (?, 'Manager', ?, ?, ?)");
        return $stmt->execute([$userId, $subject, $message, $attachment]);
    }

    public function getMyReports(int $userId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM reports WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function getInbox(string $role): array
    {
        $stmt = $this->db->prepare("
            SELECT r.*, u.full_name AS sender_name
            FROM reports r
            LEFT JOIN users u ON r.user_id = u.user_id
            WHERE LOWER(r.target_role) = LOWER(?)
            ORDER BY r.status ASC, r.created_at DESC
        ");
        $stmt->execute([$role]);
        return $stmt->fetchAll();
    }

    public function getInboxCount(string $role, ?string $search = null, bool $hideOld = true): int
    {
        $sql = "SELECT COUNT(*) FROM reports r
                LEFT JOIN users u ON r.user_id = u.user_id
                WHERE LOWER(r.target_role) = LOWER(?)";
        $params = [$role];

        if ($search !== null && trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $sql .= " AND (r.subject ILIKE ? OR r.message ILIKE ? OR u.full_name ILIKE ?)";
            $params = array_merge($params, [$like, $like, $like]);
        }

        if ($hideOld) {
            $sql .= " AND NOT (LOWER(r.status) = 'resolved' AND r.created_at < CURRENT_DATE - INTERVAL '90 days')";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getInboxPaginated(string $role, int $limit, int $offset, ?string $search = null, bool $hideOld = true): array
    {
        $sql = "SELECT r.*, u.full_name AS sender_name
                FROM reports r
                LEFT JOIN users u ON r.user_id = u.user_id
                WHERE LOWER(r.target_role) = LOWER(?)";
        $params = [$role];

        if ($search !== null && trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $sql .= " AND (r.subject ILIKE ? OR r.message ILIKE ? OR u.full_name ILIKE ?)";
            $params = array_merge($params, [$like, $like, $like]);
        }

        if ($hideOld) {
            $sql .= " AND NOT (LOWER(r.status) = 'resolved' AND r.created_at < CURRENT_DATE - INTERVAL '90 days')";
        }

        $sql .= " ORDER BY r.status ASC, r.created_at DESC LIMIT " . intval($limit) . " OFFSET " . intval($offset);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function resolve(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE reports SET status = 'Resolved' WHERE report_id = ?");
        return $stmt->execute([$id]);
    }

    public function escalate(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE reports SET target_role = 'IT' WHERE report_id = ?");
        return $stmt->execute([$id]);
    }

    public function bulkResolve(array $ids): int
    {
        if (empty($ids)) return 0;
        $ids = array_filter(array_map('intval', $ids), fn($v) => $v > 0);
        if (empty($ids)) return 0;
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("UPDATE reports SET status = 'Resolved' WHERE report_id IN ($placeholders)");
        $stmt->execute(array_values($ids));
        return $stmt->rowCount();
    }

    public function bulkEscalate(array $ids): int
    {
        if (empty($ids)) return 0;
        $ids = array_filter(array_map('intval', $ids), fn($v) => $v > 0);
        if (empty($ids)) return 0;
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("UPDATE reports SET target_role = 'IT' WHERE report_id IN ($placeholders)");
        $stmt->execute(array_values($ids));
        return $stmt->rowCount();
    }

    public function bulkDelete(array $ids): int
    {
        if (empty($ids)) return 0;
        $ids = array_filter(array_map('intval', $ids), fn($v) => $v > 0);
        if (empty($ids)) return 0;
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("DELETE FROM reports WHERE report_id IN ($placeholders)");
        $stmt->execute(array_values($ids));
        return $stmt->rowCount();
    }
}
