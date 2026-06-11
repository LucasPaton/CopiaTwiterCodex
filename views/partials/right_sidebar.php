<?php
/**
 * Partial: Right Sidebar — Search, trending, suggestions
 */
require_once __DIR__ . '/../../includes/Post.php';
require_once __DIR__ . '/../../includes/User.php';

$trending = Post::getTrending(24, 5);
$suggestions = User::getSuggestions($currentUser['id'] ?? 0, 3);
?>

<aside class="sidebar-right">
    <!-- Search Bar -->
    <div class="search-bar" style="margin-bottom:20px">
        <span class="search-icon"><i class="bi bi-search"></i></span>
        <input type="text" placeholder="Buscar no CodeConnect" id="globalSearch"
               onkeydown="if(event.key==='Enter') window.location='explorar.php?q='+encodeURIComponent(this.value)">
    </div>

    <!-- Trending Topics -->
    <div class="sidebar-card">
        <div class="sidebar-card-header">
            <i class="bi bi-fire" style="color: var(--danger); margin-right: 8px;"></i> Trending
        </div>
        <?php if (empty($trending)): ?>
            <div class="trending-item">
                <div class="text-muted text-sm">Nenhum trending no momento.</div>
            </div>
        <?php else: ?>
            <?php foreach ($trending as $i => $tag): ?>
                <div class="trending-item" onclick="window.location='explorar.php?hashtag=<?= urlencode($tag['nome']) ?>'">
                    <div class="trending-label"><?= $i + 1 ?> · Trending</div>
                    <div class="trending-name">#<?= htmlspecialchars($tag['nome']) ?></div>
                    <div class="trending-count"><?= $tag['contagem'] ?> posts</div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        <div class="sidebar-card-footer">
            <a href="explorar.php">Ver mais</a>
        </div>
    </div>

    <!-- Who to Follow -->
    <div class="sidebar-card">
        <div class="sidebar-card-header">
            <i class="bi bi-people-fill" style="color: var(--purple); margin-right: 8px;"></i> Quem seguir
        </div>
        <?php if (empty($suggestions)): ?>
            <div class="suggestion-user">
                <div class="text-muted text-sm">Nenhuma sugestão no momento.</div>
            </div>
        <?php else: ?>
            <?php foreach ($suggestions as $user): ?>
                <?php
                $sugAvatar = $user['avatar'] ?? 'default_avatar.png';
                $sugAvatarSrc = file_exists(__DIR__ . '/../../uploads/' . $sugAvatar) ? 'uploads/' . $sugAvatar : 'assets/img/default_avatar.png';
                $sugName = htmlspecialchars($user['nome_exibicao'] ?? $user['usuario']);
                ?>
                <div class="suggestion-user">
                    <img src="<?= $sugAvatarSrc ?>" onerror="this.src='assets/img/default_avatar.png'" class="avatar-md"
                         onclick="window.location='perfil.php?usuario=<?= htmlspecialchars($user['usuario']) ?>'" style="cursor:pointer">
                    <div class="suggestion-info" onclick="window.location='perfil.php?usuario=<?= htmlspecialchars($user['usuario']) ?>'" style="cursor:pointer">
                         <div class="suggestion-name"><?= $sugName ?></div>
                         <div class="suggestion-handle">@<?= htmlspecialchars($user['usuario']) ?></div>
                    </div>
                    <button class="btn-follow btn btn-sm" data-user-id="<?= $user['id'] ?>"
                            data-unfollow-text="Deixar"
                            onclick="sidebarFollow(this, <?= $user['id'] ?>)">
                        <span class="follow-text">Seguir</span>
                    </button>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        <div class="sidebar-card-footer">
            <a href="explorar.php">Ver mais</a>
        </div>
    </div>

    <!-- Theme Toggle -->
    <div class="sidebar-card" style="padding:12px 16px">
        <div class="setting-row">
            <div class="setting-info" style="display: flex; align-items: center; gap: 8px;">
                <i class="bi bi-moon-stars-fill" style="color: var(--warning); font-size: 16px;"></i>
                <span class="text-sm">Tema escuro</span>
            </div>
            <button class="toggle active" id="themeToggleBtn" onclick="toggleThemeBtn(this)"></button>
        </div>
    </div>

    <footer style="padding:16px 0; color:var(--text-tertiary); font-size:12px; display: flex; align-items: center; gap: 4px;">
        &copy; <?= date('Y') ?> CodeConnect · feito por luquenhas games
    </footer>
</aside>

<script>
function sidebarFollow(btn, userId) {
    const wasFollowing = btn.classList.contains('following');
    btn.classList.toggle('following');
    const text = btn.querySelector('.follow-text');
    if (text) text.textContent = wasFollowing ? 'Seguir' : 'Seguindo';

    API.post('api/seguir.php', { id_usuario: userId }).then(data => {
        if (!data.success) {
            btn.classList.toggle('following');
            if (text) text.textContent = wasFollowing ? 'Seguindo' : 'Seguir';
        }
    });
}

function toggleThemeBtn(btn) {
    const theme = ThemeManager.toggle();
    btn.classList.toggle('active', theme === 'dark');
}

// Sync toggle state on load
document.addEventListener('DOMContentLoaded', () => {
    const btn = document.getElementById('themeToggleBtn');
    if (btn) {
        btn.classList.toggle('active', ThemeManager.current === 'dark');
    }
});
</script>
