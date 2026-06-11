<?php
/**
 * API: Post — Create / Delete posts
 * POST → Create post
 * DELETE → Delete post
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/Post.php';

Auth::requireLoginAPI();

$method = $_SERVER['REQUEST_METHOD'];
$userId = Auth::getCurrentUserId();

switch ($method) {
    case 'POST':
        Auth::requireCsrf();
        Auth::rateLimit('post', 10, 60);

        $conteudo = trim($_POST['conteudo'] ?? '');
        $tipo = $_POST['tipo'] ?? 'post';
        $idOriginal = isset($_POST['id_post_original']) ? (int) $_POST['id_post_original'] : null;
        $imagem = $_FILES['imagem'] ?? null;

        $result = Post::create($userId, $conteudo, $imagem, $tipo, $idOriginal);

        if ($result['success']) {
            $post = Post::getById($result['id_post'], $userId);
            echo json_encode(['success' => true, 'post' => $post]);
        } else {
            http_response_code(400);
            echo json_encode($result);
        }
        break;

    case 'DELETE':
        // Read from input stream for DELETE
        parse_str(file_get_contents('php://input'), $input);
        $csrfToken = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

        if (!Auth::validateCsrfToken($csrfToken)) {
            http_response_code(403);
            echo json_encode(['erro' => 'Token CSRF inválido.']);
            exit;
        }

        $postId = (int) ($input['id_post'] ?? 0);
        if ($postId <= 0) {
            http_response_code(400);
            echo json_encode(['erro' => 'ID do post inválido.']);
            exit;
        }

        if (Post::delete($postId, $userId)) {
            echo json_encode(['success' => true]);
        } else {
            http_response_code(403);
            echo json_encode(['erro' => 'Não foi possível excluir o post.']);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['erro' => 'Método não permitido.']);
}
