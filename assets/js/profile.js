/**
 * CodeConnect — Profile.js
 * Profile page: edit modal, tabs, follow/unfollow, followers modal
 */

const Profile = {
    userId: null,
    currentTab: 'posts',
    currentPage: 1,
    loading: false,
    hasMore: true,
    container: null,

    init(userId) {
        this.userId = userId;
        this.container = document.getElementById('profilePosts');
        if (!this.container) return;

        this.initTabs();
        this.initEditProfile();
        this.initFollowButton();
        this.initFollowersModal();
        this.loadPosts();
    },

    // ─── Tab Switching ───────────────────────────────────
    initTabs() {
        document.querySelectorAll('.profile-tab').forEach(tab => {
            tab.addEventListener('click', () => {
                if (tab.dataset.tab === this.currentTab) return;

                document.querySelectorAll('.profile-tab').forEach(t => t.classList.remove('active'));
                tab.classList.add('active');

                this.currentTab = tab.dataset.tab;
                this.currentPage = 1;
                this.hasMore = true;
                this.container.innerHTML = '';

                if (this.currentTab === 'salvos') {
                    this.loadBookmarks();
                } else {
                    this.loadPosts();
                }
            });
        });
    },

    // ─── Post Loading ────────────────────────────────────
    async loadPosts() {
        if (this.loading || !this.hasMore) return;
        this.loading = true;

        const data = await API.get(
            `api/feed.php?tipo=usuario&usuario=${this.userId}&filter=${this.currentTab}&page=${this.currentPage}`
        );

        this.loading = false;

        // Fallback: try user posts endpoint
        if (!data.success) {
            const data2 = await API.get(
                `api/buscar.php?q=&type=posts&page=${this.currentPage}&usuario=${this.userId}`
            );
            return;
        }

        if (data.posts && data.posts.length === 0 && this.currentPage === 1) {
            this.container.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-icon">📝</div>
                    <h3>Nenhum post</h3>
                    <p>Posts deste usuário aparecerão aqui.</p>
                </div>
            `;
            return;
        }

        if (data.posts) {
            data.posts.forEach(post => {
                this.container.insertAdjacentHTML('beforeend', PostRenderer.render(post));
            });
        }

        this.hasMore = data.has_more;
        this.currentPage++;
    },

    async loadBookmarks() {
        if (this.loading || !this.hasMore) return;
        this.loading = true;

        // Bookmarks are loaded differently - reuse feed with bookmarks type
        // For now, redirect to salvos page
        window.location = 'salvos.php';
    },

    // ─── Follow Button ───────────────────────────────────
    initFollowButton() {
        const btn = document.getElementById('followBtn');
        if (!btn) return;

        btn.addEventListener('click', async () => {
            const wasFollowing = btn.classList.contains('following');

            btn.classList.toggle('following');
            const textEl = btn.querySelector('.follow-text');
            if (textEl) textEl.textContent = wasFollowing ? 'Seguir' : 'Seguindo';

            const data = await API.post('api/seguir.php', { id_usuario: this.userId });

            if (data.success) {
                // Update follower count
                const countEl = document.getElementById('followersCount');
                if (countEl) {
                    let c = parseInt(countEl.textContent) || 0;
                    countEl.textContent = wasFollowing ? c - 1 : c + 1;
                }
            } else {
                btn.classList.toggle('following');
                if (textEl) textEl.textContent = wasFollowing ? 'Seguindo' : 'Seguir';
                Toast.error('Erro ao seguir/deixar de seguir.');
            }
        });
    },

    // ─── Edit Profile Modal ──────────────────────────────
    initEditProfile() {
        const editBtn = document.getElementById('editProfileBtn');
        const saveBtn = document.getElementById('saveProfileBtn');
        const avatarUpload = document.getElementById('avatarUpload');
        const bannerUpload = document.getElementById('bannerUpload');

        if (editBtn) {
            editBtn.addEventListener('click', () => openModal('editProfileModal'));
        }

        if (saveBtn) {
            saveBtn.addEventListener('click', async () => {
                saveBtn.disabled = true;
                saveBtn.classList.add('btn-loading');

                const data = await API.post('api/usuario.php', {
                    action: 'update_profile',
                    nome_exibicao: document.getElementById('editNome').value,
                    bio: document.getElementById('editBio').value,
                    website: document.getElementById('editWebsite').value,
                    localizacao: document.getElementById('editLocal').value
                });

                saveBtn.disabled = false;
                saveBtn.classList.remove('btn-loading');

                if (data.success) {
                    Toast.success('Perfil atualizado!');
                    closeModal('editProfileModal');
                    location.reload();
                } else {
                    Toast.error(data.erro || 'Erro ao salvar.');
                }
            });
        }

        // Avatar upload
        if (avatarUpload) {
            avatarUpload.addEventListener('change', async () => {
                const file = avatarUpload.files[0];
                if (!file) return;

                const formData = new FormData();
                formData.append('action', 'upload_avatar');
                formData.append('avatar', file);

                const data = await API.post('api/usuario.php', formData);
                if (data.success) {
                    Toast.success('Avatar atualizado!');
                    // Update preview
                    const preview = document.getElementById('avatarPreview');
                    if (preview) preview.src = `uploads/${data.avatar}`;
                } else {
                    Toast.error(data.erro || 'Erro no upload.');
                }
            });
        }

        // Banner upload
        if (bannerUpload) {
            bannerUpload.addEventListener('change', async () => {
                const file = bannerUpload.files[0];
                if (!file) return;

                const formData = new FormData();
                formData.append('action', 'upload_banner');
                formData.append('banner', file);

                const data = await API.post('api/usuario.php', formData);
                if (data.success) {
                    Toast.success('Banner atualizado!');
                    const bannerEl = document.querySelector('.profile-banner');
                    if (bannerEl) bannerEl.style.backgroundImage = `url(uploads/${data.banner})`;
                } else {
                    Toast.error(data.erro || 'Erro no upload.');
                }
            });
        }
    },

    // ─── Followers / Following Modal ─────────────────────
    initFollowersModal() {
        document.querySelectorAll('[data-open-followers]').forEach(el => {
            el.addEventListener('click', () => {
                openModal('followersModal');
                this.loadFollowersList('seguidores');
            });
        });

        document.querySelectorAll('[data-open-following]').forEach(el => {
            el.addEventListener('click', () => {
                openModal('followersModal');
                this.loadFollowersList('seguindo');
            });
        });
    },

    async loadFollowersList(type) {
        const list = document.getElementById('followersListContainer');
        const title = document.getElementById('followersModalTitle');
        if (!list) return;

        if (title) title.textContent = type === 'seguidores' ? 'Seguidores' : 'Seguindo';
        list.innerHTML = '<div class="spinner"></div>';

        const param = type === 'seguidores' ? 'seguidores' : 'seguindo';
        const data = await API.get(`api/usuario.php?${param}=${this.userId}`);

        if (data.success && data.usuarios) {
            if (data.usuarios.length === 0) {
                list.innerHTML = '<p class="text-muted text-center" style="padding:30px">Nenhum usuário.</p>';
                return;
            }

            list.innerHTML = '';
            data.usuarios.forEach(user => {
                const avatar = user.avatar || 'default_avatar.png';
                const avatarSrc = avatar.startsWith('http') ? avatar : `uploads/${avatar}`;
                list.insertAdjacentHTML('beforeend', `
                    <div class="suggestion-user">
                        <img src="${avatarSrc}" onerror="this.src='assets/img/default_avatar.png'" class="avatar-md"
                             onclick="window.location='perfil.php?usuario=${user.usuario}'" style="cursor:pointer">
                        <div class="suggestion-info" onclick="window.location='perfil.php?usuario=${user.usuario}'" style="cursor:pointer">
                            <div class="suggestion-name">${user.nome_exibicao || user.usuario}</div>
                            <div class="suggestion-handle">@${user.usuario}</div>
                        </div>
                    </div>
                `);
            });
        } else {
            list.innerHTML = '<p class="text-muted text-center">Erro ao carregar.</p>';
        }
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const profileEl = document.getElementById('profileData');
    if (profileEl) {
        Profile.init(parseInt(profileEl.dataset.userId));
    }
});
