<?php
/**
 * CodeConnect — Configurações (Settings)
 */
$pageTitle = 'Configurações — CodeConnect';
$activePage = 'configuracoes';
$pageScripts = [];
require_once __DIR__ . '/views/partials/header.php';
Auth::requireLogin();
require_once __DIR__ . '/includes/User.php';

$user = User::getById($currentUser['id']);
?>

<div class="app-layout">
    <?php require_once __DIR__ . '/views/partials/sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <button class="back-btn" onclick="history.back()">←</button>
            <div class="page-header-info">
                <h2>Configurações</h2>
            </div>
        </div>

        <!-- Change Password -->
        <div class="settings-section">
            <h3>🔒 Alterar senha</h3>
            <div class="form-group">
                <label class="form-label">Senha atual</label>
                <input type="password" class="form-input" id="senhaAtual" placeholder="Sua senha atual">
            </div>
            <div class="form-group">
                <label class="form-label">Nova senha</label>
                <input type="password" class="form-input" id="novaSenha" placeholder="Mínimo 6 caracteres">
            </div>
            <div class="form-group">
                <label class="form-label">Confirmar nova senha</label>
                <input type="password" class="form-input" id="confirmaNovaSenha" placeholder="Repita a nova senha">
            </div>
            <button class="btn btn-primary btn-sm" onclick="changePassword()">Salvar senha</button>
        </div>

        <!-- Change Email -->
        <div class="settings-section">
            <h3>📧 Alterar e-mail</h3>
            <div class="form-group">
                <label class="form-label">E-mail atual</label>
                <input type="email" class="form-input" value="<?= htmlspecialchars($user['email'] ?? '') ?>" disabled>
            </div>
            <div class="form-group">
                <label class="form-label">Novo e-mail</label>
                <input type="email" class="form-input" id="novoEmail" placeholder="novo@email.com">
            </div>
            <button class="btn btn-primary btn-sm" onclick="changeEmail()">Salvar e-mail</button>
        </div>

        <!-- Privacy -->
        <div class="settings-section">
            <h3>🔐 Privacidade</h3>
            <div class="setting-row">
                <div class="setting-info">
                    <div class="setting-title">Conta privada</div>
                    <div class="setting-desc">Apenas seguidores aprovados podem ver seus posts.</div>
                </div>
                <button class="toggle <?= ($user['privado'] ?? 0) ? 'active' : '' ?>" id="privateToggle"
                        onclick="togglePrivate(this)"></button>
            </div>
        </div>

        <!-- Theme -->
        <div class="settings-section">
            <h3>🎨 Aparência</h3>
            <div class="setting-row">
                <div class="setting-info">
                    <div class="setting-title">Tema escuro</div>
                    <div class="setting-desc">Alterne entre tema claro e escuro.</div>
                </div>
                <button class="toggle" id="themeToggleSettings"
                        onclick="toggleThemeSettings(this)"></button>
            </div>
        </div>

        <!-- Delete Account -->
        <div class="settings-section">
            <h3 style="color: var(--danger);">⚠️ Zona de perigo</h3>
            <p class="text-muted mb-16">Ações irreversíveis. Proceda com cautela.</p>
            <button class="btn btn-danger" onclick="deleteAccount()">Excluir minha conta</button>
        </div>

        <!-- Logout -->
        <div class="settings-section">
            <a href="sair.php" class="btn btn-outline">Sair da conta</a>
        </div>
    </main>
</div>

<script src="assets/js/app.js"></script>
<script>
// Sync theme toggle on load
document.addEventListener('DOMContentLoaded', () => {
    const btn = document.getElementById('themeToggleSettings');
    if (btn) btn.classList.toggle('active', ThemeManager.current === 'dark');
});

function toggleThemeSettings(btn) {
    const theme = ThemeManager.toggle();
    btn.classList.toggle('active', theme === 'dark');
}

async function changePassword() {
    const atual = document.getElementById('senhaAtual').value;
    const nova = document.getElementById('novaSenha').value;
    const confirma = document.getElementById('confirmaNovaSenha').value;

    if (!atual || !nova || !confirma) {
        Toast.error('Preencha todos os campos.');
        return;
    }
    if (nova !== confirma) {
        Toast.error('As senhas não coincidem.');
        return;
    }

    const data = await API.post('api/usuario.php', {
        action: 'change_password',
        senha_atual: atual,
        nova_senha: nova
    });

    if (data.success) {
        Toast.success('Senha alterada com sucesso!');
        document.getElementById('senhaAtual').value = '';
        document.getElementById('novaSenha').value = '';
        document.getElementById('confirmaNovaSenha').value = '';
    } else {
        Toast.error(data.erro || 'Erro ao alterar senha.');
    }
}

async function changeEmail() {
    const email = document.getElementById('novoEmail').value.trim();
    if (!email) {
        Toast.error('Digite o novo e-mail.');
        return;
    }

    const data = await API.post('api/usuario.php', {
        action: 'change_email',
        novo_email: email
    });

    if (data.success) {
        Toast.success('E-mail alterado com sucesso!');
        location.reload();
    } else {
        Toast.error(data.erro || 'Erro ao alterar e-mail.');
    }
}

async function togglePrivate(btn) {
    btn.classList.toggle('active');
    const data = await API.post('api/usuario.php', { action: 'toggle_private' });
    if (!data.success) {
        btn.classList.toggle('active');
        Toast.error('Erro ao alterar configuração.');
    }
}

async function deleteAccount() {
    const senha = prompt('Para excluir sua conta, digite sua senha:');
    if (!senha) return;

    if (!confirm('ATENÇÃO: Esta ação é irreversível. Todos os seus dados serão apagados. Continuar?')) return;

    const data = await API.post('api/usuario.php', {
        action: 'delete_account',
        senha: senha
    });

    if (data.success) {
        Toast.success('Conta excluída. Redirecionando...');
        setTimeout(() => window.location = 'index.php', 2000);
    } else {
        Toast.error(data.erro || 'Erro ao excluir conta.');
    }
}
</script>
</body>
</html>
