<?php
/**
 * Post — Post operations (CRUD, likes, reposts, bookmarks, hashtags, search).
 */
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Notification.php';

class Post {
    private static function db(): Database {
        return Database::getInstance();
    }

    /**
     * Create a new post.
     * Returns ['success' => true, 'id_post' => int] or ['success' => false, 'erro' => string]
     */
    public static function create(int $userId, string $conteudo, ?array $imagemFile = null, string $tipo = 'post', ?int $idPostOriginal = null): array {
        $conteudo = trim($conteudo);

        if (mb_strlen($conteudo) === 0 || mb_strlen($conteudo) > 500) {
            return ['success' => false, 'erro' => 'O conteúdo deve ter entre 1 e 500 caracteres.'];
        }

        $db = self::db();

        // Prevent reposting/quoting own post
        if ($tipo === 'repost' && $idPostOriginal) {
            $original = $db->fetchOne("SELECT id_usuario FROM posts WHERE id_post = ?", [$idPostOriginal]);
            if ($original && $original['id_usuario'] === $userId) {
                return ['success' => false, 'erro' => 'Você não pode repostar sua própria publicação.'];
            }
        }

        $imagemUrl = null;
        if ($imagemFile && $imagemFile['error'] === UPLOAD_ERR_OK) {
            $imagemUrl = self::handleImageUpload($imagemFile);
            if ($imagemUrl === null) {
                return ['success' => false, 'erro' => 'Erro ao fazer upload da imagem. Verifique o formato e tamanho (máx 5MB).'];
            }
        }

        $db = self::db();
        $idPost = $db->insert(
            "INSERT INTO posts (id_usuario, conteudo, imagem_url, tipo, id_post_original)
             VALUES (?, ?, ?, ?, ?)",
            [$userId, $conteudo, $imagemUrl, $tipo, $idPostOriginal]
        );

        // Extract and save hashtags
        self::processHashtags($idPost, $conteudo);

        // Extract @mentions and notify
        self::processMentions($idPost, $userId, $conteudo);

        // If repost, increment counter and notify
        if ($tipo === 'repost' && $idPostOriginal) {
            $db->query("UPDATE posts SET qtd_reposts = qtd_reposts + 1 WHERE id_post = ?", [$idPostOriginal]);
            $original = $db->fetchOne("SELECT id_usuario FROM posts WHERE id_post = ?", [$idPostOriginal]);
            if ($original && $original['id_usuario'] !== $userId) {
                Notification::create($original['id_usuario'], $userId, 'repost', $idPostOriginal);
            }
        }

        // If reply, increment comment counter on original
        if ($tipo === 'reply' && $idPostOriginal) {
            $db->query("UPDATE posts SET qtd_comentarios = qtd_comentarios + 1 WHERE id_post = ?", [$idPostOriginal]);
        }

        return ['success' => true, 'id_post' => $idPost];
    }

    /**
     * Handle post image upload.
     */
    private static function handleImageUpload(array $file): ?string {
        if ($file['size'] > 5 * 1024 * 1024) return null;

        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $allowedMimes)) return null;

        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
        $ext = $extensions[$mime];
        $filename = 'post_' . uniqid('', true) . '.' . $ext;

        $uploadDir = dirname(__DIR__) . '/uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        if (!move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
            return null;
        }

        return $filename;
    }

    /**
     * Delete a post (ownership check included).
     */
    public static function delete(int $postId, int $userId): bool {
        $db = self::db();
        $post = $db->fetchOne("SELECT id_usuario, imagem_url, tipo, id_post_original FROM posts WHERE id_post = ?", [$postId]);

        if (!$post || $post['id_usuario'] !== $userId) {
            return false;
        }

        // If repost, decrement counter
        if ($post['tipo'] === 'repost' && $post['id_post_original']) {
            $db->query("UPDATE posts SET qtd_reposts = GREATEST(qtd_reposts - 1, 0) WHERE id_post = ?", [$post['id_post_original']]);
        }

        // Delete image file if exists
        if ($post['imagem_url']) {
            $filePath = dirname(__DIR__) . '/uploads/' . $post['imagem_url'];
            if (file_exists($filePath)) unlink($filePath);
        }

        $db->query("DELETE FROM posts WHERE id_post = ?", [$postId]);
        return true;
    }

    /**
     * Get a single post by ID (with user interaction data).
     */
    public static function getById(int $postId, int $currentUserId = 0): ?array {
        $db = self::db();
        $post = $db->fetchOne(
            "SELECT p.*, u.usuario, u.nome_exibicao, u.avatar, u.verificado
             FROM posts p
             JOIN usuarios u ON u.id = p.id_usuario
             WHERE p.id_post = ?",
            [$postId]
        );

        if (!$post) return null;

        // Add interaction status for current user
        if ($currentUserId > 0) {
            $post['curtiu'] = (bool) $db->fetchOne(
                "SELECT id FROM curtidas WHERE id_usuario = ? AND id_post = ?",
                [$currentUserId, $postId]
            );
            $post['salvou'] = (bool) $db->fetchOne(
                "SELECT id FROM bookmarks WHERE id_usuario = ? AND id_post = ?",
                [$currentUserId, $postId]
            );
            $post['repostou'] = (bool) $db->fetchOne(
                "SELECT id_post FROM posts WHERE id_usuario = ? AND tipo = 'repost' AND id_post_original = ?",
                [$currentUserId, $postId]
            );
        }

        // If repost, fetch original post
        if ($post['tipo'] === 'repost' && $post['id_post_original']) {
            $post['post_original'] = $db->fetchOne(
                "SELECT p.*, u.usuario, u.nome_exibicao, u.avatar, u.verificado
                 FROM posts p
                 JOIN usuarios u ON u.id = p.id_usuario
                 WHERE p.id_post = ?",
                [$post['id_post_original']]
            );
        }

        return $post;
    }

    /**
     * Get feed — posts from followed users (timeline).
     */
    public static function getFeedFollowing(int $userId, int $page = 1, int $limit = 20): array {
        $offset = ($page - 1) * $limit;
        $db = self::db();

        $posts = $db->fetchAll(
            "SELECT p.*, u.usuario, u.nome_exibicao, u.avatar, u.verificado
             FROM posts p
             JOIN usuarios u ON u.id = p.id_usuario
             WHERE p.id_usuario = ?
                OR p.id_usuario IN (
                    SELECT seguindo_id_usuario FROM usuarios_seguidores WHERE id_usuario = ?
                )
             ORDER BY p.data_criacao DESC
             LIMIT ? OFFSET ?",
            [$userId, $userId, $limit, $offset]
        );

        return self::enrichPosts($posts, $userId);
    }

    /**
     * Get feed — popular posts from last 2 days ("Para você").
     */
    public static function getFeedForYou(int $userId, int $page = 1, int $limit = 20): array {
        $offset = ($page - 1) * $limit;
        $db = self::db();

        $posts = $db->fetchAll(
            "SELECT p.*, u.usuario, u.nome_exibicao, u.avatar, u.verificado
             FROM posts p
             JOIN usuarios u ON u.id = p.id_usuario
             WHERE p.data_criacao >= DATE_SUB(NOW(), INTERVAL 2 DAY)
               AND p.id_usuario != ?
             ORDER BY (p.qtd_curtidas + p.qtd_comentarios + p.qtd_reposts) DESC, p.data_criacao DESC
             LIMIT ? OFFSET ?",
            [$userId, $limit, $offset]
        );

        return self::enrichPosts($posts, $userId);
    }

    /**
     * Get posts from a specific user.
     */
    public static function getUserPosts(int $targetUserId, int $currentUserId, int $page = 1, string $filter = 'posts', int $limit = 20): array {
        $offset = ($page - 1) * $limit;
        $db = self::db();

        $where = "p.id_usuario = ?";
        $params = [$targetUserId];

        switch ($filter) {
            case 'respostas':
                $where .= " AND p.tipo = 'reply'";
                break;
            case 'midia':
                $where .= " AND p.imagem_url IS NOT NULL";
                break;
            case 'posts':
            default:
                $where .= " AND p.tipo != 'reply'";
                break;
        }

        $posts = $db->fetchAll(
            "SELECT p.*, u.usuario, u.nome_exibicao, u.avatar, u.verificado
             FROM posts p
             JOIN usuarios u ON u.id = p.id_usuario
             WHERE {$where}
             ORDER BY p.data_criacao DESC
             LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        );

        return self::enrichPosts($posts, $currentUserId);
    }

    /**
     * Enrich posts with interaction status and original post data.
     */
    private static function enrichPosts(array $posts, int $currentUserId): array {
        $db = self::db();
        foreach ($posts as &$post) {
            if ($currentUserId > 0) {
                $post['curtiu'] = (bool) $db->fetchOne(
                    "SELECT id FROM curtidas WHERE id_usuario = ? AND id_post = ?",
                    [$currentUserId, $post['id_post']]
                );
                $post['salvou'] = (bool) $db->fetchOne(
                    "SELECT id FROM bookmarks WHERE id_usuario = ? AND id_post = ?",
                    [$currentUserId, $post['id_post']]
                );
                $post['repostou'] = (bool) $db->fetchOne(
                    "SELECT id_post FROM posts WHERE id_usuario = ? AND tipo = 'repost' AND id_post_original = ?",
                    [$currentUserId, $post['id_post']]
                );
            }

            // If repost, fetch original
            if ($post['tipo'] === 'repost' && $post['id_post_original']) {
                $op = $db->fetchOne(
                    "SELECT p.*, u.usuario, u.nome_exibicao, u.avatar, u.verificado
                     FROM posts p
                     JOIN usuarios u ON u.id = p.id_usuario
                     WHERE p.id_post = ?",
                    [$post['id_post_original']]
                );
                if ($op) {
                    if ($currentUserId > 0) {
                        $op['curtiu'] = (bool) $db->fetchOne(
                            "SELECT id FROM curtidas WHERE id_usuario = ? AND id_post = ?",
                            [$currentUserId, $op['id_post']]
                        );
                        $op['salvou'] = (bool) $db->fetchOne(
                            "SELECT id FROM bookmarks WHERE id_usuario = ? AND id_post = ?",
                            [$currentUserId, $op['id_post']]
                        );
                        $op['repostou'] = (bool) $db->fetchOne(
                            "SELECT id_post FROM posts WHERE id_usuario = ? AND tipo = 'repost' AND id_post_original = ?",
                            [$currentUserId, $op['id_post']]
                        );
                    } else {
                        $op['curtiu'] = false;
                        $op['salvou'] = false;
                        $op['repostou'] = false;
                    }
                    $post['post_original'] = $op;
                }
            }
        }
        return $posts;
    }

    // ─── Likes ────────────────────────────────────────────────

    /**
     * Toggle like. Returns ['action' => 'curtiu'|'descurtiu', 'total' => int]
     */
    public static function toggleLike(int $userId, int $postId): array {
        $db = self::db();
        $exists = $db->fetchOne(
            "SELECT id FROM curtidas WHERE id_usuario = ? AND id_post = ?",
            [$userId, $postId]
        );

        if ($exists) {
            $db->query("DELETE FROM curtidas WHERE id_usuario = ? AND id_post = ?", [$userId, $postId]);
            $db->query("UPDATE posts SET qtd_curtidas = GREATEST(qtd_curtidas - 1, 0) WHERE id_post = ?", [$postId]);
            $action = 'descurtiu';
        } else {
            $db->insert("INSERT INTO curtidas (id_usuario, id_post) VALUES (?, ?)", [$userId, $postId]);
            $db->query("UPDATE posts SET qtd_curtidas = qtd_curtidas + 1 WHERE id_post = ?", [$postId]);
            $action = 'curtiu';

            // Notify post owner
            $post = $db->fetchOne("SELECT id_usuario FROM posts WHERE id_post = ?", [$postId]);
            if ($post && $post['id_usuario'] !== $userId) {
                Notification::create($post['id_usuario'], $userId, 'curtida', $postId);
            }
        }

        $total = (int) $db->fetchColumn("SELECT qtd_curtidas FROM posts WHERE id_post = ?", [$postId]);
        return ['action' => $action, 'total' => $total];
    }

    // ─── Bookmarks ────────────────────────────────────────────

    /**
     * Toggle bookmark. Returns ['action' => 'salvou'|'removeu']
     */
    public static function toggleBookmark(int $userId, int $postId): array {
        $db = self::db();
        $exists = $db->fetchOne(
            "SELECT id FROM bookmarks WHERE id_usuario = ? AND id_post = ?",
            [$userId, $postId]
        );

        if ($exists) {
            $db->query("DELETE FROM bookmarks WHERE id_usuario = ? AND id_post = ?", [$userId, $postId]);
            return ['action' => 'removeu'];
        } else {
            $db->insert("INSERT INTO bookmarks (id_usuario, id_post) VALUES (?, ?)", [$userId, $postId]);
            return ['action' => 'salvou'];
        }
    }

    /**
     * Toggle standard repost.
     * Returns ['success' => true, 'action' => 'repostou'|'removeu', 'total' => int] or ['success' => false, 'erro' => string]
     */
    public static function toggleRepost(int $userId, int $postId): array {
        $db = self::db();
        
        // Check ownership: a user cannot repost their own post
        $post = $db->fetchOne("SELECT id_usuario FROM posts WHERE id_post = ?", [$postId]);
        if (!$post) {
            return ['success' => false, 'erro' => 'Post não encontrado.'];
        }
        if ($post['id_usuario'] == $userId) {
            return ['success' => false, 'erro' => 'Você não pode repostar sua própria publicação.'];
        }
        
        // Check if a standard repost (type='repost', same user, same original post) already exists
        $exists = $db->fetchOne(
            "SELECT id_post FROM posts 
             WHERE id_usuario = ? AND tipo = 'repost' AND id_post_original = ? AND (conteudo = '🔁' OR conteudo = '' OR conteudo IS NULL)",
            [$userId, $postId]
        );
        
        if ($exists) {
            // Delete the repost
            $db->query("DELETE FROM posts WHERE id_post = ?", [$exists['id_post']]);
            $db->query("UPDATE posts SET qtd_reposts = GREATEST(qtd_reposts - 1, 0) WHERE id_post = ?", [$postId]);
            $action = 'removeu';
        } else {
            // Create a standard repost
            $db->insert(
                "INSERT INTO posts (id_usuario, conteudo, tipo, id_post_original) 
                 VALUES (?, '', 'repost', ?)",
                [$userId, $postId]
            );
            $db->query("UPDATE posts SET qtd_reposts = qtd_reposts + 1 WHERE id_post = ?", [$postId]);
            $action = 'repostou';
            
            // Create notification for original post owner
            if ($post['id_usuario'] != $userId) {
                Notification::create($post['id_usuario'], $userId, 'repost', $postId);
            }
        }
        
        $total = (int) $db->fetchColumn("SELECT qtd_reposts FROM posts WHERE id_post = ?", [$postId]);
        return ['success' => true, 'action' => $action, 'total' => $total];
    }

    /**
     * Get bookmarked posts.
     */
    public static function getBookmarks(int $userId, int $page = 1, int $limit = 20): array {
        $offset = ($page - 1) * $limit;
        $db = self::db();

        $posts = $db->fetchAll(
            "SELECT p.*, u.usuario, u.nome_exibicao, u.avatar, u.verificado
             FROM bookmarks b
             JOIN posts p ON p.id_post = b.id_post
             JOIN usuarios u ON u.id = p.id_usuario
             WHERE b.id_usuario = ?
             ORDER BY b.data_salvo DESC
             LIMIT ? OFFSET ?",
            [$userId, $limit, $offset]
        );

        return self::enrichPosts($posts, $userId);
    }

    // ─── Hashtags ─────────────────────────────────────────────

    /**
     * Extract #hashtags from content and save to DB.
     */
    public static function processHashtags(int $postId, string $conteudo): void {
        $tags = self::extractHashtags($conteudo);
        if (empty($tags)) return;

        $db = self::db();
        foreach ($tags as $tag) {
            $tag = mb_strtolower($tag);
            // Insert or update hashtag count
            $db->query(
                "INSERT INTO hashtags (nome, qtd_uso) VALUES (?, 1)
                 ON DUPLICATE KEY UPDATE qtd_uso = qtd_uso + 1",
                [$tag]
            );

            $hashtagId = $db->fetchColumn("SELECT id FROM hashtags WHERE nome = ?", [$tag]);
            if ($hashtagId) {
                $db->query(
                    "INSERT IGNORE INTO post_hashtags (id_post, id_hashtag) VALUES (?, ?)",
                    [$postId, $hashtagId]
                );
            }
        }
    }

    /**
     * Extract hashtag words from content.
     */
    public static function extractHashtags(string $conteudo): array {
        preg_match_all('/#([a-zA-Z0-9_\x{00C0}-\x{024F}]+)/u', $conteudo, $matches);
        return array_unique($matches[1] ?? []);
    }

    /**
     * Extract @mentions from content and create notifications.
     */
    public static function processMentions(int $postId, int $userId, string $conteudo): void {
        preg_match_all('/@([a-zA-Z0-9_]+)/', $conteudo, $matches);
        $mentions = array_unique($matches[1] ?? []);

        if (empty($mentions)) return;

        $db = self::db();
        foreach ($mentions as $username) {
            $user = $db->fetchOne("SELECT id FROM usuarios WHERE usuario = ?", [$username]);
            if ($user && $user['id'] !== $userId) {
                Notification::create($user['id'], $userId, 'mencao', $postId);
            }
        }
    }

    /**
     * Get trending hashtags (last 24h by default).
     */
    public static function getTrending(int $hours = 24, int $limit = 10): array {
        return self::db()->fetchAll(
            "SELECT h.nome, COUNT(ph.id_post) AS contagem
             FROM post_hashtags ph
             JOIN hashtags h ON h.id = ph.id_hashtag
             JOIN posts p ON p.id_post = ph.id_post
             WHERE p.data_criacao >= DATE_SUB(NOW(), INTERVAL ? HOUR)
             GROUP BY h.id
             ORDER BY contagem DESC
             LIMIT ?",
            [$hours, $limit]
        );
    }

    // ─── Search ───────────────────────────────────────────────

    /**
     * Search posts by content.
     */
    public static function search(string $query, int $currentUserId, int $page = 1, int $limit = 20): array {
        $offset = ($page - 1) * $limit;
        $term = '%' . $query . '%';

        $posts = self::db()->fetchAll(
            "SELECT p.*, u.usuario, u.nome_exibicao, u.avatar, u.verificado
             FROM posts p
             JOIN usuarios u ON u.id = p.id_usuario
             WHERE p.conteudo LIKE ?
             ORDER BY p.data_criacao DESC
             LIMIT ? OFFSET ?",
            [$term, $limit, $offset]
        );

        return self::enrichPosts($posts, $currentUserId);
    }

    /**
     * Search hashtags.
     */
    public static function searchHashtags(string $query, int $limit = 20): array {
        $term = '%' . $query . '%';
        return self::db()->fetchAll(
            "SELECT nome, qtd_uso FROM hashtags
             WHERE nome LIKE ?
             ORDER BY qtd_uso DESC
             LIMIT ?",
            [$term, $limit]
        );
    }

    /**
     * Get posts by hashtag.
     */
    public static function getByHashtag(string $hashtag, int $currentUserId, int $page = 1, int $limit = 20): array {
        $offset = ($page - 1) * $limit;
        $posts = self::db()->fetchAll(
            "SELECT p.*, u.usuario, u.nome_exibicao, u.avatar, u.verificado
             FROM posts p
             JOIN usuarios u ON u.id = p.id_usuario
             JOIN post_hashtags ph ON ph.id_post = p.id_post
             JOIN hashtags h ON h.id = ph.id_hashtag
             WHERE h.nome = ?
             ORDER BY p.data_criacao DESC
             LIMIT ? OFFSET ?",
            [mb_strtolower($hashtag), $limit, $offset]
        );
        return self::enrichPosts($posts, $currentUserId);
    }
}
