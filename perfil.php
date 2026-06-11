<?php
/**
 * CodeConnect — Perfil (User Profile)
 */
require_once __DIR__ . '/includes/Auth.php';
require_once __DIR__ . '/includes/User.php';
require_once __DIR__ . '/includes/Post.php';

$activePage = 'perfil';
$pageScripts = ['feed.js', 'profile.js'];

// Get target user
$targetUsername = $_GET['usuario'] ?? '';
if (empty($targetUsername)) {
    // If no username, show current user
    Auth::requireLogin();
    $targetUsername = $_SESSION['usuario'] ?? '';
}

require_once __DIR__ . '/views/partials/header.php';
Auth::requireLogin();

$targetUser = User::getByUsername($targetUsername);
if (!$targetUser) {
    echo '<div class="app-layout">';
    require_once __DIR__ . '/views/partials/sidebar.php';
    echo '<main class="main-content"><div class="empty-state"><div class="empty-state-icon">👤</div><h3>Usuário não encontrado</h3><p>O perfil que você procura não existe.</p></div></main></div>';
    require_once __DIR__ . '/views/partials/footer.php';
    exit;
}

$stats = User::getStats($targetUser['id']);
$isOwn = $currentUser && $currentUser['id'] === $targetUser['id'];
$isFollowing = !$isOwn && User::isFollowing($currentUser['id'], $targetUser['id']);

$pageTitle = ($targetUser['nome_exibicao'] ?? $targetUser['usuario']) . ' — CodeConnect';

// Avatar / Banner
$tAvatar = $targetUser['avatar'] ?? 'default_avatar.png';
$tAvatarSrc = file_exists(__DIR__ . '/uploads/' . $tAvatar) ? 'uploads/' . $tAvatar : 'assets/img/default_avatar.png';
$tBanner = $targetUser['banner_perfil'] ?? 'default_banner.jpg';
$tBannerSrc = file_exists(__DIR__ . '/uploads/' . $tBanner) ? 'uploads/' . $tBanner : '';
$bannerStyle = $tBannerSrc ? "background-image: url('{$tBannerSrc}')" : 'background: linear-gradient(135deg, #1a1f35, #0d1117)';

// Initial posts
$posts = Post::getUserPosts($targetUser['id'], $currentUser['id'], 1, 'posts');
?>

<div class="app-layout">
    <?php require_once __DIR__ . '/views/partials/sidebar.php'; ?>

    <main class="main-content" id="profileData" data-user-id="<?= $targetUser['id'] ?>">
        <!-- Page Header -->
        <div class="page-header">
            <button class="back-btn" onclick="history.back()">←</button>
            <div class="page-header-info">
                <h2><?= htmlspecialchars($targetUser['nome_exibicao'] ?? $targetUser['usuario']) ?></h2>
                <span class="subtitle"><?= $stats['posts'] ?> posts</span>
            </div>
        </div>

        <!-- Banner -->
        <div class="profile-banner" style="<?= $bannerStyle ?>"></div>

        <!-- Profile Header -->
        <div class="profile-header">
            <div class="profile-avatar-wrapper">
                <img src="<?= $tAvatarSrc ?>" onerror="this.src='assets/img/default_avatar.png'"
                     class="avatar-xl" id="avatarPreview" alt="Avatar">
            </div>

            <div class="profile-actions">
                <?php if ($isOwn): ?>
                    <button class="btn btn-outline" id="editProfileBtn">Editar perfil</button>
                <?php else: ?>
                    <button class="btn-follow btn <?= $isFollowing ? 'following' : '' ?>"
                            id="followBtn" data-unfollow-text="Deixar de seguir">
                        <span class="follow-text"><?= $isFollowing ? 'Seguindo' : 'Seguir' ?></span>
                    </button>
                    <a href="mensagens.php?usuario=<?= $targetUser['id'] ?>" class="btn btn-outline btn-icon" title="Mensagem">💬</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Profile Info -->
        <div class="profile-info">
            <div class="profile-name-line">
                <span class="profile-name"><?= htmlspecialchars($targetUser['nome_exibicao'] ?? $targetUser['usuario']) ?></span>
                <?php if ($targetUser['verificado']): ?>
                    <span class="verified-badge" title="Conta verificada">✓</span>
                <?php endif; ?>
            </div>
            <div class="profile-handle">@<?= htmlspecialchars($targetUser['usuario']) ?></div>

            <?php if ($targetUser['bio']): ?>
                <div class="profile-bio"><?= nl2br(htmlspecialchars($targetUser['bio'])) ?></div>
            <?php endif; ?>

            <div class="profile-details">
                <?php if ($targetUser['localizacao']): ?>
                    <span>📍 <?= htmlspecialchars($targetUser['localizacao']) ?></span>
                <?php endif; ?>
                <?php if ($targetUser['website']): ?>
                    <span>🔗 <a href="<?= htmlspecialchars($targetUser['website']) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($targetUser['website']) ?></a></span>
                <?php endif; ?>
                <span>📅 Entrou em <?= date('M Y', strtotime($targetUser['data_criacao'])) ?></span>
            </div>

            <div class="profile-stats">
                <a href="#" data-open-following>
                    <span class="stat-count" id="followingCount"><?= $stats['seguindo'] ?></span>
                    <span class="stat-label">Seguindo</span>
                </a>
                <a href="#" data-open-followers>
                    <span class="stat-count" id="followersCount"><?= $stats['seguidores'] ?></span>
                    <span class="stat-label">Seguidores</span>
                </a>
            </div>
        </div>

        <!-- Profile Tabs -->
        <div class="tabs">
            <button class="tab profile-tab active" data-tab="posts">Posts</button>
            <button class="tab profile-tab" data-tab="respostas">Respostas</button>
            <button class="tab profile-tab" data-tab="midia">Mídia</button>
            <?php if ($isOwn): ?>
                <button class="tab profile-tab" data-tab="salvos">Salvos</button>
            <?php endif; ?>
        </div>

        <!-- Posts Container -->
        <div id="profilePosts">
            <?php if (empty($posts)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📝</div>
                    <h3>Nenhum post ainda</h3>
                    <p><?= $isOwn ? 'Comece compartilhando algo!' : 'Este usuário ainda não postou.' ?></p>
                </div>
            <?php else: ?>
                <!-- Posts will be rendered by JS -->
            <?php endif; ?>
        </div>
        <div class="scroll-sentinel" id="scrollSentinel"></div>
    </main>

    <?php require_once __DIR__ . '/views/partials/right_sidebar.php'; ?>
</div>

<!-- Edit Profile Modal -->
<?php if ($isOwn): ?>
<div class="modal-overlay hidden" id="editProfileModal">
    <div class="modal">
        <div class="modal-header">
            <button class="modal-close" onclick="closeModal('editProfileModal')">✕</button>
            <h3>Editar perfil</h3>
            <button class="btn btn-primary btn-sm" id="saveProfileBtn">Salvar</button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label class="form-label">Avatar</label>
                <div class="flex items-center gap-16">
                    <img src="<?= $tAvatarSrc ?>" class="avatar-lg" id="editAvatarPreview">
                    <label class="btn btn-outline btn-sm" style="cursor:pointer">
                        Alterar foto
                        <input type="file" id="avatarUpload" accept="image/*" style="display:none">
                    </label>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Banner</label>
                <label class="btn btn-outline btn-sm" style="cursor:pointer">
                    Alterar banner
                    <input type="file" id="bannerUpload" accept="image/*" style="display:none">
                </label>
            </div>
            <div class="form-group">
                <label class="form-label">Nome de exibição</label>
                <input type="text" class="form-input" id="editNome" maxlength="100"
                       value="<?= htmlspecialchars($targetUser['nome_exibicao'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Bio</label>
                <textarea class="form-input" id="editBio" maxlength="160" rows="3"><?= htmlspecialchars($targetUser['bio'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Website</label>
                <input type="url" class="form-input" id="editWebsite"
                       value="<?= htmlspecialchars($targetUser['website'] ?? '') ?>" placeholder="https://">
            </div>
            <div class="form-group">
                <label class="form-label">Localização</label>
                <input type="text" class="form-input" id="editLocal" maxlength="100"
                       value="<?= htmlspecialchars($targetUser['localizacao'] ?? '') ?>">
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Followers/Following Modal -->
<div class="modal-overlay hidden" id="followersModal">
    <div class="modal">
        <div class="modal-header">
            <button class="modal-close" onclick="closeModal('followersModal')">✕</button>
            <h3 id="followersModalTitle">Seguidores</h3>
        </div>
        <div class="modal-body" style="padding:0">
            <div id="followersListContainer">
                <div class="spinner"></div>
            </div>
        </div>
    </div>
</div>

<script>
// Load initial posts via JS
document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('profilePosts');
    const posts = <?= json_encode($posts) ?>;
    if (posts && posts.length > 0 && container) {
        container.innerHTML = '';
        posts.forEach(post => {
            container.insertAdjacentHTML('beforeend', PostRenderer.render(post));
        });
    }
});
</script>

<?php require_once __DIR__ . '/views/partials/footer.php'; ?>
