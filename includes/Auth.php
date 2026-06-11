<?php
/**
 * Auth — Authentication, session, CSRF, and rate limiting.
 */
require_once __DIR__ . '/Database.php';

class Auth {
    /**
     * Start session if not already started.
     */
    public static function init(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Check if user is logged in.
     */
    public static function isLoggedIn(): bool {
        self::init();
        return isset($_SESSION['id_usuario']) && $_SESSION['id_usuario'] > 0;
    }

    /**
     * Require login — redirect to index if not logged in.
     */
    public static function requireLogin(): void {
        if (!self::isLoggedIn()) {
            header('Location: index.php');
            exit;
        }
    }

    /**
     * Require login for API — return JSON error if not logged in.
     */
    public static function requireLoginAPI(): void {
        if (!self::isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['erro' => 'Não autenticado.']);
            exit;
        }
    }

    /**
     * Get current user ID from session.
     */
    public static function getCurrentUserId(): int {
        self::init();
        return (int) ($_SESSION['id_usuario'] ?? 0);
    }

    /**
     * Get current user data from session.
     */
    public static function getCurrentUser(): array {
        self::init();
        return [
            'id'            => (int) ($_SESSION['id_usuario'] ?? 0),
            'usuario'       => $_SESSION['usuario'] ?? '',
            'nome_exibicao' => $_SESSION['nome_exibicao'] ?? '',
            'email'         => $_SESSION['email'] ?? '',
            'avatar'        => $_SESSION['avatar'] ?? 'default_avatar.png',
            'verificado'    => (int) ($_SESSION['verificado'] ?? 0)
        ];
    }

    /**
     * Attempt login with username and password.
     * Returns true on success, false on failure.
     */
    public static function login(string $usuario, string $senha): bool {
        self::init();
        $db = Database::getInstance();

        $user = $db->fetchOne(
            "SELECT id, usuario, nome_exibicao, email, senha, avatar, verificado
             FROM usuarios WHERE usuario = ? LIMIT 1",
            [$usuario]
        );

        if (!$user || !password_verify($senha, $user['senha'])) {
            return false;
        }

        // Set session data
        $_SESSION['id_usuario']   = $user['id'];
        $_SESSION['usuario']      = $user['usuario'];
        $_SESSION['nome_exibicao'] = $user['nome_exibicao'] ?? $user['usuario'];
        $_SESSION['email']        = $user['email'];
        $_SESSION['avatar']       = $user['avatar'] ?? 'default_avatar.png';
        $_SESSION['verificado']   = $user['verificado'] ?? 0;

        // Update last access
        $db->query("UPDATE usuarios SET ultimo_acesso = NOW() WHERE id = ?", [$user['id']]);

        // Regenerate session ID for security
        session_regenerate_id(true);

        return true;
    }

    /**
     * Logout — destroy session.
     */
    public static function logout(): void {
        self::init();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $p['path'], $p['domain'], $p['secure'], $p['httponly']
            );
        }
        session_destroy();
    }

    /**
     * Refresh session data from database (after profile update).
     */
    public static function refreshSession(): void {
        self::init();
        $db = Database::getInstance();
        $userId = self::getCurrentUserId();
        if ($userId <= 0) return;

        $user = $db->fetchOne(
            "SELECT usuario, nome_exibicao, email, avatar, verificado
             FROM usuarios WHERE id = ? LIMIT 1",
            [$userId]
        );

        if ($user) {
            $_SESSION['usuario']       = $user['usuario'];
            $_SESSION['nome_exibicao'] = $user['nome_exibicao'] ?? $user['usuario'];
            $_SESSION['email']         = $user['email'];
            $_SESSION['avatar']        = $user['avatar'] ?? 'default_avatar.png';
            $_SESSION['verificado']    = $user['verificado'] ?? 0;
        }
    }

    // ─── CSRF Protection ──────────────────────────────────────

    /**
     * Generate CSRF token (stored in session).
     */
    public static function generateCsrfToken(): string {
        self::init();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Validate CSRF token.
     */
    public static function validateCsrfToken(?string $token): bool {
        self::init();
        if (empty($token) || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Require valid CSRF for API endpoints.
     */
    public static function requireCsrf(): void {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? $_POST['csrf_token']
            ?? null;

        if (!self::validateCsrfToken($token)) {
            http_response_code(403);
            echo json_encode(['erro' => 'Token CSRF inválido.']);
            exit;
        }
    }

    // ─── Rate Limiting ────────────────────────────────────────

    /**
     * Simple session-based rate limiting.
     * @param string $action Action identifier (e.g., 'post', 'comment')
     * @param int $maxRequests Maximum requests allowed
     * @param int $windowSeconds Time window in seconds
     */
    public static function rateLimit(string $action, int $maxRequests = 10, int $windowSeconds = 60): void {
        self::init();
        $key = "rate_limit_{$action}";
        $now = time();

        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = [];
        }

        // Remove old entries outside the window
        $_SESSION[$key] = array_filter(
            $_SESSION[$key],
            fn($ts) => $ts > ($now - $windowSeconds)
        );

        if (count($_SESSION[$key]) >= $maxRequests) {
            http_response_code(429);
            echo json_encode(['erro' => 'Muitas requisições. Aguarde um momento.']);
            exit;
        }

        $_SESSION[$key][] = $now;
    }
}
