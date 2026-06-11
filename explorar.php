<?php
/**
 * CodeConnect — Explorar (Search & Trending)
 */
$pageTitle = 'Explorar — CodeConnect';
$activePage = 'explorar';
$pageScripts = ['feed.js', 'search.js'];
require_once __DIR__ . '/views/partials/header.php';
Auth::requireLogin();
?>

<div class="app-layout">
    <?php require_once __DIR__ . '/views/partials/sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <div class="page-header-info">
                <h2>Explorar</h2>
            </div>
        </div>

        <!-- Search Bar -->
        <div style="padding: 16px 20px; border-bottom: 1px solid var(--border);">
            <div class="search-bar">
                <span class="search-icon">🔍</span>
                <input type="text" id="searchInput" placeholder="Buscar posts, pessoas ou #hashtags"
                       autofocus>
            </div>
        </div>

        <!-- Search Tabs -->
        <div class="tabs">
            <button class="tab search-tab active" data-type="posts">Posts</button>
            <button class="tab search-tab" data-type="usuarios">Usuários</button>
            <button class="tab search-tab" data-type="hashtags">Hashtags</button>
        </div>

        <!-- Results -->
        <div id="searchResults"></div>
        <div class="scroll-sentinel" id="searchScrollSentinel"></div>
    </main>

    <?php require_once __DIR__ . '/views/partials/right_sidebar.php'; ?>
</div>

<?php require_once __DIR__ . '/views/partials/footer.php'; ?>
