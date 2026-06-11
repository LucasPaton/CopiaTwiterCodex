<?php
/**
 * CodeConnect — Notificações
 */
$pageTitle = 'Notificações — CodeConnect';
$activePage = 'notificacoes';
$pageScripts = ['notifications.js'];
require_once __DIR__ . '/views/partials/header.php';
Auth::requireLogin();
?>

<div class="app-layout">
    <?php require_once __DIR__ . '/views/partials/sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <div class="page-header-info" style="flex:1">
                <h2>Notificações</h2>
            </div>
            <button class="btn btn-ghost btn-sm" id="markAllReadBtn">Marcar todas como lidas</button>
        </div>

        <div id="notificationsList"></div>
        <div class="scroll-sentinel" id="notifScrollSentinel"></div>
    </main>

    <?php require_once __DIR__ . '/views/partials/right_sidebar.php'; ?>
</div>

<?php require_once __DIR__ . '/views/partials/footer.php'; ?>
