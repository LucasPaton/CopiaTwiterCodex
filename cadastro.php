<?php
/**
 * CodeConnect — Cadastro (Registration)
 */
require_once __DIR__ . '/includes/Auth.php';
require_once __DIR__ . '/includes/User.php';
Auth::init();

if (Auth::isLoggedIn()) {
    header('Location: home.php');
    exit;
}

$csrfToken = Auth::generateCsrfToken();
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $erros[] = 'Token de segurança inválido. Recarregue a página.';
    } else {
        $result = User::register(
            $_POST['usuario'] ?? '',
            $_POST['email'] ?? '',
            $_POST['senha'] ?? '',
            $_POST['confirma_senha'] ?? ''
        );

        if ($result['success']) {
            // Auto-login
            Auth::login(trim($_POST['usuario']), $_POST['senha']);
            header('Location: onboarding.php');
            exit;
        } else {
            $erros = $result['erros'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken) ?>">
    <title>Criar conta — CodeConnect</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/components.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
    <link rel="icon" href="assets/img/icone_codeconnect.png" type="image/png">
</head>
<body>
    <div class="landing-page">
        <div class="landing-left">
            <div class="landing-logo">
                <img src="assets/img/icone_codeconnect.png" alt="CodeConnect">
                <span>CodeConnect</span>
            </div>
            <h1 class="landing-title">Junte-se à comunidade dev.</h1>
            <p class="landing-subtitle">
                Crie sua conta gratuita e comece a compartilhar, conectar e evoluir com milhares de desenvolvedores.
            </p>
            <ul class="landing-features">
                <li><div class="feature-icon"><i class="bi bi-rocket-takeoff-fill" style="color: var(--accent);"></i></div><span>Perfil personalizado e presença profissional</span></li>
                <li><div class="feature-icon"><i class="bi bi-people-fill" style="color: var(--accent);"></i></div><span>Siga devs e acompanhe seus posts</span></li>
                <li><div class="feature-icon"><i class="bi bi-fire" style="color: var(--accent);"></i></div><span>Trending topics e discussões em tempo real</span></li>
            </ul>
        </div>

        <div class="landing-right">
            <div class="login-card">
                <h2>Criar conta</h2>
                <p class="subtitle">Preencha os dados para se cadastrar</p>

                <?php if (!empty($erros)): ?>
                    <div style="background: rgba(248,81,73,0.1); border: 1px solid var(--danger); border-radius: var(--radius-md); padding: 12px 16px; margin-bottom: 20px; font-size: 14px;">
                        <?php foreach ($erros as $e): ?>
                            <div style="color: var(--danger); margin-bottom: 4px;">⚠️ <?= htmlspecialchars($e) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="cadastro.php" id="registerForm">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

                    <!-- Fake inputs to trick aggressive browser autofill -->
                    <input type="text" name="fake_usuario_prevent_autofill" style="position: absolute; top: -9999px; left: -9999px; width: 0; height: 0; opacity: 0;" tabindex="-1">
                    <input type="password" name="fake_senha_prevent_autofill" style="position: absolute; top: -9999px; left: -9999px; width: 0; height: 0; opacity: 0;" tabindex="-1">

                    <div class="form-group">
                        <label class="form-label" for="regUsuario">Nome de usuário</label>
                        <input type="text" class="form-input" id="regUsuario" name="usuario"
                               placeholder="ex: dev_joao" required minlength="3" maxlength="50"
                               pattern="[a-zA-Z0-9_]+"
                               value="<?= htmlspecialchars($_POST['usuario'] ?? '') ?>" autocomplete="off">
                        <div class="form-hint" id="usernameHint">Letras, números e underscore. 3-50 caracteres.</div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="regEmail">E-mail</label>
                        <input type="email" class="form-input" id="regEmail" name="email"
                               placeholder="seu@email.com" required
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" autocomplete="off">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="regSenha">Senha</label>
                        <input type="password" class="form-input" id="regSenha" name="senha"
                               placeholder="Mínimo 6 caracteres" required minlength="6" autocomplete="new-password">
                        <div class="password-strength">
                            <div class="password-strength-bar" id="strengthBar"></div>
                        </div>
                        <div class="password-strength-label text-sm" id="strengthLabel"></div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="regConfirma">Confirmar senha</label>
                        <input type="password" class="form-input" id="regConfirma" name="confirma_senha"
                               placeholder="Repita a senha" required autocomplete="new-password">
                    </div>

                    <div class="form-group">
                        <label style="display: flex; align-items: flex-start; gap: 10px; cursor: pointer; font-size: 13px; color: var(--text-secondary);">
                            <input type="checkbox" name="termos" required style="margin-top: 3px; accent-color: var(--accent);">
                            <span>Concordo com os <a href="#" style="color: var(--accent);">Termos de Uso</a> e <a href="#" style="color: var(--accent);">Política de Privacidade</a></span>
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary w-full btn-lg">
                        Criar minha conta
                    </button>
                </form>

                <div style="margin-top: 24px; text-align: center; padding-top: 24px; border-top: 1px solid var(--border);">
                    <p class="text-muted">Já tem uma conta? <a href="index.php" style="color: var(--accent); font-weight: 600;">Entrar</a></p>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/app.js"></script>
    <script>
        // Username availability check with debounce
        const usernameInput = document.getElementById('regUsuario');
        const usernameHint = document.getElementById('usernameHint');
        let checkTimer;

        usernameInput.addEventListener('input', function() {
            clearTimeout(checkTimer);
            const val = this.value.trim();
            if (val.length < 3) {
                usernameHint.textContent = 'Letras, números e underscore. 3-50 caracteres.';
                usernameHint.style.color = 'var(--text-tertiary)';
                this.classList.remove('success', 'error');
                return;
            }

            checkTimer = setTimeout(async () => {
                const data = await API.get(`api/usuario.php?check=username&value=${encodeURIComponent(val)}`);
                if (data.disponivel) {
                    usernameHint.textContent = '✓ Disponível!';
                    usernameHint.style.color = 'var(--success)';
                    usernameInput.classList.add('success');
                    usernameInput.classList.remove('error');
                } else {
                    usernameHint.textContent = '✕ Nome já em uso.';
                    usernameHint.style.color = 'var(--danger)';
                    usernameInput.classList.add('error');
                    usernameInput.classList.remove('success');
                }
            }, 500);
        });

        // Password strength indicator
        const passwordInput = document.getElementById('regSenha');
        const strengthBar = document.getElementById('strengthBar');
        const strengthLabel = document.getElementById('strengthLabel');

        passwordInput.addEventListener('input', function() {
            const val = this.value;
            let strength = 0;
            if (val.length >= 6) strength++;
            if (val.length >= 10) strength++;
            if (/[A-Z]/.test(val)) strength++;
            if (/[0-9]/.test(val)) strength++;
            if (/[^a-zA-Z0-9]/.test(val)) strength++;

            strengthBar.className = 'password-strength-bar';
            if (strength <= 1) {
                strengthBar.classList.add('weak');
                strengthLabel.textContent = 'Fraca';
                strengthLabel.style.color = 'var(--danger)';
            } else if (strength <= 3) {
                strengthBar.classList.add('medium');
                strengthLabel.textContent = 'Média';
                strengthLabel.style.color = 'var(--warning)';
            } else {
                strengthBar.classList.add('strong');
                strengthLabel.textContent = 'Forte';
                strengthLabel.style.color = 'var(--success)';
            }

            if (val.length === 0) {
                strengthBar.className = 'password-strength-bar';
                strengthLabel.textContent = '';
            }
        });

        // Confirm password validation
        const confirmInput = document.getElementById('regConfirma');
        confirmInput.addEventListener('input', function() {
            if (this.value !== passwordInput.value) {
                this.classList.add('error');
                this.classList.remove('success');
            } else {
                this.classList.add('success');
                this.classList.remove('error');
            }
        });

        // Double-protection: force-clear any persistent browser autofill after load
        window.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => {
                const u = document.getElementById('regUsuario');
                const e = document.getElementById('regEmail');
                const p = document.getElementById('regSenha');
                const c = document.getElementById('regConfirma');
                if (u) u.value = '';
                if (e) e.value = '';
                if (p) p.value = '';
                if (c) c.value = '';
            }, 100);
        });
    </script>
</body>
</html>
