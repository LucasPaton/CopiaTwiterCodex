<?php
/**
 * API: Trending — Top hashtags
 * GET → Top 10 hashtags from last 24h
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/Post.php';

Auth::requireLoginAPI();

$hours = (int) ($_GET['hours'] ?? 24);
$limit = min(20, max(1, (int) ($_GET['limit'] ?? 10)));

$trending = Post::getTrending($hours, $limit);

echo json_encode([
    'success' => true,
    'trending' => $trending
]);
