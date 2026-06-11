<?php
/**
 * CodeConnect — Post Expandido
 */
require_once __DIR__ . '/includes/Auth.php';
require_once __DIR__ . '/includes/Post.php';
require_once __DIR__ . '/includes/Comment.php';

$activePage = '';
$pageScripts = ['feed.js'];

$postId = (int) ($_GET['id'] ?? 0);
if ($postId <= 0) {
    header('Location: home.php');
    exit;
}

require_once __DIR__ . '/views/partials/header.php';
Auth::requireLogin();

$post = Post::getById($postId, $currentUser['id']);
if ($post && $post['tipo'] === 'repost' && $post['conteudo'] === '🔁' && $post['id_post_original']) {
    header('Location: post.php?id=' . $post['id_post_original']);
    exit;
}
if (!$post) {
    echo '<div class="app-layout">';
    require_once __DIR__ . '/views/partials/sidebar.php';
    echo '<main class="main-content"><div class="empty-state"><div class="empty-state-icon">📄</div><h3>Post não encontrado</h3><p>Este post pode ter sido excluído.</p></div></main></div>';
    require_once __DIR__ . '/views/partials/footer.php';
    exit;
}

$comments = Comment::getByPost($postId, 1);
$pageTitle = ($post['nome_exibicao'] ?? $post['usuario']) . ': "' . mb_substr($post['conteudo'], 0, 50) . '..." — CodeConnect';

$avatar = $post['avatar'] ?? 'default_avatar.png';
$avatarSrc = file_exists(__DIR__ . '/uploads/' . $avatar) ? 'uploads/' . $avatar : 'assets/img/default_avatar.png';
$myAvatar = $currentUser['avatar'] ?? 'default_avatar.png';
$myAvatarSrc = file_exists(__DIR__ . '/uploads/' . $myAvatar) ? 'uploads/' . $myAvatar : 'assets/img/default_avatar.png';
?>

<div class="app-layout">
    <?php require_once __DIR__ . '/views/partials/sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <button class="back-btn" onclick="history.back()">←</button>
            <div class="page-header-info">
                <h2>Post</h2>
            </div>
        </div>

        <!-- Main Post (expanded) -->
        <div style="padding: 20px; border-bottom: 1px solid var(--border);">
            <div class="flex gap-12" style="margin-bottom: 16px;">
                <img src="<?= $avatarSrc ?>" onerror="this.src='assets/img/default_avatar.png'"
                     class="post-avatar" onclick="window.location='perfil.php?usuario=<?= htmlspecialchars($post['usuario']) ?>'" style="cursor:pointer">
                <div>
                    <div class="post-author-line">
                        <a href="perfil.php?usuario=<?= htmlspecialchars($post['usuario']) ?>" class="post-author">
                            <?= htmlspecialchars($post['nome_exibicao'] ?? $post['usuario']) ?>
                        </a>
                        <?php if ($post['verificado']): ?>
                            <span class="verified-badge">✓</span>
                        <?php endif; ?>
                    </div>
                    <div class="post-username">@<?= htmlspecialchars($post['usuario']) ?></div>
                </div>
            </div>

            <div class="post-content" style="font-size: 20px; line-height: 1.6;" id="expandedPostContent">
            </div>

            <?php if ($post['imagem_url']): ?>
                <div class="post-image" style="margin-top: 16px;" onclick="openLightbox('uploads/<?= htmlspecialchars($post['imagem_url']) ?>')">
                    <img src="uploads/<?= htmlspecialchars($post['imagem_url']) ?>" alt="Imagem do post" loading="lazy">
                </div>
            <?php endif; ?>

            <!-- Repost original -->
            <?php if ($post['tipo'] === 'repost' && isset($post['post_original']) && $post['post_original']): ?>
                <?php $op = $post['post_original']; ?>
                <div class="post-quote" style="margin-top: 16px;" onclick="window.location='post.php?id=<?= $op['id_post'] ?>'">
                    <div class="flex items-center gap-8">
                        <img src="<?= file_exists(__DIR__ . '/uploads/' . ($op['avatar'] ?? '')) ? 'uploads/' . $op['avatar'] : 'assets/img/default_avatar.png' ?>"
                             class="avatar-xs" onerror="this.src='assets/img/default_avatar.png'">
                        <span class="post-author text-sm"><?= htmlspecialchars($op['nome_exibicao'] ?? $op['usuario']) ?></span>
                        <span class="post-username text-sm">@<?= htmlspecialchars($op['usuario']) ?></span>
                    </div>
                    <div class="post-content" style="margin-top:8px"><?= htmlspecialchars($op['conteudo']) ?></div>
                </div>
            <?php endif; ?>

            <div class="text-muted text-sm" style="margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--border);">
                <?= date('H:i · d M Y', strtotime($post['data_criacao'])) ?>
            </div>

            <!-- Stats bar -->
            <div style="display: flex; gap: 20px; padding: 16px 0; border-top: 1px solid var(--border); border-bottom: 1px solid var(--border); margin-top: 12px;">
                <span><strong><?= $post['qtd_reposts'] ?></strong> <span class="text-muted">Reposts</span></span>
                <span><strong><?= $post['qtd_curtidas'] ?></strong> <span class="text-muted">Curtidas</span></span>
                <span><strong><?= $post['qtd_comentarios'] ?></strong> <span class="text-muted">Comentários</span></span>
            </div>

            <!-- Actions -->
            <div class="post-actions" style="padding: 12px 0; border-bottom: 1px solid var(--border); max-width: none; justify-content: space-around;" data-post-id="<?= $post['id_post'] ?>">
                <button class="post-action-btn comment" onclick="document.getElementById('replyInput').focus()">
                    <span class="action-icon"><i class="bi bi-chat"></i></span>
                </button>
                <div class="repost-container">
                    <button class="post-action-btn repost <?= $post['repostou'] ? 'active' : '' ?>" onclick="PostActions.repost(this, <?= $post['id_post'] ?>)">
                        <span class="action-icon"><i class="bi bi-repeat"></i></span>
                    </button>
                </div>
                <button class="post-action-btn like <?= $post['curtiu'] ? 'active' : '' ?>" onclick="PostActions.like(this, <?= $post['id_post'] ?>)">
                    <span class="action-icon"><i class="bi <?= $post['curtiu'] ? 'bi-heart-fill text-danger' : 'bi-heart' ?>"></i></span>
                    <span class="action-count"></span>
                </button>
                <button class="post-action-btn bookmark <?= $post['salvou'] ? 'active' : '' ?>" onclick="PostActions.bookmark(this, <?= $post['id_post'] ?>)">
                    <span class="action-icon"><i class="bi <?= $post['salvou'] ? 'bi-bookmark-fill text-primary' : 'bi-bookmark' ?>"></i></span>
                </button>
                <button class="post-action-btn share" onclick="PostActions.share(<?= $post['id_post'] ?>)">
                    <span class="action-icon"><i class="bi bi-box-arrow-up"></i></span>
                </button>
            </div>
        </div>

        <!-- Reply Box -->
        <div class="composer" style="border-bottom: 1px solid var(--border);">
            <img src="<?= $myAvatarSrc ?>" onerror="this.src='assets/img/default_avatar.png'" class="composer-avatar">
            <div class="composer-body">
                <input type="text" class="form-input" id="replyInput" placeholder="Escreva uma resposta..."
                       maxlength="500" style="border-radius: var(--radius-full);">
            </div>
            <button class="btn btn-primary btn-sm" id="replyBtn" onclick="submitReply()">Responder</button>
        </div>

        <!-- Comments -->
        <div id="commentsContainer">
            <?php if (empty($comments)): ?>
                <div class="empty-state" style="padding: 40px 20px;">
                    <p class="text-muted">Nenhum comentário ainda. Seja o primeiro!</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php require_once __DIR__ . '/views/partials/right_sidebar.php'; ?>
</div>

<script>
// Format post content
document.addEventListener('DOMContentLoaded', () => {
    const contentEl = document.getElementById('expandedPostContent');
    if (contentEl) {
        contentEl.innerHTML = formatContent(<?= json_encode($post['conteudo']) ?>);
    }

    // Render comments
    const container = document.getElementById('commentsContainer');
    const comments = <?= json_encode($comments) ?>;
    if (comments && comments.length > 0 && container) {
        container.innerHTML = '';
        comments.forEach(c => {
            container.insertAdjacentHTML('beforeend', PostActions.renderComment(c));
        });
    }
});

async function submitReply() {
    const input = document.getElementById('replyInput');
    if (!input || input.value.trim() === '') return;

    const data = await API.post('api/comentario.php', {
        id_post: <?= $post['id_post'] ?>,
        conteudo: input.value.trim()
    });

    if (data.success) {
        input.value = '';
        Toast.success('Resposta enviada!');
        // Add comment
        const container = document.getElementById('commentsContainer');
        const empty = container.querySelector('.empty-state');
        if (empty) empty.remove();
        container.insertAdjacentHTML('beforeend', PostActions.renderComment(data.comentario));
    } else {
        Toast.error(data.erro || 'Erro ao responder.');
    }
}
</script>

<?php require_once __DIR__ . '/views/partials/footer.php'; ?>
