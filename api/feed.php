<?php
/**
 * API: Feed — Get paginated feed
 * GET ?tipo=seguindo|voce&page=1
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/Post.php';

Auth::requireLoginAPI();

$userId = Auth::getCurrentUserId();
$tipo = $_GET['tipo'] ?? 'seguindo';
$page = max(1, (int) ($_GET['page'] ?? 1));

if ($tipo === 'voce') {
    $posts = Post::getFeedForYou($userId, $page);
} elseif ($tipo === 'usuario') {
    $targetUserId = (int) ($_GET['usuario'] ?? 0);
    $filter = $_GET['filter'] ?? 'posts';
    if ($targetUserId <= 0) {
        echo json_encode(['success' => false, 'erro' => 'ID de usuário inválido.']);
        exit;
    }
    $posts = Post::getUserPosts($targetUserId, $userId, $page, $filter);
} else {
    $posts = Post::getFeedFollowing($userId, $page);
}

echo json_encode([
    'success' => true,
    'posts' => $posts,
    'page' => $page,
    'has_more' => count($posts) === 20
]);
