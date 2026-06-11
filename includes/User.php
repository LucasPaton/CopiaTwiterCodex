<?php
/**
 * User — User operations (CRUD, follow, search, profile).
 */
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Notification.php';

class User {
    private static function db(): Database {
        return Database::getInstance();
    }

    /**
     * Register a new user.
     * Returns ['success' => true, 'id' => int] or ['success' => false, 'erros' => [...]]
     */
    public static function register(string $usuario, string $email, string $senha, string $confirmaSenha): array {
        $erros = [];
        $usuario = trim($usuario);
        $email = trim(strtolower($email));

        // Validations
        if (mb_strlen($usuario) < 3 || mb_strlen($usuario) > 50) {
            $erros[] = 'Usuário deve ter entre 3 e 50 caracteres.';
        }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $usuario)) {
            $erros[] = 'Usuário pode conter apenas letras, números e underscore.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erros[] = 'E-mail inválido.';
        }
        if (mb_strlen($senha) < 6) {
            $erros[] = 'Senha deve ter no mínimo 6 caracteres.';
        }
        if ($senha !== $confirmaSenha) {
            $erros[] = 'As senhas não coincidem.';
        }

        // Check uniqueness
        $db = self::db();
        if ($db->fetchOne("SELECT id FROM usuarios WHERE usuario = ?", [$usuario])) {
            $erros[] = 'Esse nome de usuário já está em uso.';
        }
        if ($db->fetchOne("SELECT id FROM usuarios WHERE email = ?", [$email])) {
            $erros[] = 'Esse e-mail já está cadastrado.';
        }

        if (!empty($erros)) {
            return ['success' => false, 'erros' => $erros];
        }

        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
        $id = $db->insert(
            "INSERT INTO usuarios (usuario, email, senha, nome_exibicao)
             VALUES (?, ?, ?, ?)",
            [$usuario, $email, $senhaHash, $usuario]
        );

        return ['success' => true, 'id' => $id];
    }

    /**
     * Get user by ID.
     */
    public static function getById(int $id): ?array {
        return self::db()->fetchOne(
            "SELECT id, usuario, nome_exibicao, email, bio, avatar, banner_perfil,
                    website, localizacao, verificado, privado, data_criacao, ultimo_acesso
             FROM usuarios WHERE id = ?",
            [$id]
        );
    }

    /**
     * Get user by username.
     */
    public static function getByUsername(string $usuario): ?array {
        return self::db()->fetchOne(
            "SELECT id, usuario, nome_exibicao, email, bio, avatar, banner_perfil,
                    website, localizacao, verificado, privado, data_criacao, ultimo_acesso
             FROM usuarios WHERE usuario = ?",
            [$usuario]
        );
    }

    /**
     * Check if username is available.
     */
    public static function isUsernameAvailable(string $usuario): bool {
        $row = self::db()->fetchOne(
            "SELECT id FROM usuarios WHERE usuario = ?",
            [$usuario]
        );
        return $row === null;
    }

    /**
     * Update user profile.
     */
    public static function updateProfile(int $userId, array $data): bool {
        $allowed = ['nome_exibicao', 'bio', 'website', 'localizacao'];
        $fields = [];
        $params = [];

        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "{$field} = ?";
                $params[] = $data[$field] !== '' ? $data[$field] : null;
            }
        }

        if (empty($fields)) return false;

        $params[] = $userId;
        $sql = "UPDATE usuarios SET " . implode(', ', $fields) . " WHERE id = ?";
        self::db()->query($sql, $params);
        return true;
    }

    /**
     * Upload and update avatar.
     * Returns filename on success, null on failure.
     */
    public static function uploadAvatar(int $userId, array $file): ?string {
        $filename = self::handleUpload($file, 'avatars');
        if (!$filename) return null;

        self::db()->query(
            "UPDATE usuarios SET avatar = ? WHERE id = ?",
            [$filename, $userId]
        );
        return $filename;
    }

    /**
     * Upload and update banner.
     */
    public static function uploadBanner(int $userId, array $file): ?string {
        $filename = self::handleUpload($file, 'banners');
        if (!$filename) return null;

        self::db()->query(
            "UPDATE usuarios SET banner_perfil = ? WHERE id = ?",
            [$filename, $userId]
        );
        return $filename;
    }

    /**
     * Handle file upload with validation.
     */
    private static function handleUpload(array $file, string $subdir): ?string {
        if ($file['error'] !== UPLOAD_ERR_OK) return null;

        // Check size (max 5MB)
        if ($file['size'] > 5 * 1024 * 1024) return null;

        // Validate MIME type (check actual content, not just extension)
        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, $allowedMimes)) return null;

        // Extension from MIME
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/gif'  => 'gif',
            'image/webp' => 'webp'
        ];
        $ext = $extensions[$mimeType];

        $filename = uniqid($subdir . '_', true) . '.' . $ext;
        $uploadDir = dirname(__DIR__) . '/uploads/';

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $destination = $uploadDir . $filename;
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            return null;
        }

        return $filename;
    }

    // ─── Follow System ────────────────────────────────────────

    /**
     * Follow a user. Returns true if followed, false if already following.
     */
    public static function follow(int $userId, int $targetId): bool {
        if ($userId === $targetId || $userId <= 0 || $targetId <= 0) return false;

        $db = self::db();
        $exists = $db->fetchOne(
            "SELECT id FROM usuarios_seguidores WHERE id_usuario = ? AND seguindo_id_usuario = ?",
            [$userId, $targetId]
        );

        if ($exists) return false;

        $db->insert(
            "INSERT INTO usuarios_seguidores (id_usuario, seguindo_id_usuario) VALUES (?, ?)",
            [$userId, $targetId]
        );

        // Create notification
        Notification::create($targetId, $userId, 'seguiu', null);

        return true;
    }

    /**
     * Unfollow a user. Returns true if unfollowed.
     */
    public static function unfollow(int $userId, int $targetId): bool {
        if ($userId === $targetId) return false;

        self::db()->query(
            "DELETE FROM usuarios_seguidores WHERE id_usuario = ? AND seguindo_id_usuario = ?",
            [$userId, $targetId]
        );
        return true;
    }

    /**
     * Check if userId follows targetId.
     */
    public static function isFollowing(int $userId, int $targetId): bool {
        $row = self::db()->fetchOne(
            "SELECT id FROM usuarios_seguidores WHERE id_usuario = ? AND seguindo_id_usuario = ?",
            [$userId, $targetId]
        );
        return $row !== null;
    }

    /**
     * Toggle follow/unfollow. Returns ['action' => 'seguiu'|'deixou_seguir']
     */
    public static function toggleFollow(int $userId, int $targetId): array {
        if (self::isFollowing($userId, $targetId)) {
            self::unfollow($userId, $targetId);
            return ['action' => 'deixou_seguir'];
        } else {
            self::follow($userId, $targetId);
            return ['action' => 'seguiu'];
        }
    }

    /**
     * Get followers of a user (paginated).
     */
    public static function getFollowers(int $userId, int $page = 1, int $limit = 20): array {
        $offset = ($page - 1) * $limit;
        return self::db()->fetchAll(
            "SELECT u.id, u.usuario, u.nome_exibicao, u.avatar, u.bio, u.verificado
             FROM usuarios_seguidores us
             JOIN usuarios u ON u.id = us.id_usuario
             WHERE us.seguindo_id_usuario = ?
             ORDER BY us.data_registro DESC
             LIMIT ? OFFSET ?",
            [$userId, $limit, $offset]
        );
    }

    /**
     * Get users that userId follows (paginated).
     */
    public static function getFollowing(int $userId, int $page = 1, int $limit = 20): array {
        $offset = ($page - 1) * $limit;
        return self::db()->fetchAll(
            "SELECT u.id, u.usuario, u.nome_exibicao, u.avatar, u.bio, u.verificado
             FROM usuarios_seguidores us
             JOIN usuarios u ON u.id = us.seguindo_id_usuario
             WHERE us.id_usuario = ?
             ORDER BY us.data_registro DESC
             LIMIT ? OFFSET ?",
            [$userId, $limit, $offset]
        );
    }

    /**
     * Get user stats: posts, following, followers.
     */
    public static function getStats(int $userId): array {
        $db = self::db();
        return [
            'posts'       => (int) $db->fetchColumn("SELECT COUNT(*) FROM posts WHERE id_usuario = ?", [$userId]),
            'seguindo'    => (int) $db->fetchColumn("SELECT COUNT(*) FROM usuarios_seguidores WHERE id_usuario = ?", [$userId]),
            'seguidores'  => (int) $db->fetchColumn("SELECT COUNT(*) FROM usuarios_seguidores WHERE seguindo_id_usuario = ?", [$userId])
        ];
    }

    /**
     * Get suggested users to follow (most followed, not already followed).
     */
    public static function getSuggestions(int $userId, int $limit = 6): array {
        return self::db()->fetchAll(
            "SELECT u.id, u.usuario, u.nome_exibicao, u.avatar, u.bio, u.verificado,
                    COUNT(us.id) AS total_seguidores
             FROM usuarios u
             LEFT JOIN usuarios_seguidores us ON us.seguindo_id_usuario = u.id
             WHERE u.id != ?
               AND u.id NOT IN (
                   SELECT seguindo_id_usuario FROM usuarios_seguidores WHERE id_usuario = ?
               )
             GROUP BY u.id
             ORDER BY total_seguidores DESC
             LIMIT ?",
            [$userId, $userId, $limit]
        );
    }

    /**
     * Search users by username or display name.
     */
    public static function search(string $query, int $page = 1, int $limit = 20): array {
        $offset = ($page - 1) * $limit;
        $term = '%' . $query . '%';
        return self::db()->fetchAll(
            "SELECT id, usuario, nome_exibicao, avatar, bio, verificado
             FROM usuarios
             WHERE usuario LIKE ? OR nome_exibicao LIKE ?
             ORDER BY usuario ASC
             LIMIT ? OFFSET ?",
            [$term, $term, $limit, $offset]
        );
    }

    /**
     * Change password.
     */
    public static function changePassword(int $userId, string $senhaAtual, string $novaSenha): array {
        $db = self::db();
        $user = $db->fetchOne("SELECT senha FROM usuarios WHERE id = ?", [$userId]);

        if (!$user || !password_verify($senhaAtual, $user['senha'])) {
            return ['success' => false, 'erro' => 'Senha atual incorreta.'];
        }

        if (mb_strlen($novaSenha) < 6) {
            return ['success' => false, 'erro' => 'Nova senha deve ter no mínimo 6 caracteres.'];
        }

        $hash = password_hash($novaSenha, PASSWORD_DEFAULT);
        $db->query("UPDATE usuarios SET senha = ? WHERE id = ?", [$hash, $userId]);
        return ['success' => true];
    }

    /**
     * Change email.
     */
    public static function changeEmail(int $userId, string $novoEmail): array {
        $novoEmail = trim(strtolower($novoEmail));
        if (!filter_var($novoEmail, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'erro' => 'E-mail inválido.'];
        }

        $db = self::db();
        $exists = $db->fetchOne("SELECT id FROM usuarios WHERE email = ? AND id != ?", [$novoEmail, $userId]);
        if ($exists) {
            return ['success' => false, 'erro' => 'Este e-mail já está em uso.'];
        }

        $db->query("UPDATE usuarios SET email = ? WHERE id = ?", [$novoEmail, $userId]);
        return ['success' => true];
    }

    /**
     * Toggle private account.
     */
    public static function togglePrivate(int $userId): array {
        $db = self::db();
        $current = (int) $db->fetchColumn("SELECT privado FROM usuarios WHERE id = ?", [$userId]);
        $newVal = $current === 1 ? 0 : 1;
        $db->query("UPDATE usuarios SET privado = ? WHERE id = ?", [$newVal, $userId]);
        return ['privado' => $newVal];
    }

    /**
     * Delete account (requires password confirmation).
     */
    public static function deleteAccount(int $userId, string $senha): array {
        $db = self::db();
        $user = $db->fetchOne("SELECT senha FROM usuarios WHERE id = ?", [$userId]);

        if (!$user || !password_verify($senha, $user['senha'])) {
            return ['success' => false, 'erro' => 'Senha incorreta.'];
        }

        $db->query("DELETE FROM usuarios WHERE id = ?", [$userId]);
        return ['success' => true];
    }
}
