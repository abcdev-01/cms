<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class PasswordReset extends Model
{

    /**
     * Creates a new reset token for a user.
     * Invalidates any previous unused tokens for that user.
     * Returns the raw token (to be sent via email).
     */
    public function createForUser(int $userId): string
    {
        // Cleanup expired tokens globally
        $this->db->query("DELETE FROM password_resets WHERE expires_at < NOW()");

        // Invalidate any previous unused tokens for this user
        $stmt = $this->db->prepare("DELETE FROM password_resets WHERE user_id = ? AND used_at IS NULL");
        $stmt->execute([$userId]);

        // Generate token
        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $stmt = $this->db->prepare("
            INSERT INTO password_resets (user_id, token_hash, expires_at)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$userId, $tokenHash, $expiresAt]);

        return $rawToken;
    }

    /**
     * Validates a raw token. Returns the user_id if valid, else null.
     */
    public function validateToken(string $rawToken): ?int
    {
        $tokenHash = hash('sha256', $rawToken);

        $stmt = $this->db->prepare("
            SELECT user_id FROM password_resets
            WHERE token_hash = ?
              AND expires_at > NOW()
              AND used_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$tokenHash]);
        $row = $stmt->fetch();
        return $row ? (int)$row['user_id'] : null;
    }

    /**
     * Marks a token as used. Prevents reuse.
     */
    public function markUsed(string $rawToken): bool
    {
        $tokenHash = hash('sha256', $rawToken);
        $stmt = $this->db->prepare("UPDATE password_resets SET used_at = NOW() WHERE token_hash = ?");
        return $stmt->execute([$tokenHash]);
    }
}
