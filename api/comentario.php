<?php
/**
 * API: Comentário — CRUD for comments
 * POST → Add comment
 * DELETE → Delete comment
 * GET ?id_post=X&page=1 → List comments
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/Comment.php';

Auth::requireLoginAPI();

$userId = Auth::getCurrentUserId();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $postId = (int) ($_GET['id_post'] ?? 0);
        $page = max(1, (int) ($_GET['page'] ?? 1));

        if ($postId <= 0) {
            http_response_code(400);
            echo json_encode(['erro' => 'ID do post inválido.']);
            exit;
        }

        $comments = Comment::getByPost($postId, $page);
        echo json_encode([
            'success' => true,
            'comentarios' => $comments,
            'page' => $page,
            'has_more' => count($comments) === 20
        ]);
        break;

    case 'POST':
        Auth::requireCsrf();
        Auth::rateLimit('comment', 20, 60);

        $postId = (int) ($_POST['id_post'] ?? 0);
        $conteudo = trim($_POST['conteudo'] ?? '');

        if ($postId <= 0) {
            http_response_code(400);
            echo json_encode(['erro' => 'ID do post inválido.']);
            exit;
        }

        $result = Comment::create($postId, $userId, $conteudo);
        if ($result['success']) {
            echo json_encode($result);
        } else {
            http_response_code(400);
            echo json_encode($result);
        }
        break;

    case 'DELETE':
        parse_str(file_get_contents('php://input'), $input);
        $csrfToken = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

        if (!Auth::validateCsrfToken($csrfToken)) {
            http_response_code(403);
            echo json_encode(['erro' => 'Token CSRF inválido.']);
            exit;
        }

        $commentId = (int) ($input['id_comentario'] ?? 0);
        if (Comment::delete($commentId, $userId)) {
            echo json_encode(['success' => true]);
        } else {
            http_response_code(403);
            echo json_encode(['erro' => 'Não foi possível excluir o comentário.']);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['erro' => 'Método não permitido.']);
}
