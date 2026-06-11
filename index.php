<?php
/**
 * CodeConnect — Landing Page (index.php)
 * Full-screen split: left branding, right login form
 */
require_once __DIR__ . '/includes/Auth.php';
Auth::init();

// If already logged in, redirect to home
if (Auth::isLoggedIn()) {
    header('Location: home.php');
    exit;
}

$csrfToken = Auth::generateCsrfToken();
$erro = isset($_GET['erro']) ? intval($_GET['erro']) : 0;

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if (Auth::login($usuario, $senha)) {
        header('Location: home.php');
        exit;
    } else {
        $erro = 1;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="CodeConnect — A rede social para desenvolvedores. Compartilhe código, conecte-se e evolua.">
    <title>CodeConnect — Developer Network</title>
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
        <!-- Left: Branding & Features -->
        <div class="landing-left">
            <div class="landing-logo">
                <img src="assets/img/icone_codeconnect.png" alt="CodeConnect">
                <span>CodeConnect</span>
            </div>

            <h1 class="landing-title">Conecte-se com devs do mundo todo.</h1>
            <p class="landing-subtitle">
                Compartilhe snippets, discuta tecnologias, acompanhe tendências e faça parte
                da comunidade que está moldando o futuro do código.
            </p>

            <ul class="landing-features">
                <li>
                    <div class="feature-icon"><i class="bi bi-code-slash" style="color: var(--accent);"></i></div>
                    <span>Compartilhe snippets de código com a comunidade</span>
                </li>
                <li>
                    <div class="feature-icon"><i class="bi bi-terminal-fill" style="color: var(--accent);"></i></div>
                    <span>Conecte-se com desenvolvedores que pensam como você</span>
                </li>
                <li>
                    <div class="feature-icon"><i class="bi bi-graph-up-arrow" style="color: var(--accent);"></i></div>
                    <span>Acompanhe trending topics e tecnologias em alta</span>
                </li>
                <li>
                    <div class="feature-icon"><i class="bi bi-chat-left-text-fill" style="color: var(--accent);"></i></div>
                    <span>Participe de discussões e troque experiências</span>
                </li>
            </ul>
        </div>

        <!-- Right: Login Form -->
        <div class="landing-right">
            <div class="login-card">
                <h2>Bem-vindo de volta</h2>
                <p class="subtitle">Faça login para continuar no CodeConnect</p>

                <?php if ($erro === 1): ?>
                    <div style="background: rgba(248,81,73,0.1); border: 1px solid var(--danger); border-radius: var(--radius-md); padding: 12px 16px; margin-bottom: 20px; color: var(--danger); font-size: 14px;">
                        ⚠️ Usuário ou senha inválido(s).
                    </div>
                <?php endif; ?>

                <form method="post" action="index.php" id="loginForm">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                    
                    <!-- Fake inputs to trick aggressive browser autofill -->
                    <input type="text" name="fake_usuario_prevent_autofill" style="position: absolute; top: -9999px; left: -9999px; width: 0; height: 0; opacity: 0;" tabindex="-1">
                    <input type="password" name="fake_senha_prevent_autofill" style="position: absolute; top: -9999px; left: -9999px; width: 0; height: 0; opacity: 0;" tabindex="-1">

                    <div class="form-group">
                        <label class="form-label" for="loginUsuario">Usuário</label>
                        <input type="text" class="form-input" id="loginUsuario" name="usuario"
                               placeholder="Seu nome de usuário" required autofocus autocomplete="off">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="loginSenha">Senha</label>
                        <input type="password" class="form-input" id="loginSenha" name="senha"
                               placeholder="Sua senha" required autocomplete="off">
                    </div>

                    <button type="submit" class="btn btn-primary w-full btn-lg" id="loginBtn">
                        Entrar
                    </button>
                </form>

                <div style="margin-top: 24px; text-align: center; padding-top: 24px; border-top: 1px solid var(--border);">
                    <p class="text-muted" style="margin-bottom: 16px;">Não tem uma conta?</p>
                    <a href="cadastro.php" class="btn btn-outline w-full">Criar conta</a>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/app.js"></script>
    <script>
        // Double-protection: force-clear any persistent browser autofill after load
        window.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => {
                const u = document.getElementById('loginUsuario');
                const p = document.getElementById('loginSenha');
                if (u && p) {
                    u.value = '';
                    p.value = '';
                }
            }, 100);
        });
    </script>
</body>
</html>
