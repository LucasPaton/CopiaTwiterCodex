<?php
/**
 * Notification — Notification operations.
 */
require_once __DIR__ . '/Database.php';

class Notification {
    private static function db(): Database {
        return Database::getInstance();
    }

    /**
     * Create a notification.
     */
    public static function create(int $targetUserId, int $sourceUserId, string $tipo, ?int $postId = null): void {
        // Don't notify yourself
        if ($targetUserId === $sourceUserId) return;

        $validTypes = ['curtida', 'comentario', 'repost', 'seguiu', 'mencao'];
        if (!in_array($tipo, $validTypes)) return;

        self::db()->insert(
            "INSERT INTO notificacoes (id_usuario_destino, id_usuario_origem, tipo, id_post)
             VALUES (?, ?, ?, ?)",
            [$targetUserId, $sourceUserId, $tipo, $postId]
        );
    }

    /**
     * Get notifications for a user (paginated).
     */
    public static function getForUser(int $userId, int $page = 1, int $limit = 20): array {
        $offset = ($page - 1) * $limit;
        return self::db()->fetchAll(
            "SELECT n.*, u.usuario, u.nome_exibicao, u.avatar, u.verificado
             FROM notificacoes n
             JOIN usuarios u ON u.id = n.id_usuario_origem
             WHERE n.id_usuario_destino = ?
             ORDER BY n.data_criacao DESC
             LIMIT ? OFFSET ?",
            [$userId, $limit, $offset]
        );
    }

    /**
     * Get unread notification count.
     */
    public static function getUnreadCount(int $userId): int {
        return (int) self::db()->fetchColumn(
            "SELECT COUNT(*) FROM notificacoes WHERE id_usuario_destino = ? AND lida = 0",
            [$userId]
        );
    }

    /**
     * Mark a single notification as read.
     */
    public static function markAsRead(int $notificationId, int $userId): bool {
        self::db()->query(
            "UPDATE notificacoes SET lida = 1 WHERE id = ? AND id_usuario_destino = ?",
            [$notificationId, $userId]
        );
        return true;
    }

    /**
     * Mark all notifications as read.
     */
    public static function markAllAsRead(int $userId): void {
        self::db()->query(
            "UPDATE notificacoes SET lida = 1 WHERE id_usuario_destino = ? AND lida = 0",
            [$userId]
        );
    }
}
