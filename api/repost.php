<?php
/**
 * API: Repost — Toggle standard repost on a post
 * POST → Repost/Undo Repost
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/Post.php';

Auth::requireLoginAPI();
Auth::requireCsrf();

$userId = Auth::getCurrentUserId();
$postId = (int) ($_POST['id_post'] ?? 0);

if ($postId <= 0) {
    http_response_code(400);
    echo json_encode(['erro' => 'ID do post inválido.']);
    exit;
}

$result = Post::toggleRepost($userId, $postId);

if ($result['success']) {
    echo json_encode([
        'success' => true,
        'action' => $result['action'],
        'total' => $result['total']
    ]);
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'erro' => $result['erro']]);
}
