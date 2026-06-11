/**
 * CodeConnect — Notifications.js
 * Notification list, mark as read, navigation
 */

const Notifications = {
    container: null,
    currentPage: 1,
    loading: false,
    hasMore: true,

    init() {
        this.container = document.getElementById('notificationsList');
        if (!this.container) return;

        this.initMarkAll();
        this.initInfiniteScroll();
        this.load();
    },

    initMarkAll() {
        const btn = document.getElementById('markAllReadBtn');
        if (!btn) return;

        btn.addEventListener('click', async () => {
            const data = await API.post('api/notificacoes.php', { action: 'marcar_todas' });
            if (data.success) {
                document.querySelectorAll('.notification-item.unread').forEach(el => {
                    el.classList.remove('unread');
                });
                updateNotificationBadge();
                Toast.success('Todas marcadas como lidas.');
            }
        });
    },

    initInfiniteScroll() {
        const sentinel = document.getElementById('notifScrollSentinel');
        if (!sentinel) return;

        const observer = new IntersectionObserver((entries) => {
            if (entries[0].isIntersecting && !this.loading && this.hasMore) {
                this.load();
            }
        }, { rootMargin: '200px' });

        observer.observe(sentinel);
    },

    async load() {
        if (this.loading || !this.hasMore) return;
        this.loading = true;

        const data = await API.get(`api/notificacoes.php?page=${this.currentPage}`);
        this.loading = false;

        if (data.success) {
            if (data.notificacoes.length === 0 && this.currentPage === 1) {
                this.container.innerHTML = `
                    <div class="empty-state">
                        <div class="empty-state-icon">🔔</div>
                        <h3>Nenhuma notificação</h3>
                        <p>Quando alguém interagir com você, aparecerá aqui.</p>
                    </div>
                `;
                return;
            }

            data.notificacoes.forEach(notif => {
                this.container.insertAdjacentHTML('beforeend', this.render(notif));
            });

            this.hasMore = data.has_more;
            this.currentPage++;
        }
    },

    render(notif) {
        const avatar = notif.avatar || 'default_avatar.png';
        const avatarSrc = avatar.startsWith('http') ? avatar : `uploads/${avatar}`;
        const name = notif.nome_exibicao || notif.usuario;
        const time = timeAgo(notif.data_criacao);
        const unread = notif.lida == 0 ? 'unread' : '';

        const types = {
            curtida: { icon: '❤️', class: 'like', text: 'curtiu seu post' },
            comentario: { icon: '💬', class: 'comment', text: 'comentou no seu post' },
            repost: { icon: '🔁', class: 'repost', text: 'repostou seu post' },
            seguiu: { icon: '👤', class: 'follow', text: 'começou a seguir você' },
            mencao: { icon: '@', class: 'mention', text: 'mencionou você' }
        };

        const type = types[notif.tipo] || types.curtida;
        const link = notif.id_post ? `post.php?id=${notif.id_post}` : `perfil.php?usuario=${notif.usuario}`;

        return `
            <div class="notification-item ${unread}"
                 onclick="Notifications.markAndGo(${notif.id}, '${link}')"
                 data-notif-id="${notif.id}">
                <div class="notification-icon ${type.class}">${type.icon}</div>
                <img src="${avatarSrc}" onerror="this.src='assets/img/default_avatar.png'" class="avatar-sm">
                <div class="notification-body">
                    <div class="notification-text">
                        <strong>${name}</strong> ${type.text}
                    </div>
                    <div class="notification-time">${time}</div>
                </div>
            </div>
        `;
    },

    async markAndGo(notifId, url) {
        // Mark as read in background
        API.post('api/notificacoes.php', { action: 'marcar_lida', id: notifId });
        window.location = url;
    }
};

document.addEventListener('DOMContentLoaded', () => {
    Notifications.init();
});
