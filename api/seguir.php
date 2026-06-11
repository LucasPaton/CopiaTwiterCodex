<?php
/**
 * API: Seguir — Toggle follow/unfollow
 * POST → Follow/Unfollow
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/User.php';

Auth::requireLoginAPI();
Auth::requireCsrf();

$userId = Auth::getCurrentUserId();
$targetId = (int) ($_POST['id_usuario'] ?? 0);

if ($targetId <= 0 || $targetId === $userId) {
    http_response_code(400);
    echo json_encode(['erro' => 'ID de usuário inválido.']);
    exit;
}

$result = User::toggleFollow($userId, $targetId);
echo json_encode(['success' => true] + $result);
