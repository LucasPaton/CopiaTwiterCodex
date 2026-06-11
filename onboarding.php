<?php
/**
 * CodeConnect — Onboarding (post-registration wizard)
 */
$pageTitle = 'Bem-vindo — CodeConnect';
$pageScripts = [];
require_once __DIR__ . '/views/partials/header.php';
Auth::requireLogin();

require_once __DIR__ . '/includes/User.php';
$suggestions = User::getSuggestions($currentUser['id'], 6);
$csrfToken = Auth::generateCsrfToken();
?>

<div class="onboarding-container">
    <!-- Progress Steps -->
    <div class="progress-steps">
        <div class="progress-step active" id="step1dot"></div>
        <div class="progress-step" id="step2dot"></div>
        <div class="progress-step" id="step3dot"></div>
    </div>

    <!-- Step 1: Personalize Profile -->
    <div class="onboarding-card" id="step1">
        <h2 style="margin-bottom: 8px">✨ Personalize seu perfil</h2>
        <p class="text-muted mb-20">Como você quer ser conhecido na comunidade?</p>

        <div class="form-group">
            <label class="form-label">Nome de exibição</label>
            <input type="text" class="form-input" id="onbNome" placeholder="Seu nome ou apelido" maxlength="100">
        </div>

        <div class="form-group">
            <label class="form-label">Bio</label>
            <textarea class="form-input" id="onbBio" placeholder="Conte um pouco sobre você..." maxlength="160" rows="3"></textarea>
            <div class="form-hint"><span id="bioCount">0</span>/160</div>
        </div>

        <div class="flex justify-between mt-20">
            <a href="home.php" class="btn btn-ghost">Pular</a>
            <button class="btn btn-primary" onclick="onboardingNext(1)">Continuar →</button>
        </div>
    </div>

    <!-- Step 2: Follow Suggestions -->
    <div class="onboarding-card hidden" id="step2">
        <h2 style="margin-bottom: 8px">👥 Siga desenvolvedores</h2>
        <p class="text-muted mb-20">Sugestões de devs populares para você acompanhar.</p>

        <div id="suggestionsList">
            <?php if (empty($suggestions)): ?>
                <p class="text-muted text-center" style="padding: 20px;">Nenhuma sugestão disponível no momento.</p>
            <?php else: ?>
                <?php foreach ($suggestions as $user): ?>
                    <?php
                    $sAvatar = $user['avatar'] ?? 'default_avatar.png';
                    $sAvatarSrc = file_exists(__DIR__ . '/uploads/' . $sAvatar) ? 'uploads/' . $sAvatar : 'assets/img/default_avatar.png';
                    ?>
                    <div class="suggestion-user" style="border-bottom: 1px solid var(--border); padding: 16px 0;">
                        <img src="<?= $sAvatarSrc ?>" onerror="this.src='assets/img/default_avatar.png'" class="avatar-lg">
                        <div class="suggestion-info">
                            <div class="suggestion-name"><?= htmlspecialchars($user['nome_exibicao'] ?? $user['usuario']) ?></div>
                            <div class="suggestion-handle">@<?= htmlspecialchars($user['usuario']) ?></div>
                            <?php if ($user['bio']): ?>
                                <p class="text-sm text-muted mt-8"><?= htmlspecialchars(mb_substr($user['bio'], 0, 100)) ?></p>
                            <?php endif; ?>
                        </div>
                        <button class="btn-follow btn" data-user-id="<?= $user['id'] ?>"
                                data-unfollow-text="Deixar" onclick="onbFollow(this, <?= $user['id'] ?>)">
                            <span class="follow-text">Seguir</span>
                        </button>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="flex justify-between mt-20">
            <button class="btn btn-ghost" onclick="onboardingBack(2)">← Voltar</button>
            <div class="flex gap-8">
                <a href="home.php" class="btn btn-ghost">Pular</a>
                <button class="btn btn-primary" onclick="onboardingNext(2)">Continuar →</button>
            </div>
        </div>
    </div>

    <!-- Step 3: Done -->
    <div class="onboarding-card hidden" id="step3">
        <div class="text-center">
            <div style="font-size: 64px; margin-bottom: 16px;">🎉</div>
            <h2 style="margin-bottom: 8px">Tudo pronto!</h2>
            <p class="text-muted mb-20">Sua conta está configurada. Hora de explorar o CodeConnect!</p>
            <a href="home.php" class="btn btn-primary btn-lg">Ir para o Feed →</a>
        </div>
    </div>
</div>

<script src="assets/js/app.js"></script>
<script>
    const bioTextarea = document.getElementById('onbBio');
    if (bioTextarea) {
        bioTextarea.addEventListener('input', () => {
            document.getElementById('bioCount').textContent = bioTextarea.value.length;
        });
    }

    async function onboardingNext(step) {
        if (step === 1) {
            const nome = document.getElementById('onbNome').value.trim();
            const bio = document.getElementById('onbBio').value.trim();

            if (nome || bio) {
                await API.post('api/usuario.php', {
                    action: 'update_profile',
                    nome_exibicao: nome,
                    bio: bio,
                    website: '',
                    localizacao: ''
                });
            }

            document.getElementById('step1').classList.add('hidden');
            document.getElementById('step2').classList.remove('hidden');
            document.getElementById('step1dot').classList.replace('active', 'completed');
            document.getElementById('step2dot').classList.add('active');
        } else if (step === 2) {
            document.getElementById('step2').classList.add('hidden');
            document.getElementById('step3').classList.remove('hidden');
            document.getElementById('step2dot').classList.replace('active', 'completed');
            document.getElementById('step3dot').classList.add('active');
        }
    }

    function onboardingBack(step) {
        if (step === 2) {
            document.getElementById('step2').classList.add('hidden');
            document.getElementById('step1').classList.remove('hidden');
            document.getElementById('step2dot').classList.remove('active');
            document.getElementById('step1dot').classList.replace('completed', 'active');
        }
    }

    function onbFollow(btn, userId) {
        const wasFollowing = btn.classList.contains('following');
        btn.classList.toggle('following');
        const text = btn.querySelector('.follow-text');
        if (text) text.textContent = wasFollowing ? 'Seguir' : 'Seguindo';
        API.post('api/seguir.php', { id_usuario: userId });
    }
</script>
</body>
</html>
