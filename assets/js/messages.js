/**
 * CodeConnect — Messages.js
 * Direct messages: conversation list, chat, send
 */

const Messages = {
    activeContactId: null,
    pollInterval: null,

    init() {
        this.loadConversations();
        this.initNewConversation();
        this.initSend();
    },

    // ─── Load Conversations ──────────────────────────────
    async loadConversations() {
        const list = document.getElementById('conversationsList');
        if (!list) return;

        const data = await API.get('api/mensagens.php');

        if (data.success && data.conversas) {
            if (data.conversas.length === 0) {
                list.innerHTML = `
                    <div class="empty-state" style="padding:40px 20px">
                        <div class="empty-state-icon">💬</div>
                        <h3>Nenhuma conversa</h3>
                        <p>Inicie uma conversa com alguém!</p>
                    </div>
                `;
                return;
            }

            list.innerHTML = '';
            data.conversas.forEach(conv => {
                const avatar = conv.avatar || 'default_avatar.png';
                const avatarSrc = avatar.startsWith('http') ? avatar : `uploads/${avatar}`;
                const name = conv.nome_exibicao || conv.usuario;
                const time = timeAgo(conv.ultima_data);
                const unread = conv.nao_lidas > 0 ? '<div class="conversation-unread"></div>' : '';
                const active = conv.contact_id == this.activeContactId ? 'active' : '';

                list.insertAdjacentHTML('beforeend', `
                    <div class="conversation-item ${active}" onclick="Messages.openChat(${conv.contact_id}, '${name}', '${avatarSrc}')"
                         data-contact-id="${conv.contact_id}">
                        <img src="${avatarSrc}" onerror="this.src='assets/img/default_avatar.png'" class="avatar-md">
                        <div class="conversation-info">
                            <div class="conversation-name">${name}</div>
                            <div class="conversation-preview">${conv.ultima_mensagem || ''}</div>
                        </div>
                        <div class="flex flex-col items-center gap-8">
                            <span class="conversation-time">${time}</span>
                            ${unread}
                        </div>
                    </div>
                `);
            });
        }
    },

    // ─── Open Chat ───────────────────────────────────────
    async openChat(contactId, name, avatarSrc) {
        this.activeContactId = contactId;

        // Update active state
        document.querySelectorAll('.conversation-item').forEach(el => {
            el.classList.toggle('active', el.dataset.contactId == contactId);
        });

        // Update chat header
        const header = document.getElementById('chatHeader');
        if (header) {
            header.innerHTML = `
                <img src="${avatarSrc}" onerror="this.src='assets/img/default_avatar.png'" class="avatar-md">
                <div>
                    <div class="font-bold">${name}</div>
                </div>
            `;
        }

        // Show chat area
        const chatArea = document.getElementById('chatArea');
        if (chatArea) chatArea.classList.remove('hidden');

        // Load messages
        await this.loadMessages();

        // Start polling
        this.startPolling();
    },

    async loadMessages() {
        const container = document.getElementById('chatMessages');
        if (!container || !this.activeContactId) return;

        const data = await API.get(`api/mensagens.php?usuario=${this.activeContactId}`);

        if (data.success && data.mensagens) {
            container.innerHTML = '';
            data.mensagens.forEach(msg => {
                const isSent = msg.id_remetente == window.CURRENT_USER_ID;
                const time = timeAgo(msg.data_envio);

                container.insertAdjacentHTML('beforeend', `
                    <div class="chat-bubble ${isSent ? 'sent' : 'received'}">
                        ${msg.conteudo}
                        <div class="chat-bubble-time">${time}</div>
                    </div>
                `);
            });

            // Scroll to bottom
            container.scrollTop = container.scrollHeight;
        }
    },

    // ─── Send Message ────────────────────────────────────
    initSend() {
        const input = document.getElementById('chatInput');
        const sendBtn = document.getElementById('chatSendBtn');

        if (input) {
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    this.send();
                }
            });
        }

        if (sendBtn) {
            sendBtn.addEventListener('click', () => this.send());
        }
    },

    async send() {
        const input = document.getElementById('chatInput');
        if (!input || !this.activeContactId) return;

        const conteudo = input.value.trim();
        if (!conteudo) return;

        input.value = '';

        // Optimistic: add message to chat
        const container = document.getElementById('chatMessages');
        if (container) {
            container.insertAdjacentHTML('beforeend', `
                <div class="chat-bubble sent">
                    ${conteudo}
                    <div class="chat-bubble-time">agora</div>
                </div>
            `);
            container.scrollTop = container.scrollHeight;
        }

        const data = await API.post('api/mensagens.php', {
            id_destinatario: this.activeContactId,
            conteudo: conteudo
        });

        if (!data.success) {
            Toast.error(data.erro || 'Erro ao enviar mensagem.');
        }
    },

    // ─── Polling ─────────────────────────────────────────
    startPolling() {
        this.stopPolling();
        this.pollInterval = setInterval(() => {
            if (this.activeContactId && document.hasFocus()) {
                this.loadMessages();
            }
        }, 5000);
    },

    stopPolling() {
        if (this.pollInterval) {
            clearInterval(this.pollInterval);
            this.pollInterval = null;
        }
    },

    // ─── New Conversation ────────────────────────────────
    initNewConversation() {
        const searchInput = document.getElementById('dmSearchInput');
        if (!searchInput) return;

        searchInput.addEventListener('input', debounce(async (e) => {
            const query = e.target.value.trim();
            const results = document.getElementById('dmSearchResults');
            if (!results) return;

            if (query.length < 1) {
                results.innerHTML = '';
                results.classList.add('hidden');
                return;
            }

            const data = await API.get(`api/buscar.php?q=${encodeURIComponent(query)}&type=usuarios`);

            if (data.success && data.results.length > 0) {
                results.innerHTML = '';
                results.classList.remove('hidden');

                data.results.forEach(user => {
                    const avatar = user.avatar || 'default_avatar.png';
                    const avatarSrc = avatar.startsWith('http') ? avatar : `uploads/${avatar}`;
                    results.insertAdjacentHTML('beforeend', `
                        <div class="sidebar-card-item" onclick="Messages.openChat(${user.id}, '${user.nome_exibicao || user.usuario}', '${avatarSrc}'); document.getElementById('dmSearchResults').classList.add('hidden'); document.getElementById('dmSearchInput').value = '';">
                            <img src="${avatarSrc}" onerror="this.src='assets/img/default_avatar.png'" class="avatar-sm">
                            <div>
                                <div class="font-semibold">${user.nome_exibicao || user.usuario}</div>
                                <div class="text-sm text-muted">@${user.usuario}</div>
                            </div>
                        </div>
                    `);
                });
            } else {
                results.innerHTML = '<p class="text-muted text-sm" style="padding:12px">Nenhum resultado.</p>';
                results.classList.remove('hidden');
            }
        }, 300));
    }
};

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('conversationsList')) {
        Messages.init();
    }
});
