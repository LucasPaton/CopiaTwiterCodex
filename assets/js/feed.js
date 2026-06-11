/**
 * CodeConnect — Feed.js
 * Feed loading, tab switching, infinite scroll, post composer
 */

const Feed = {
    currentTab: 'seguindo',
    currentPage: 1,
    loading: false,
    hasMore: true,
    container: null,
    observer: null,

    init() {
        this.container = document.getElementById('feedPosts');
        if (!this.container) return;

        this.initTabs();
        this.initComposer();
        this.initInfiniteScroll();
        this.load();
    },

    // ─── Tab Switching ───────────────────────────────────
    initTabs() {
        document.querySelectorAll('.feed-tab').forEach(tab => {
            tab.addEventListener('click', () => {
                if (tab.dataset.tab === this.currentTab) return;

                document.querySelectorAll('.feed-tab').forEach(t => t.classList.remove('active'));
                tab.classList.add('active');

                this.currentTab = tab.dataset.tab;
                this.currentPage = 1;
                this.hasMore = true;
                this.container.innerHTML = '';
                this.load();
            });
        });
    },

    // ─── Post Composer ───────────────────────────────────
    initComposer() {
        const textarea = document.getElementById('composerText');
        const postBtn = document.getElementById('composerPostBtn');
        const imageBtn = document.getElementById('composerImageBtn');
        const imageInput = document.getElementById('composerImageInput');
        const preview = document.getElementById('composerPreview');
        const charCounter = document.getElementById('charCounter');

        if (!textarea || !postBtn) return;

        // Auto-expand textarea
        textarea.addEventListener('input', () => {
            textarea.style.height = 'auto';
            textarea.style.height = textarea.scrollHeight + 'px';

            const len = textarea.value.length;
            const max = 500;
            this.updateCharCounter(len, max);

            postBtn.disabled = len === 0 || len > max;
        });

        // Image upload
        if (imageBtn && imageInput) {
            imageBtn.addEventListener('click', () => imageInput.click());
            imageInput.addEventListener('change', () => {
                const file = imageInput.files[0];
                if (!file) return;

                if (file.size > 5 * 1024 * 1024) {
                    Toast.error('Imagem muito grande. Máximo 5MB.');
                    imageInput.value = '';
                    return;
                }

                const reader = new FileReader();
                reader.onload = (e) => {
                    if (preview) {
                        preview.innerHTML = `
                            <img src="${e.target.result}" alt="Preview">
                            <button class="remove-preview" onclick="Feed.removeImagePreview()">✕</button>
                        `;
                        preview.classList.remove('hidden');
                    }
                };
                reader.readAsDataURL(file);
            });
        }

        // Post button
        postBtn.addEventListener('click', () => this.createPost());

        // Ctrl+Enter to post
        textarea.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
                e.preventDefault();
                this.createPost();
            }
        });
    },

    updateCharCounter(len, max) {
        const counter = document.getElementById('charCounter');
        if (!counter) return;

        const remaining = max - len;
        const circumference = 2 * Math.PI * 13;
        const progress = (len / max) * circumference;

        const circle = counter.querySelector('.char-counter-progress');
        const text = counter.querySelector('.char-counter-text');

        if (circle) {
            circle.style.strokeDasharray = circumference;
            circle.style.strokeDashoffset = circumference - progress;
        }

        counter.classList.remove('warning', 'danger');
        if (remaining <= 0) {
            counter.classList.add('danger');
            if (text) text.textContent = remaining;
        } else if (remaining <= 50) {
            counter.classList.add('warning');
            if (text) text.textContent = remaining;
        } else {
            if (text) text.textContent = '';
        }
    },

    removeImagePreview() {
        const preview = document.getElementById('composerPreview');
        const imageInput = document.getElementById('composerImageInput');
        if (preview) {
            preview.innerHTML = '';
            preview.classList.add('hidden');
        }
        if (imageInput) imageInput.value = '';
    },

    async createPost() {
        const textarea = document.getElementById('composerText');
        const imageInput = document.getElementById('composerImageInput');
        const postBtn = document.getElementById('composerPostBtn');

        if (!textarea || textarea.value.trim().length === 0) return;

        postBtn.disabled = true;
        postBtn.classList.add('btn-loading');

        const formData = new FormData();
        formData.append('conteudo', textarea.value.trim());

        if (imageInput && imageInput.files[0]) {
            formData.append('imagem', imageInput.files[0]);
        }

        const data = await API.post('api/post.php', formData);

        postBtn.disabled = false;
        postBtn.classList.remove('btn-loading');

        if (data.success) {
            textarea.value = '';
            textarea.style.height = 'auto';
            this.removeImagePreview();
            this.updateCharCounter(0, 500);

            // Prepend new post
            if (data.post) {
                const html = PostRenderer.render(data.post);
                this.container.insertAdjacentHTML('afterbegin', html);
            }

            Toast.success('Post publicado!');
        } else {
            Toast.error(data.erro || 'Erro ao publicar.');
        }
    },

    // ─── Feed Loading ────────────────────────────────────
    async load() {
        if (this.loading || !this.hasMore) return;

        this.loading = true;
        this.showSkeletons();

        const data = await API.get(`api/feed.php?tipo=${this.currentTab}&page=${this.currentPage}`);

        this.removeSkeletons();
        this.loading = false;

        if (data.success) {
            if (data.posts.length === 0 && this.currentPage === 1) {
                this.showEmptyState();
                return;
            }

            data.posts.forEach((post, i) => {
                const html = PostRenderer.render(post);
                const wrapper = document.createElement('div');
                wrapper.innerHTML = html;
                const el = wrapper.firstElementChild;
                el.style.animationDelay = `${i * 0.05}s`;
                this.container.appendChild(el);
            });

            this.hasMore = data.has_more;
            this.currentPage++;
        }
    },

    // ─── Infinite Scroll ─────────────────────────────────
    initInfiniteScroll() {
        const sentinel = document.getElementById('scrollSentinel');
        if (!sentinel) return;

        this.observer = new IntersectionObserver((entries) => {
            if (entries[0].isIntersecting && !this.loading && this.hasMore) {
                this.load();
            }
        }, { rootMargin: '200px' });

        this.observer.observe(sentinel);
    },

    showSkeletons() {
        for (let i = 0; i < 3; i++) {
            this.container.insertAdjacentHTML('beforeend', `
                <div class="skeleton-post skeleton-item">
                    <div class="skeleton skeleton-circle skeleton-avatar"></div>
                    <div class="skeleton-lines">
                        <div class="skeleton skeleton-line short"></div>
                        <div class="skeleton skeleton-line long"></div>
                        <div class="skeleton skeleton-line medium"></div>
                    </div>
                </div>
            `);
        }
    },

    removeSkeletons() {
        this.container.querySelectorAll('.skeleton-item').forEach(el => el.remove());
    },

    showEmptyState() {
        this.container.innerHTML = `
            <div class="empty-state">
                <div class="empty-state-icon">📝</div>
                <h3>Nenhum post ainda</h3>
                <p>${this.currentTab === 'seguindo'
                    ? 'Siga outros usuários para ver seus posts aqui.'
                    : 'Não há posts populares no momento.'}</p>
            </div>
        `;
    }
};

// ─── Post Renderer ───────────────────────────────────────
const PostRenderer = {
    render(post) {
        let isStandardRepost = false;
        let reposterName = '';
        let displayPost = post;

        if (post.tipo === 'repost' && post.conteudo === '🔁' && post.post_original) {
            isStandardRepost = true;
            reposterName = post.nome_exibicao || post.usuario;
            displayPost = post.post_original;
        }

        const avatar = displayPost.avatar || 'default_avatar.png';
        const avatarSrc = avatar.startsWith('http') ? avatar : `uploads/${avatar}`;
        const defaultAvatar = `assets/img/default_avatar.png`;
        const name = this.esc(displayPost.nome_exibicao || displayPost.usuario);
        const handle = this.esc(displayPost.usuario);
        const time = timeAgo(displayPost.data_criacao);
        const content = formatContent(displayPost.conteudo);
        const verified = displayPost.verificado ? '<span class="verified-badge" title="Verificado">✓</span>' : '';

        let imageHtml = '';
        if (displayPost.imagem_url) {
            const imgSrc = `uploads/${displayPost.imagem_url}`;
            imageHtml = `
                <div class="post-image" onclick="event.stopPropagation(); openLightbox('${imgSrc}')">
                    <img src="${imgSrc}" alt="Imagem do post" loading="lazy">
                </div>
            `;
        }

        let quoteHtml = '';
        if (displayPost.tipo === 'repost' && displayPost.post_original) {
            const op = displayPost.post_original;
            const opAvatar = op.avatar ? (op.avatar.startsWith('http') ? op.avatar : `uploads/${op.avatar}`) : defaultAvatar;
            quoteHtml = `
                <div class="post-quote" onclick="event.stopPropagation(); window.location='post.php?id=${op.id_post}'">
                    <div class="flex items-center gap-8">
                        <img src="${opAvatar}" onerror="this.src='${defaultAvatar}'" class="avatar-xs">
                        <span class="post-author text-sm">${this.esc(op.nome_exibicao || op.usuario)}</span>
                        <span class="post-username text-sm">@${this.esc(op.usuario)}</span>
                    </div>
                    <div class="post-content">${formatContent(op.conteudo)}</div>
                </div>
            `;
        }

        let repostLabel = '';
        if (isStandardRepost) {
            repostLabel = `<div class="text-sm text-muted mb-8" style="padding-left:60px; display: flex; align-items: center; gap: 6px; font-weight: 600;"><i class="bi bi-repeat"></i> <span>${this.esc(reposterName)} repostou</span></div>`;
        }

        const likeActive = displayPost.curtiu ? 'active' : '';
        const bookmarkActive = displayPost.salvou ? 'active' : '';
        const repostActive = displayPost.repostou ? 'active' : '';

        return `
            ${repostLabel}
            <article class="post-card" data-post-id="${displayPost.id_post}"
                     onclick="window.location='post.php?id=${displayPost.id_post}'">
                <div class="post-header" style="position:relative">
                    <img src="${avatarSrc}" onerror="this.src='${defaultAvatar}'"
                          class="post-avatar ${displayPost.verificado ? 'verified' : ''}"
                          onclick="event.stopPropagation(); window.location='perfil.php?usuario=${handle}'">
                    <div class="post-meta">
                        <div class="post-author-line">
                            <a href="perfil.php?usuario=${handle}" class="post-author" onclick="event.stopPropagation()">${name}</a>
                            ${verified}
                            <span class="post-username">@${handle}</span>
                            <span class="post-time">${time}</span>
                        </div>
                        <div class="post-content">${content}</div>
                        ${imageHtml}
                        ${quoteHtml}
                        <div class="post-actions" onclick="event.stopPropagation()">
                            <button class="post-action-btn comment" onclick="PostActions.toggleComments(${displayPost.id_post})" title="Comentar">
                                <span class="action-icon"><i class="bi bi-chat"></i></span>
                                <span class="action-count">${displayPost.qtd_comentarios || ''}</span>
                            </button>
                            <div class="repost-container">
                                <button class="post-action-btn repost ${repostActive}" onclick="PostActions.repost(this, ${displayPost.id_post})" title="Repostar">
                                    <span class="action-icon"><i class="bi bi-repeat"></i></span>
                                    <span class="action-count">${displayPost.qtd_reposts || ''}</span>
                                </button>
                            </div>
                            <button class="post-action-btn like ${likeActive}" onclick="PostActions.like(this, ${displayPost.id_post})" title="Curtir">
                                <span class="action-icon"><i class="bi ${displayPost.curtiu ? 'bi-heart-fill text-danger' : 'bi-heart'}"></i></span>
                                <span class="action-count">${displayPost.qtd_curtidas || ''}</span>
                            </button>
                            <button class="post-action-btn bookmark ${bookmarkActive}" onclick="PostActions.bookmark(this, ${displayPost.id_post})" title="Salvar">
                                <span class="action-icon"><i class="bi ${displayPost.salvou ? 'bi-bookmark-fill text-primary' : 'bi-bookmark'}"></i></span>
                            </button>
                            <button class="post-action-btn share" onclick="PostActions.share(${displayPost.id_post})" title="Compartilhar">
                                <span class="action-icon"><i class="bi bi-box-arrow-up"></i></span>
                            </button>
                        </div>
                    </div>
                    ${this.renderMenu(displayPost)}
                </div>
            </article>
        `;
    },

    renderMenu(post) {
        const isOwner = post.id_usuario == (window.CURRENT_USER_ID || 0);
        if (!isOwner) return '';

        return `
            <div class="dropdown" onclick="event.stopPropagation()">
                <button class="post-menu-btn" onclick="this.nextElementSibling.classList.toggle('hidden')">⋯</button>
                <div class="dropdown-menu hidden">
                    <button class="dropdown-item danger" onclick="PostActions.delete(${post.id_post})">
                        🗑️ Excluir
                    </button>
                </div>
            </div>
        `;
    },

    esc(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }
};

// Initialize feed when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    Feed.init();
});
