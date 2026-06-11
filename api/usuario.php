<?php
/**
 * API: Usuario — User operations
 * GET ?check=username&value=X → Check availability
 * GET ?id=X → Get profile
 * GET ?seguidores=X&page=1 → Followers list
 * GET ?seguindo=X&page=1 → Following list
 * GET ?sugestoes=1 → Suggestions
 * POST ?action=update_profile → Update profile
 * POST ?action=upload_avatar → Upload avatar
 * POST ?action=upload_banner → Upload banner
 * POST ?action=change_password → Change password
 * POST ?action=change_email → Change email
 * POST ?action=toggle_private → Toggle private
 * POST ?action=delete_account → Delete account
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/User.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Username check doesn't require login
    if (isset($_GET['check']) && $_GET['check'] === 'username') {
        $value = trim($_GET['value'] ?? '');
        $available = User::isUsernameAvailable($value);
        echo json_encode(['success' => true, 'disponivel' => $available]);
        exit;
    }

    Auth::requireLoginAPI();
    $userId = Auth::getCurrentUserId();

    if (isset($_GET['id'])) {
        $targetId = (int) $_GET['id'];
        $user = User::getById($targetId);
        if (!$user) {
            http_response_code(404);
            echo json_encode(['erro' => 'Usuário não encontrado.']);
            exit;
        }
        $user['seguindo'] = User::isFollowing($userId, $targetId);
        $user['stats'] = User::getStats($targetId);
        echo json_encode(['success' => true, 'usuario' => $user]);
    } elseif (isset($_GET['seguidores'])) {
        $targetId = (int) $_GET['seguidores'];
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $followers = User::getFollowers($targetId, $page);
        foreach ($followers as &$f) {
            $f['seguindo'] = User::isFollowing($userId, $f['id']);
        }
        echo json_encode(['success' => true, 'usuarios' => $followers, 'has_more' => count($followers) === 20]);
    } elseif (isset($_GET['seguindo'])) {
        $targetId = (int) $_GET['seguindo'];
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $following = User::getFollowing($targetId, $page);
        foreach ($following as &$f) {
            $f['seguindo'] = User::isFollowing($userId, $f['id']);
        }
        echo json_encode(['success' => true, 'usuarios' => $following, 'has_more' => count($following) === 20]);
    } elseif (isset($_GET['sugestoes'])) {
        $limit = min(10, max(1, (int) ($_GET['limit'] ?? 6)));
        $suggestions = User::getSuggestions($userId, $limit);
        echo json_encode(['success' => true, 'sugestoes' => $suggestions]);
    } elseif (isset($_GET['stats'])) {
        $targetId = (int) $_GET['stats'];
        $stats = User::getStats($targetId);
        echo json_encode(['success' => true, 'stats' => $stats]);
    } else {
        // Return current user data
        $user = User::getById($userId);
        $user['stats'] = User::getStats($userId);
        echo json_encode(['success' => true, 'usuario' => $user]);
    }

} elseif ($method === 'POST') {
    Auth::requireLoginAPI();
    Auth::requireCsrf();
    $userId = Auth::getCurrentUserId();
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'update_profile':
            $data = [
                'nome_exibicao' => trim($_POST['nome_exibicao'] ?? ''),
                'bio'           => trim($_POST['bio'] ?? ''),
                'website'       => trim($_POST['website'] ?? ''),
                'localizacao'   => trim($_POST['localizacao'] ?? '')
            ];
            User::updateProfile($userId, $data);
            Auth::refreshSession();
            echo json_encode(['success' => true]);
            break;

        case 'upload_avatar':
            if (!isset($_FILES['avatar'])) {
                http_response_code(400);
                echo json_encode(['erro' => 'Nenhum arquivo enviado.']);
                exit;
            }
            $filename = User::uploadAvatar($userId, $_FILES['avatar']);
            if ($filename) {
                Auth::refreshSession();
                echo json_encode(['success' => true, 'avatar' => $filename]);
            } else {
                http_response_code(400);
                echo json_encode(['erro' => 'Falha no upload. Verifique formato e tamanho (máx 5MB).']);
            }
            break;

        case 'upload_banner':
            if (!isset($_FILES['banner'])) {
                http_response_code(400);
                echo json_encode(['erro' => 'Nenhum arquivo enviado.']);
                exit;
            }
            $filename = User::uploadBanner($userId, $_FILES['banner']);
            if ($filename) {
                echo json_encode(['success' => true, 'banner' => $filename]);
            } else {
                http_response_code(400);
                echo json_encode(['erro' => 'Falha no upload. Verifique formato e tamanho (máx 5MB).']);
            }
            break;

        case 'change_password':
            $result = User::changePassword(
                $userId,
                $_POST['senha_atual'] ?? '',
                $_POST['nova_senha'] ?? ''
            );
            if ($result['success']) {
                echo json_encode($result);
            } else {
                http_response_code(400);
                echo json_encode($result);
            }
            break;

        case 'change_email':
            $result = User::changeEmail($userId, $_POST['novo_email'] ?? '');
            if ($result['success']) {
                Auth::refreshSession();
                echo json_encode($result);
            } else {
                http_response_code(400);
                echo json_encode($result);
            }
            break;

        case 'toggle_private':
            $result = User::togglePrivate($userId);
            echo json_encode(['success' => true] + $result);
            break;

        case 'delete_account':
            $result = User::deleteAccount($userId, $_POST['senha'] ?? '');
            if ($result['success']) {
                Auth::logout();
                echo json_encode($result);
            } else {
                http_response_code(400);
                echo json_encode($result);
            }
            break;

        default:
            http_response_code(400);
            echo json_encode(['erro' => 'Ação inválida.']);
    }
} else {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido.']);
}
