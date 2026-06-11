<?php
/**
 * CodeConnect — Salvos (Bookmarks)
 */
$pageTitle = 'Salvos — CodeConnect';
$activePage = 'salvos';
$pageScripts = ['feed.js'];
require_once __DIR__ . '/views/partials/header.php';
Auth::requireLogin();

require_once __DIR__ . '/includes/Post.php';
$bookmarks = Post::getBookmarks($currentUser['id'], 1);
?>

<div class="app-layout">
    <?php require_once __DIR__ . '/views/partials/sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <button class="back-btn" onclick="history.back()">←</button>
            <div class="page-header-info">
                <h2>Salvos</h2>
                <span class="subtitle">@<?= htmlspecialchars($currentUser['usuario']) ?></span>
            </div>
        </div>

        <div id="bookmarkPosts">
            <?php if (empty($bookmarks)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">🔖</div>
                    <h3>Nenhum post salvo</h3>
                    <p>Salve posts para encontrá-los facilmente aqui.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php require_once __DIR__ . '/views/partials/right_sidebar.php'; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('bookmarkPosts');
    const posts = <?= json_encode($bookmarks) ?>;
    if (posts && posts.length > 0 && container) {
        container.innerHTML = '';
        posts.forEach(post => {
            container.insertAdjacentHTML('beforeend', PostRenderer.render(post));
        });
    }
});
</script>

<?php require_once __DIR__ . '/views/partials/footer.php'; ?>
