<?php
/**
 * API: Mensagens — Direct messages
 * GET → List conversations OR messages with a user
 * POST → Send message
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/Database.php';

Auth::requireLoginAPI();

$userId = Auth::getCurrentUserId();
$method = $_SERVER['REQUEST_METHOD'];
$db = Database::getInstance();

switch ($method) {
    case 'GET':
        if (isset($_GET['usuario'])) {
            // Get messages with specific user
            $targetId = (int) $_GET['usuario'];
            $page = max(1, (int) ($_GET['page'] ?? 1));
            $limit = 50;
            $offset = ($page - 1) * $limit;

            $messages = $db->fetchAll(
                "SELECT m.*, u.usuario, u.nome_exibicao, u.avatar
                 FROM mensagens m
                 JOIN usuarios u ON u.id = m.id_remetente
                 WHERE (m.id_remetente = ? AND m.id_destinatario = ?)
                    OR (m.id_remetente = ? AND m.id_destinatario = ?)
                 ORDER BY m.data_envio ASC
                 LIMIT ? OFFSET ?",
                [$userId, $targetId, $targetId, $userId, $limit, $offset]
            );

            // Mark messages from target as read
            $db->query(
                "UPDATE mensagens SET lida = 1
                 WHERE id_remetente = ? AND id_destinatario = ? AND lida = 0",
                [$targetId, $userId]
            );

            echo json_encode(['success' => true, 'mensagens' => $messages]);
        } else {
            // List conversations
            $conversations = $db->fetchAll(
                "SELECT
                    CASE WHEN m.id_remetente = ? THEN m.id_destinatario ELSE m.id_remetente END AS contact_id,
                    u.usuario, u.nome_exibicao, u.avatar, u.verificado,
                    m.conteudo AS ultima_mensagem,
                    m.data_envio AS ultima_data,
                    m.id_remetente,
                    (SELECT COUNT(*) FROM mensagens m2
                     WHERE m2.id_remetente = CASE WHEN m.id_remetente = ? THEN m.id_destinatario ELSE m.id_remetente END
                       AND m2.id_destinatario = ? AND m2.lida = 0) AS nao_lidas
                 FROM mensagens m
                 JOIN usuarios u ON u.id = CASE WHEN m.id_remetente = ? THEN m.id_destinatario ELSE m.id_remetente END
                 WHERE m.id = (
                     SELECT MAX(m3.id) FROM mensagens m3
                     WHERE (m3.id_remetente = ? AND m3.id_destinatario = CASE WHEN m.id_remetente = ? THEN m.id_destinatario ELSE m.id_remetente END)
                        OR (m3.id_destinatario = ? AND m3.id_remetente = CASE WHEN m.id_remetente = ? THEN m.id_destinatario ELSE m.id_remetente END)
                 )
                 GROUP BY contact_id
                 ORDER BY m.data_envio DESC",
                [$userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId]
            );

            // Count total unread
            $totalUnread = (int) $db->fetchColumn(
                "SELECT COUNT(*) FROM mensagens WHERE id_destinatario = ? AND lida = 0",
                [$userId]
            );

            echo json_encode([
                'success' => true,
                'conversas' => $conversations,
                'total_nao_lidas' => $totalUnread
            ]);
        }
        break;

    case 'POST':
        Auth::requireCsrf();
        Auth::rateLimit('message', 30, 60);

        $targetId = (int) ($_POST['id_destinatario'] ?? 0);
        $conteudo = trim($_POST['conteudo'] ?? '');

        if ($targetId <= 0 || $targetId === $userId) {
            http_response_code(400);
            echo json_encode(['erro' => 'Destinatário inválido.']);
            exit;
        }

        if (mb_strlen($conteudo) === 0 || mb_strlen($conteudo) > 1000) {
            http_response_code(400);
            echo json_encode(['erro' => 'Mensagem deve ter entre 1 e 1000 caracteres.']);
            exit;
        }

        // Check target user exists
        $target = $db->fetchOne("SELECT id FROM usuarios WHERE id = ?", [$targetId]);
        if (!$target) {
            http_response_code(404);
            echo json_encode(['erro' => 'Usuário não encontrado.']);
            exit;
        }

        $msgId = $db->insert(
            "INSERT INTO mensagens (id_remetente, id_destinatario, conteudo) VALUES (?, ?, ?)",
            [$userId, $targetId, $conteudo]
        );

        $message = $db->fetchOne(
            "SELECT m.*, u.usuario, u.nome_exibicao, u.avatar
             FROM mensagens m
             JOIN usuarios u ON u.id = m.id_remetente
             WHERE m.id = ?",
            [$msgId]
        );

        echo json_encode(['success' => true, 'mensagem' => $message]);
        break;

    default:
        http_response_code(405);
        echo json_encode(['erro' => 'Método não permitido.']);
}
