<?php
/**
 * API: Buscar — Unified search (posts, users, hashtags)
 * GET ?q=term&type=posts|usuarios|hashtags&page=1
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/Post.php';
require_once __DIR__ . '/../includes/User.php';

Auth::requireLoginAPI();

$userId = Auth::getCurrentUserId();
$query = trim($_GET['q'] ?? '');
$type = $_GET['type'] ?? 'posts';
$page = max(1, (int) ($_GET['page'] ?? 1));

if (mb_strlen($query) < 1) {
    echo json_encode(['success' => true, 'results' => [], 'type' => $type]);
    exit;
}

$results = [];

switch ($type) {
    case 'usuarios':
        $results = User::search($query, $page);
        // Add follow status
        foreach ($results as &$user) {
            $user['seguindo'] = User::isFollowing($userId, $user['id']);
        }
        break;

    case 'hashtags':
        $results = Post::searchHashtags($query);
        break;

    case 'posts':
    default:
        // Check if searching by hashtag
        if (str_starts_with($query, '#')) {
            $hashtag = ltrim($query, '#');
            $results = Post::getByHashtag($hashtag, $userId, $page);
        } else {
            $results = Post::search($query, $userId, $page);
        }
        break;
}

echo json_encode([
    'success' => true,
    'results' => $results,
    'type' => $type,
    'page' => $page,
    'has_more' => count($results) === 20
]);
