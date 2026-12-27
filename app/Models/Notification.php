<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class Notification extends Model
{

    public function create(int $userId, string $type, string $title, string $message = '', ?string $link = null): bool
    {
        $stmt = $this->db->prepare("
            INSERT INTO notifications (user_id, type, title, message, link)
            VALUES (?, ?, ?, ?, ?)
        ");
        return $stmt->execute([$userId, $type, $title, $message, $link]);
    }

    public function getUnreadCount(int $userId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = FALSE");
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    public function getUnread(int $userId, int $limit = 5): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM notifications
            WHERE user_id = ? AND is_read = FALSE
            ORDER BY created_at DESC
            LIMIT ?
        ");
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id): array|false
    {
        $stmt = $this->db->prepare("SELECT * FROM notifications WHERE notification_id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function markAsRead(int $notificationId, int $userId): bool
    {
        $stmt = $this->db->prepare("UPDATE notifications SET is_read = TRUE WHERE notification_id = ? AND user_id = ?");
        return $stmt->execute([$notificationId, $userId]);
    }

    public function markAllAsRead(int $userId): int
    {
        $stmt = $this->db->prepare("UPDATE notifications SET is_read = TRUE WHERE user_id = ? AND is_read = FALSE");
        $stmt->execute([$userId]);
        return $stmt->rowCount();
    }
}
