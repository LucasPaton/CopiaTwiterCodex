/**
 * CodeConnect — Post.js
 * Post interactions: like, repost, bookmark, delete, share, comments
 */

const PostActions = {
    // ─── Like Toggle (Optimistic UI) ─────────────────────
    async like(btn, postId) {
        const icon = btn.querySelector('.action-icon');
        const iconInner = icon ? icon.querySelector('i') : null;
        const count = btn.querySelector('.action-count');
        const wasActive = btn.classList.contains('active');

        // Optimistic update
        btn.classList.toggle('active');
        if (iconInner) {
            iconInner.className = wasActive ? 'bi bi-heart' : 'bi bi-heart-fill text-danger';
        } else if (icon) {
            icon.textContent = wasActive ? '🤍' : '❤️';
        }
        if (!wasActive && icon) icon.style.animation = 'heartPulse 0.4s ease';

        let current = parseInt(count ? count.textContent : 0) || 0;
        if (count) {
            count.textContent = wasActive ? (current - 1 || '') : (current + 1);
        }

        const data = await API.post('api/curtir.php', { id_post: postId });

        if (!data.success) {
            // Revert on failure
            btn.classList.toggle('active');
            if (iconInner) {
                iconInner.className = wasActive ? 'bi bi-heart-fill text-danger' : 'bi bi-heart';
            } else if (icon) {
                icon.textContent = wasActive ? '❤️' : '🤍';
            }
            if (count) {
                count.textContent = current || '';
            }
            Toast.error('Erro ao curtir.');
        } else {
            if (count) {
                count.textContent = data.total || '';
            }
        }

        if (icon) {
            setTimeout(() => icon.style.animation = '', 400);
        }
    },

    // ─── Repost (Twitter/X Style Popover Dropdown) ──────
    repost(btn, postId) {
        if (window.event) window.event.stopPropagation();
        
        // 1. Prevent self-reposting (immediate feedback check)
        const postCard = btn.closest('.post-card');
        if (postCard) {
            const authorLink = postCard.querySelector('.post-author');
            if (authorLink) {
                const href = authorLink.getAttribute('href') || '';
                const match = href.match(/usuario=([^&]+)/);
                const handle = match ? match[1] : '';
                if (handle && handle === window.CURRENT_USER_HANDLE) {
                    Toast.error('Você não pode repostar sua própria publicação.');
                    return;
                }
            }
        }
        
        // Close any other open repost menus first
        document.querySelectorAll('.repost-dropdown').forEach(m => m.remove());

        const container = btn.closest('.repost-container');
        if (!container) return;

        const isActive = btn.classList.contains('active');
        
        const menuHtml = `
            <div class="repost-dropdown" onclick="event.stopPropagation()">
                <button class="repost-dropdown-item repost-btn" onclick="PostActions.handleStandardToggle(this, ${postId})">
                    <i class="bi ${isActive ? 'bi-x-circle text-danger' : 'bi-repeat'}"></i>
                    <span>${isActive ? 'Desfazer Repost' : 'Repostar'}</span>
                </button>
                <button class="repost-dropdown-item quote-btn" onclick="PostActions.handleQuoteClick(this, ${postId})">
                    <i class="bi bi-pencil-square"></i>
                    <span>Repost com comentário</span>
                </button>
            </div>
        `;
        
        container.insertAdjacentHTML('beforeend', menuHtml);
    },

    async handleStandardToggle(menuBtn, postId) {
        const container = menuBtn.closest('.repost-container');
        if (!container) return;
        const btn = container.querySelector('.post-action-btn.repost');
        if (!btn) return;

        const menu = menuBtn.closest('.repost-dropdown');
        if (menu) menu.remove();

        const count = btn.querySelector('.action-count');
        const wasActive = btn.classList.contains('active');

        btn.classList.toggle('active');
        let current = parseInt(count.textContent) || 0;
        count.textContent = wasActive ? (current - 1 || '') : (current + 1);

        const data = await API.post('api/repost.php', { id_post: postId });
        if (!data.success) {
            btn.classList.toggle('active');
            count.textContent = current || '';
            Toast.error(data.erro || 'Erro ao processar repost.');
        } else {
            count.textContent = data.total || '';
            Toast.success(data.action === 'repostou' ? 'Repostado!' : 'Repost removido!');
            if (typeof Feed !== 'undefined' && Feed.container) {
                Feed.currentPage = 1;
                Feed.hasMore = true;
                Feed.container.innerHTML = '';
                Feed.load();
            }
        }
    },

    async handleQuoteClick(menuBtn, postId) {
        const menu = menuBtn.closest('.repost-dropdown');
        if (menu) menu.remove();

        let avatar = 'assets/img/default_avatar.png';
        let name = '';
        let handle = '';
        let time = '';
        let content = '';
        let imageUrl = '';

        const postCard = menuBtn.closest('.post-card') || document.querySelector(`[data-post-id="${postId}"]`);
        if (postCard) {
            const avatarEl = postCard.querySelector('.post-avatar') || postCard.querySelector('.avatar-sm');
            if (avatarEl) avatar = avatarEl.src;
            
            const authorEl = postCard.querySelector('.post-author');
            if (authorEl) name = authorEl.textContent.trim();
            
            const handleEl = postCard.querySelector('.post-username');
            if (handleEl) handle = handleEl.textContent.trim();
            
            const timeEl = postCard.querySelector('.post-time');
            if (timeEl) time = timeEl.textContent.trim();
            
            const contentEl = postCard.querySelector('.post-content');
            if (contentEl) content = contentEl.innerHTML;

            const imgEl = postCard.querySelector('.post-image img');
            if (imgEl) imageUrl = imgEl.src;
        } else {
            // Fallback for single post page (post.php)
            const mainAvatar = document.querySelector('.main-content .post-avatar');
            if (mainAvatar) avatar = mainAvatar.src;

            const mainAuthor = document.querySelector('.main-content .post-author');
            if (mainAuthor) name = mainAuthor.textContent.trim();

            const mainHandle = document.querySelector('.main-content .post-username');
            if (mainHandle) handle = mainHandle.textContent.trim();

            const mainTime = document.querySelector('.main-content .text-muted.text-sm');
            if (mainTime) time = mainTime.textContent.trim();

            const mainContent = document.getElementById('expandedPostContent') || document.querySelector('.main-content .post-content');
            if (mainContent) content = mainContent.innerHTML;

            const mainImg = document.querySelector('.main-content .post-image img');
            if (mainImg) imageUrl = mainImg.src;
        }

        // Remove any existing quote modal first to prevent duplication
        const oldModal = document.getElementById('quoteModal');
        if (oldModal) oldModal.remove();

        const myAvatar = window.CURRENT_USER_AVATAR || 'assets/img/default_avatar.png';

        const imageMarkup = imageUrl ? `
            <div class="quote-frame-image" style="margin-top: 8px; border-radius: 12px; overflow: hidden; max-height: 150px;">
                <img src="${imageUrl}" style="width: 100%; height: 100%; object-fit: cover;">
            </div>
        ` : '';

        const modalHtml = `
            <div class="quote-modal-overlay" id="quoteModal" onclick="PostActions.closeQuoteModal()">
                <div class="quote-modal-card" onclick="event.stopPropagation()">
                    <div class="quote-modal-header">
                        <button class="quote-modal-close" onclick="PostActions.closeQuoteModal()">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                    <div class="quote-modal-body">
                        <div class="quote-composer-row">
                            <img src="${myAvatar}" onerror="this.src='assets/img/default_avatar.png'" class="quote-user-avatar">
                            <div class="quote-composer-main">
                                <textarea id="quoteTextarea" placeholder="Adicionar um comentário..." maxlength="280" rows="3"></textarea>
                                
                                <!-- Boxed frame for original post -->
                                <div class="quote-post-frame">
                                    <div class="quote-frame-header">
                                        <img src="${avatar}" onerror="this.src='assets/img/default_avatar.png'" class="quote-frame-avatar">
                                        <span class="quote-frame-name">${name}</span>
                                        <span class="quote-frame-handle">${handle}</span>
                                        <span class="quote-frame-dot">·</span>
                                        <span class="quote-frame-time">${time}</span>
                                    </div>
                                    <div class="quote-frame-content">${content}</div>
                                    ${imageMarkup}
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="quote-modal-footer">
                        <div class="quote-footer-left">
                            <div class="quote-audience-info">
                                <i class="bi bi-globe"></i>
                                <span>Qualquer pessoa pode responder</span>
                            </div>
                            <div class="quote-composer-toolbar">
                                <button class="toolbar-btn" type="button"><i class="bi bi-image"></i></button>
                                <button class="toolbar-btn" type="button"><i class="bi bi-filetype-gif"></i></button>
                                <button class="toolbar-btn" type="button"><i class="bi bi-bar-chart"></i></button>
                                <button class="toolbar-btn" type="button"><i class="bi bi-emoji-smile"></i></button>
                                <button class="toolbar-btn" type="button"><i class="bi bi-calendar-event"></i></button>
                                <button class="toolbar-btn" type="button"><i class="bi bi-geo-alt"></i></button>
                            </div>
                        </div>
                        <div class="quote-footer-right">
                            <div class="char-counter" id="quoteCharCounter">280</div>
                            <button class="btn btn-primary btn-postar" id="btnSubmitQuote" onclick="PostActions.submitQuote(${postId})">Postar</button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        document.body.insertAdjacentHTML('beforeend', modalHtml);

        const textarea = document.getElementById('quoteTextarea');
        if (textarea) {
            textarea.focus();
            textarea.addEventListener('input', () => {
                const remaining = 280 - textarea.value.length;
                const counter = document.getElementById('quoteCharCounter');
                if (counter) {
                    counter.textContent = remaining;
                    if (remaining < 20) {
                        counter.classList.add('warning');
                    } else {
                        counter.classList.remove('warning');
                    }
                }
            });
        }
    },

    closeQuoteModal() {
        const modal = document.getElementById('quoteModal');
        if (modal) {
            modal.style.animation = 'fadeIn 0.2s ease reverse forwards';
            setTimeout(() => modal.remove(), 200);
        }
    },

    async submitQuote(postId) {
        const textarea = document.getElementById('quoteTextarea');
        const btn = document.getElementById('btnSubmitQuote');
        if (!textarea || !btn) return;

        const comment = textarea.value.trim();
        if (comment.length === 0) {
            Toast.error("A citação não pode ter um comentário em branco.");
            return;
        }

        btn.disabled = true;
        btn.textContent = 'Postando...';

        const data = await API.post('api/post.php', {
            conteudo: comment,
            tipo: 'repost',
            id_post_original: postId
        });

        if (data.success) {
            Toast.success('Citação publicada!');
            PostActions.closeQuoteModal();
            if (typeof Feed !== 'undefined' && Feed.container) {
                Feed.currentPage = 1;
                Feed.hasMore = true;
                Feed.container.innerHTML = '';
                Feed.load();
            } else {
                location.reload();
            }
        } else {
            btn.disabled = false;
            btn.textContent = 'Postar';
            Toast.error(data.erro || 'Erro ao citar post.');
        }
    },

    // ─── Bookmark Toggle (Optimistic UI) ─────────────────
    async bookmark(btn, postId) {
        const icon = btn.querySelector('.action-icon');
        const iconInner = icon ? icon.querySelector('i') : null;
        const wasActive = btn.classList.contains('active');

        btn.classList.toggle('active');
        if (iconInner) {
            iconInner.className = wasActive ? 'bi bi-bookmark' : 'bi bi-bookmark-fill text-primary';
        } else if (icon) {
            icon.textContent = wasActive ? '📑' : '🔖';
        }

        const data = await API.post('api/bookmark.php', { id_post: postId });

        if (!data.success) {
            btn.classList.toggle('active');
            if (iconInner) {
                iconInner.className = wasActive ? 'bi bi-bookmark-fill text-primary' : 'bi bi-bookmark';
            } else if (icon) {
                icon.textContent = wasActive ? '🔖' : '📑';
            }
            Toast.error('Erro ao salvar.');
        } else {
            Toast.info(data.action === 'salvou' ? 'Salvo nos favoritos!' : 'Removido dos favoritos.');
        }
    },

    // ─── Share (Copy link) ───────────────────────────────
    share(postId) {
        const url = `${window.location.origin}/CopiaTwiter/post.php?id=${postId}`;
        copyToClipboard(url);
    },

    // ─── Delete ──────────────────────────────────────────
    async delete(postId) {
        if (!confirm('Tem certeza que deseja excluir este post?')) return;

        const data = await API.delete('api/post.php', { id_post: postId });

        if (data.success) {
            const el = document.querySelector(`[data-post-id="${postId}"]`);
            if (el) {
                el.style.animation = 'fadeIn 0.3s ease reverse forwards';
                setTimeout(() => el.remove(), 300);
            }
            Toast.success('Post excluído.');
        } else {
            Toast.error(data.erro || 'Erro ao excluir.');
        }
    },

    // ─── Comments ────────────────────────────────────────
    async toggleComments(postId) {
        const postEl = document.querySelector(`[data-post-id="${postId}"]`);
        if (!postEl) return;

        const existing = postEl.querySelector('.comments-section');
        if (existing) {
            existing.remove();
            return;
        }

        const section = document.createElement('div');
        section.className = 'comments-section';
        section.innerHTML = `
            <div class="comment-box">
                <input type="text" class="form-input" placeholder="Escreva um comentário..."
                       id="commentInput_${postId}" maxlength="500">
                <button class="btn btn-primary btn-sm" onclick="PostActions.addComment(${postId})">Enviar</button>
            </div>
            <div class="comments-list" id="commentsList_${postId}">
                <div class="spinner"></div>
            </div>
        `;
        postEl.appendChild(section);

        // Enter to send
        const input = section.querySelector(`#commentInput_${postId}`);
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') PostActions.addComment(postId);
        });
        input.focus();

        // Load comments
        this.loadComments(postId);
    },

    async loadComments(postId, page = 1) {
        const list = document.getElementById(`commentsList_${postId}`);
        if (!list) return;

        const data = await API.get(`api/comentario.php?id_post=${postId}&page=${page}`);

        if (data.success) {
            if (data.comentarios.length === 0 && page === 1) {
                list.innerHTML = '<p class="text-muted text-sm" style="padding:12px 20px">Nenhum comentário ainda.</p>';
                return;
            }

            list.innerHTML = '';
            data.comentarios.forEach(comment => {
                list.insertAdjacentHTML('beforeend', this.renderComment(comment));
            });
        } else {
            list.innerHTML = '<p class="text-muted text-sm" style="padding:12px">Erro ao carregar comentários.</p>';
        }
    },

    renderComment(comment) {
        const avatar = comment.avatar || 'default_avatar.png';
        const avatarSrc = avatar.startsWith('http') ? avatar : `uploads/${avatar}`;
        const name = comment.nome_exibicao || comment.usuario;
        const time = timeAgo(comment.data_criacao);
        const content = formatContent(comment.conteudo);
        const isOwner = comment.id_usuario == (window.CURRENT_USER_ID || 0);
        const deleteBtn = isOwner
            ? `<button class="btn-ghost text-sm text-danger" onclick="event.stopPropagation(); PostActions.deleteComment(${comment.id_comentario}, ${comment.id_post})">Excluir</button>`
            : '';

        return `
            <div class="post-card" style="padding:10px 20px; cursor:default" onclick="event.stopPropagation()">
                <div class="post-header">
                    <img src="${avatarSrc}" onerror="this.src='assets/img/default_avatar.png'" class="avatar-sm">
                    <div class="post-meta">
                        <div class="post-author-line">
                            <a href="perfil.php?usuario=${comment.usuario}" class="post-author text-sm">${name}</a>
                            <span class="post-time text-xs">${time}</span>
                            ${deleteBtn}
                        </div>
                        <div class="post-content text-sm" style="margin-top:2px">${content}</div>
                    </div>
                </div>
            </div>
        `;
    },

    async addComment(postId) {
        const input = document.getElementById(`commentInput_${postId}`);
        if (!input || input.value.trim().length === 0) return;

        const conteudo = input.value.trim();
        input.disabled = true;

        const data = await API.post('api/comentario.php', {
            id_post: postId,
            conteudo: conteudo
        });

        input.disabled = false;

        if (data.success) {
            input.value = '';
            Toast.success('Comentário adicionado!');

            // Add comment to list
            const list = document.getElementById(`commentsList_${postId}`);
            if (list) {
                const placeholder = list.querySelector('.text-muted');
                if (placeholder) placeholder.remove();
                list.insertAdjacentHTML('beforeend', this.renderComment(data.comentario));
            }

            // Update count in actions bar
            const postEl = document.querySelector(`[data-post-id="${postId}"]`);
            if (postEl) {
                const countEl = postEl.querySelector('.post-action-btn.comment .action-count');
                if (countEl) {
                    countEl.textContent = (parseInt(countEl.textContent) || 0) + 1;
                }
            }
        } else {
            Toast.error(data.erro || 'Erro ao comentar.');
        }
    },

    async deleteComment(commentId, postId) {
        if (!confirm('Excluir este comentário?')) return;

        const data = await API.delete('api/comentario.php', { id_comentario: commentId });
        if (data.success) {
            Toast.success('Comentário excluído.');
            this.loadComments(postId);
        } else {
            Toast.error('Erro ao excluir comentário.');
        }
    }
};

// Close dropdowns when clicking outside
document.addEventListener('click', () => {
    document.querySelectorAll('.dropdown-menu:not(.hidden)').forEach(m => {
        m.classList.add('hidden');
    });
    document.querySelectorAll('.repost-dropdown').forEach(m => {
        m.remove();
    });
});
