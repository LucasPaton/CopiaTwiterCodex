<?php
/**
 * API: Bookmark — Toggle saved posts
 * POST → Save/Unsave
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

$result = Post::toggleBookmark($userId, $postId);
echo json_encode(['success' => true] + $result);
