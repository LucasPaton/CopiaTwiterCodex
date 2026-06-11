<?php
/**
 * CodeConnect — Home (Main Feed)
 * 3-column layout: sidebar, feed, right sidebar
 */
$pageTitle = 'Home — CodeConnect';
$activePage = 'home';
$pageScripts = ['feed.js'];
require_once __DIR__ . '/views/partials/header.php';
Auth::requireLogin();

$avatar = $currentUser['avatar'] ?? 'default_avatar.png';
$avatarSrc = file_exists(__DIR__ . '/uploads/' . $avatar) ? 'uploads/' . $avatar : 'assets/img/default_avatar.png';
?>

<div class="app-layout">
    <?php require_once __DIR__ . '/views/partials/sidebar.php'; ?>

    <main class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <div class="page-header-info">
                <h2>Home</h2>
            </div>
        </div>

        <!-- Feed Tabs -->
        <div class="tabs">
            <button class="tab feed-tab active" data-tab="seguindo">Seguindo</button>
            <button class="tab feed-tab" data-tab="voce">Para você</button>
        </div>

        <!-- Post Composer -->
        <div class="composer">
            <img src="<?= $avatarSrc ?>" onerror="this.src='assets/img/default_avatar.png'" class="composer-avatar" alt="Seu avatar">
            <div class="composer-body">
                <textarea class="composer-textarea" id="composerText"
                          placeholder="O que está acontecendo?" maxlength="500"></textarea>

                <div class="composer-preview hidden" id="composerPreview"></div>

                <div class="composer-footer">
                    <div class="composer-tools">
                        <button class="composer-tool-btn" id="composerImageBtn" title="Adicionar imagem">
                            <i class="bi bi-image" style="font-size: 20px;"></i>
                        </button>
                        <input type="file" id="composerImageInput" accept="image/*" style="display:none">
                    </div>
                    <div class="composer-right">
                        <div class="char-counter" id="charCounter">
                            <svg width="30" height="30" viewBox="0 0 30 30">
                                <circle class="char-counter-circle" cx="15" cy="15" r="13"/>
                                <circle class="char-counter-progress" cx="15" cy="15" r="13"
                                        stroke-dasharray="81.68" stroke-dashoffset="81.68"/>
                            </svg>
                            <span class="char-counter-text"></span>
                        </div>
                        <button class="btn btn-primary btn-sm" id="composerPostBtn" disabled>
                            Postar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Feed Posts -->
        <div id="feedPosts"></div>

        <!-- Infinite scroll sentinel -->
        <div class="scroll-sentinel" id="scrollSentinel"></div>
    </main>

    <?php require_once __DIR__ . '/views/partials/right_sidebar.php'; ?>
</div>

<?php require_once __DIR__ . '/views/partials/footer.php'; ?>
