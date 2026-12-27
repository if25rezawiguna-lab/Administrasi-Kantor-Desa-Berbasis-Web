<?php
class Log {
    public static function catat($aktivitas, $userId = null) {
        $userId = $userId ?? ($_SESSION['user']['id'] ?? null);
        Database::getInstance()->exec(
            "INSERT INTO aktivitas_user (user_id, aktivitas, ip) VALUES (?,?,?)",
            [$userId, $aktivitas, $_SERVER['REMOTE_ADDR'] ?? '']
        );
    }
}
