<?php
/**
 * API: Notificações — List, count, mark as read
 * GET → List notifications
 * GET ?count=1 → Unread count only
 * POST ?action=marcar_lida&id=X → Mark single
 * POST ?action=marcar_todas → Mark all
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/Notification.php';

Auth::requireLoginAPI();

$userId = Auth::getCurrentUserId();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (isset($_GET['count'])) {
        $count = Notification::getUnreadCount($userId);
        echo json_encode(['success' => true, 'count' => $count]);
    } else {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $notifications = Notification::getForUser($userId, $page);
        $unread = Notification::getUnreadCount($userId);
        echo json_encode([
            'success' => true,
            'notificacoes' => $notifications,
            'nao_lidas' => $unread,
            'page' => $page,
            'has_more' => count($notifications) === 20
        ]);
    }
} elseif ($method === 'POST') {
    Auth::requireCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'marcar_lida') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            Notification::markAsRead($id, $userId);
            echo json_encode(['success' => true]);
        } else {
            http_response_code(400);
            echo json_encode(['erro' => 'ID inválido.']);
        }
    } elseif ($action === 'marcar_todas') {
        Notification::markAllAsRead($userId);
        echo json_encode(['success' => true]);
    } else {
        http_response_code(400);
        echo json_encode(['erro' => 'Ação inválida.']);
    }
} else {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido.']);
}
