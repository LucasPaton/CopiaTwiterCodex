<?php
/**
 * Comment — Comment operations.
 */
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Notification.php';

class Comment {
    private static function db(): Database {
        return Database::getInstance();
    }

    /**
     * Create a comment on a post.
     */
    public static function create(int $postId, int $userId, string $conteudo): array {
        $conteudo = trim($conteudo);

        if (mb_strlen($conteudo) === 0 || mb_strlen($conteudo) > 500) {
            return ['success' => false, 'erro' => 'Comentário deve ter entre 1 e 500 caracteres.'];
        }

        $db = self::db();

        // Check post exists
        $post = $db->fetchOne("SELECT id_usuario FROM posts WHERE id_post = ?", [$postId]);
        if (!$post) {
            return ['success' => false, 'erro' => 'Post não encontrado.'];
        }

        $id = $db->insert(
            "INSERT INTO comentarios (id_post, id_usuario, conteudo) VALUES (?, ?, ?)",
            [$postId, $userId, $conteudo]
        );

        // Update comment count
        $db->query("UPDATE posts SET qtd_comentarios = qtd_comentarios + 1 WHERE id_post = ?", [$postId]);

        // Notify post owner
        if ($post['id_usuario'] !== $userId) {
            Notification::create($post['id_usuario'], $userId, 'comentario', $postId);
        }

        // Process @mentions in comment
        preg_match_all('/@([a-zA-Z0-9_]+)/', $conteudo, $matches);
        $mentions = array_unique($matches[1] ?? []);
        foreach ($mentions as $username) {
            $mentioned = $db->fetchOne("SELECT id FROM usuarios WHERE usuario = ?", [$username]);
            if ($mentioned && $mentioned['id'] !== $userId) {
                Notification::create($mentioned['id'], $userId, 'mencao', $postId);
            }
        }

        // Get the created comment with user data
        $comment = $db->fetchOne(
            "SELECT c.*, u.usuario, u.nome_exibicao, u.avatar, u.verificado
             FROM comentarios c
             JOIN usuarios u ON u.id = c.id_usuario
             WHERE c.id_comentario = ?",
            [$id]
        );

        return ['success' => true, 'comentario' => $comment];
    }

    /**
     * Delete a comment (ownership check).
     */
    public static function delete(int $commentId, int $userId): bool {
        $db = self::db();
        $comment = $db->fetchOne(
            "SELECT id_post, id_usuario FROM comentarios WHERE id_comentario = ?",
            [$commentId]
        );

        if (!$comment || $comment['id_usuario'] !== $userId) {
            return false;
        }

        $db->query("DELETE FROM comentarios WHERE id_comentario = ?", [$commentId]);
        $db->query(
            "UPDATE posts SET qtd_comentarios = GREATEST(qtd_comentarios - 1, 0) WHERE id_post = ?",
            [$comment['id_post']]
        );

        return true;
    }

    /**
     * Get comments for a post (paginated).
     */
    public static function getByPost(int $postId, int $page = 1, int $limit = 20): array {
        $offset = ($page - 1) * $limit;
        return self::db()->fetchAll(
            "SELECT c.*, u.usuario, u.nome_exibicao, u.avatar, u.verificado
             FROM comentarios c
             JOIN usuarios u ON u.id = c.id_usuario
             WHERE c.id_post = ?
             ORDER BY c.data_criacao ASC
             LIMIT ? OFFSET ?",
            [$postId, $limit, $offset]
        );
    }

    /**
     * Count comments for a post.
     */
    public static function countByPost(int $postId): int {
        return (int) self::db()->fetchColumn(
            "SELECT COUNT(*) FROM comentarios WHERE id_post = ?",
            [$postId]
        );
    }
}
