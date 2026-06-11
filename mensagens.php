<?php
/**
 * CodeConnect — Mensagens (Direct Messages)
 */
$pageTitle = 'Mensagens — CodeConnect';
$activePage = 'mensagens';
$pageScripts = ['messages.js'];
require_once __DIR__ . '/views/partials/header.php';
Auth::requireLogin();
?>

<div class="app-layout">
    <?php require_once __DIR__ . '/views/partials/sidebar.php'; ?>

    <main class="main-content" style="max-width: none; border-right: none;">
        <div class="messages-layout">
            <!-- Conversations List -->
            <div class="conversations-list">
                <div class="page-header" style="position:sticky; top:0; z-index:10">
                    <div class="page-header-info" style="flex:1">
                        <h2>Mensagens</h2>
                    </div>
                </div>

                <!-- Search for new conversation -->
                <div style="padding: 12px 16px; border-bottom: 1px solid var(--border); position: relative;">
                    <div class="search-bar">
                        <span class="search-icon">🔍</span>
                        <input type="text" id="dmSearchInput" placeholder="Buscar pessoa...">
                    </div>
                    <div class="sidebar-card hidden" id="dmSearchResults"
                         style="position:absolute; top:100%; left:0; right:0; z-index:100; margin:0; border-radius:0 0 var(--radius-lg) var(--radius-lg);">
                    </div>
                </div>

                <div id="conversationsList">
                    <div class="spinner"></div>
                </div>
            </div>

            <!-- Chat Area -->
            <div class="chat-area hidden" id="chatArea">
                <div class="chat-header" id="chatHeader">
                    <p class="text-muted">Selecione uma conversa</p>
                </div>
                <div class="chat-messages" id="chatMessages">
                    <div class="empty-state">
                        <div class="empty-state-icon">💬</div>
                        <h3>Selecione uma conversa</h3>
                        <p>Ou busque alguém para iniciar uma nova.</p>
                    </div>
                </div>
                <div class="chat-input-area">
                    <input type="text" class="chat-input" id="chatInput"
                           placeholder="Escreva uma mensagem..." maxlength="1000">
                    <button class="btn btn-primary" id="chatSendBtn">Enviar</button>
                </div>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/views/partials/footer.php'; ?>
