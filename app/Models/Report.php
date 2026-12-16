<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class Report extends Model
{

    // For Workers to submit a new report
    public function submit(int $userId, string $subject, string $message, ?string $attachment): bool
    {
        $stmt = $this->db->prepare("INSERT INTO reports (user_id, target_role, subject, message, attachment) VALUES (?, 'Manager', ?, ?, ?)");
        return $stmt->execute([$userId, $subject, $message, $attachment]);
    }

    // For Workers to see their own reports
    public function getMyReports(int $userId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM reports WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    // For Managers/IT to see their inbox
    public function getInbox(string $role): array
    {
        $stmt = $this->db->prepare("
            SELECT r.*, u.full_name AS sender_name 
            FROM reports r 
            LEFT JOIN users u ON r.user_id = u.user_id 
            WHERE r.target_role = ? 
            ORDER BY r.status ASC, r.created_at DESC
        ");
        $stmt->execute([$role]);
        return $stmt->fetchAll();
    }
    public function getInboxCount(string $role, ?string $search = null): int
    {
        $sql = "SELECT COUNT(*) FROM reports r LEFT JOIN users u ON r.user_id = u.user_id WHERE LOWER(r.target_role) = LOWER(?)";
        $params = [$role];
        if ($search !== null && trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $sql .= " AND (r.subject ILIKE ? OR r.message ILIKE ? OR u.full_name ILIKE ?)";
            $params = array_merge($params, [$like, $like, $like]);
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getInboxPaginated(string $role, int $limit, int $offset, ?string $search = null): array
    {
        $sql = "SELECT r.*, u.full_name AS sender_name FROM reports r LEFT JOIN users u ON r.user_id = u.user_id WHERE LOWER(r.target_role) = LOWER(?)";
        $params = [$role];
        if ($search !== null && trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $sql .= " AND (r.subject ILIKE ? OR r.message ILIKE ? OR u.full_name ILIKE ?)";
            $params = array_merge($params, [$like, $like, $like]);
        }
        $sql .= " ORDER BY r.status ASC, r.created_at DESC LIMIT " . intval($limit) . " OFFSET " . intval($offset);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    // Resolve a ticket
    public function resolve(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE reports SET status = 'Resolved' WHERE report_id = ?");
        return $stmt->execute([$id]);
    }

    // Escalate a ticket to IT
    public function escalate(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE reports SET target_role = 'IT' WHERE report_id = ?");
        return $stmt->execute([$id]);
    }
    // ADD: total count for inbox pagination
    public function getInboxCount(string $role): int
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM reports
            WHERE LOWER(target_role) = LOWER(:role)
        ");
        $stmt->bindValue(':role', $role);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    // ADD: paginated inbox
    public function getInboxPaginated(string $role, int $limit, int $offset): array
    {
        $stmt = $this->db->prepare("
            SELECT r.*, u.full_name AS sender_name
            FROM reports r
            LEFT JOIN users u ON r.user_id = u.user_id
            WHERE LOWER(r.target_role) = LOWER(:role)
            ORDER BY r.status ASC, r.created_at DESC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':role', $role);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
