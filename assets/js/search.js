/**
 * CodeConnect — Search.js
 * Search with debounce, tabbed results
 */

const Search = {
    currentType: 'posts',
    currentQuery: '',
    currentPage: 1,
    loading: false,
    hasMore: true,
    container: null,

    init() {
        this.container = document.getElementById('searchResults');
        const input = document.getElementById('searchInput');
        if (!input) return;

        input.addEventListener('input', debounce((e) => {
            this.currentQuery = e.target.value.trim();
            this.currentPage = 1;
            this.hasMore = true;
            if (this.container) this.container.innerHTML = '';
            if (this.currentQuery.length > 0) {
                this.search();
            }
        }, 500));

        // Tab switching
        document.querySelectorAll('.search-tab').forEach(tab => {
            tab.addEventListener('click', () => {
                document.querySelectorAll('.search-tab').forEach(t => t.classList.remove('active'));
                tab.classList.add('active');
                this.currentType = tab.dataset.type;
                this.currentPage = 1;
                this.hasMore = true;
                if (this.container) this.container.innerHTML = '';
                if (this.currentQuery) this.search();
            });
        });

        // Infinite scroll
        const sentinel = document.getElementById('searchScrollSentinel');
        if (sentinel) {
            new IntersectionObserver((entries) => {
                if (entries[0].isIntersecting && !this.loading && this.hasMore && this.currentQuery) {
                    this.search();
                }
            }, { rootMargin: '200px' }).observe(sentinel);
        }

        // Check URL params
        const params = new URLSearchParams(window.location.search);
        const hashtag = params.get('hashtag');
        const q = params.get('q');

        if (hashtag) {
            input.value = `#${hashtag}`;
            this.currentQuery = `#${hashtag}`;
            this.search();
        } else if (q) {
            input.value = q;
            this.currentQuery = q;
            this.search();
        }
    },

    async search() {
        if (this.loading || !this.hasMore || !this.currentQuery) return;
        this.loading = true;

        if (this.currentPage === 1 && this.container) {
            this.container.innerHTML = '<div class="spinner"></div>';
        }

        const data = await API.get(
            `api/buscar.php?q=${encodeURIComponent(this.currentQuery)}&type=${this.currentType}&page=${this.currentPage}`
        );

        this.loading = false;

        if (!data.success || !this.container) return;

        if (this.currentPage === 1) {
            this.container.innerHTML = '';
        }

        if (data.results.length === 0 && this.currentPage === 1) {
            this.container.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-icon">🔍</div>
                    <h3>Nenhum resultado</h3>
                    <p>Tente outra busca.</p>
                </div>
            `;
            return;
        }

        switch (this.currentType) {
            case 'posts':
                data.results.forEach(post => {
                    this.container.insertAdjacentHTML('beforeend', PostRenderer.render(post));
                });
                break;

            case 'usuarios':
                data.results.forEach(user => {
                    this.container.insertAdjacentHTML('beforeend', this.renderUser(user));
                });
                break;

            case 'hashtags':
                data.results.forEach(tag => {
                    this.container.insertAdjacentHTML('beforeend', this.renderHashtag(tag));
                });
                break;
        }

        this.hasMore = data.has_more;
        this.currentPage++;
    },

    renderUser(user) {
        const avatar = user.avatar || 'default_avatar.png';
        const avatarSrc = avatar.startsWith('http') ? avatar : `uploads/${avatar}`;
        const name = user.nome_exibicao || user.usuario;
        const verified = user.verificado ? '<span class="verified-badge">✓</span>' : '';
        const followClass = user.seguindo ? 'following' : '';
        const followText = user.seguindo ? 'Seguindo' : 'Seguir';

        return `
            <div class="suggestion-user" style="border-bottom: 1px solid var(--border)">
                <img src="${avatarSrc}" onerror="this.src='assets/img/default_avatar.png'" class="avatar-md"
                     onclick="window.location='perfil.php?usuario=${user.usuario}'" style="cursor:pointer">
                <div class="suggestion-info" onclick="window.location='perfil.php?usuario=${user.usuario}'" style="cursor:pointer">
                    <div class="suggestion-name">${name} ${verified}</div>
                    <div class="suggestion-handle">@${user.usuario}</div>
                    ${user.bio ? `<p class="text-sm text-muted mt-8">${user.bio}</p>` : ''}
                </div>
                <button class="btn-follow btn ${followClass}" data-user-id="${user.id}"
                        data-unfollow-text="Deixar de seguir"
                        onclick="Search.toggleFollow(this, ${user.id})">
                    <span class="follow-text">${followText}</span>
                </button>
            </div>
        `;
    },

    renderHashtag(tag) {
        return `
            <div class="trending-item" onclick="window.location='explorar.php?hashtag=${tag.nome}'">
                <div class="trending-name">#${tag.nome}</div>
                <div class="trending-count">${tag.qtd_uso} posts</div>
            </div>
        `;
    },

    async toggleFollow(btn, userId) {
        const wasFollowing = btn.classList.contains('following');

        btn.classList.toggle('following');
        const textEl = btn.querySelector('.follow-text');
        if (textEl) textEl.textContent = wasFollowing ? 'Seguir' : 'Seguindo';

        const data = await API.post('api/seguir.php', { id_usuario: userId });
        if (!data.success) {
            btn.classList.toggle('following');
            if (textEl) textEl.textContent = wasFollowing ? 'Seguindo' : 'Seguir';
            Toast.error('Erro ao seguir/deixar de seguir.');
        }
    }
};

document.addEventListener('DOMContentLoaded', () => {
    Search.init();
});
