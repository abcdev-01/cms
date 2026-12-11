<?php

namespace App\Core;

class Logger
{
    public static function log(string $action, string $details = ''): void
    {
        if (!isset($_SESSION['user_id'])) return;

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $action, $details]);
        } catch (\PDOException $e) {
            error_log("Logger Error: " . $e->getMessage());
        }
    }
}
