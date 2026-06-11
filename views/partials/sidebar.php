<?php
/**
 * Partial: Sidebar — Left navigation sidebar
 * Requires $currentUser and $activePage to be set.
 */
$activePage = $activePage ?? 'home';
$avatar = $currentUser['avatar'] ?? 'default_avatar.png';
$avatarSrc = file_exists(__DIR__ . '/../../uploads/' . $avatar) ? 'uploads/' . $avatar : 'assets/img/default_avatar.png';
$displayName = htmlspecialchars($currentUser['nome_exibicao'] ?? $currentUser['usuario'] ?? '');
$handle = htmlspecialchars($currentUser['usuario'] ?? '');

require_once __DIR__ . '/../../includes/Notification.php';
$unreadCount = Notification::getUnreadCount($currentUser['id'] ?? 0);
?>

<!-- Mobile hamburger -->
<button class="mobile-nav-toggle" id="mobileNavToggle">☰</button>
<div class="mobile-drawer-overlay" id="mobileDrawerOverlay"></div>

<aside class="sidebar-left">
    <a href="home.php" class="nav-logo">
        <img src="assets/img/icone_codeconnect.png" alt="CodeConnect">
        <span>CodeConnect</span>
    </a>

    <ul class="nav-menu">
        <li class="nav-item <?= $activePage === 'home' ? 'active' : '' ?>">
            <a href="home.php">
                <span class="nav-icon">
                    <?= $activePage === 'home' ? '<i class="bi bi-house-door-fill"></i>' : '<i class="bi bi-house-door"></i>' ?>
                </span>
                <span class="nav-label">Home</span>
            </a>
        </li>
        <li class="nav-item <?= $activePage === 'explorar' ? 'active' : '' ?>">
            <a href="explorar.php">
                <span class="nav-icon">
                    <?= $activePage === 'explorar' ? '<i class="bi bi-compass-fill"></i>' : '<i class="bi bi-compass"></i>' ?>
                </span>
                <span class="nav-label">Explorar</span>
            </a>
        </li>
        <li class="nav-item <?= $activePage === 'notificacoes' ? 'active' : '' ?>">
            <a href="notificacoes.php" style="position:relative">
                <span class="nav-icon">
                    <?= $activePage === 'notificacoes' ? '<i class="bi bi-bell-fill"></i>' : '<i class="bi bi-bell"></i>' ?>
                </span>
                <span class="nav-label">Notificações</span>
                <span class="nav-badge notif-badge-count <?= $unreadCount > 0 ? '' : 'hidden' ?>">
                    <?= $unreadCount > 99 ? '99+' : $unreadCount ?>
                </span>
            </a>
        </li>
        <li class="nav-item <?= $activePage === 'mensagens' ? 'active' : '' ?>">
            <a href="mensagens.php">
                <span class="nav-icon">
                    <?= $activePage === 'mensagens' ? '<i class="bi bi-envelope-fill"></i>' : '<i class="bi bi-envelope"></i>' ?>
                </span>
                <span class="nav-label">Mensagens</span>
            </a>
        </li>
        <li class="nav-item <?= $activePage === 'salvos' ? 'active' : '' ?>">
            <a href="salvos.php">
                <span class="nav-icon">
                    <?= $activePage === 'salvos' ? '<i class="bi bi-bookmark-fill"></i>' : '<i class="bi bi-bookmark"></i>' ?>
                </span>
                <span class="nav-label">Salvos</span>
            </a>
        </li>
        <li class="nav-item <?= $activePage === 'perfil' ? 'active' : '' ?>">
            <a href="perfil.php?usuario=<?= $handle ?>">
                <span class="nav-icon">
                    <?= $activePage === 'perfil' ? '<i class="bi bi-person-fill"></i>' : '<i class="bi bi-person"></i>' ?>
                </span>
                <span class="nav-label">Perfil</span>
            </a>
        </li>
        <li class="nav-item <?= $activePage === 'configuracoes' ? 'active' : '' ?>">
            <a href="configuracoes.php">
                <span class="nav-icon">
                    <?= $activePage === 'configuracoes' ? '<i class="bi bi-gear-fill"></i>' : '<i class="bi bi-gear"></i>' ?>
                </span>
                <span class="nav-label">Configurações</span>
            </a>
        </li>
    </ul>

    <div class="sidebar-user" onclick="window.location='perfil.php?usuario=<?= $handle ?>'">
        <img src="<?= $avatarSrc ?>" onerror="this.src='assets/img/default_avatar.png'" class="sidebar-user-avatar" alt="Avatar">
        <div class="sidebar-user-info">
            <div class="sidebar-user-name"><?= $displayName ?></div>
            <div class="sidebar-user-handle">@<?= $handle ?></div>
        </div>
    </div>
</aside>
