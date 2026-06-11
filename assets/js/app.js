/**
 * CodeConnect — App.js (Core utilities & initialization)
 * Toast system, API wrapper, time formatting, theme toggle, etc.
 */

// ─── CSRF Token ──────────────────────────────────────────
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || '';

// ─── API Wrapper ─────────────────────────────────────────
const API = {
    async get(url) {
        try {
            const res = await fetch(url, {
                headers: { 'X-Csrf-Token': CSRF_TOKEN }
            });
            return await res.json();
        } catch (e) {
            console.error('API GET error:', e);
            return { success: false, erro: 'Erro de conexão.' };
        }
    },

    async post(url, data = {}) {
        try {
            let body;
            let headers = { 'X-Csrf-Token': CSRF_TOKEN };

            if (data instanceof FormData) {
                data.append('csrf_token', CSRF_TOKEN);
                body = data;
            } else {
                headers['Content-Type'] = 'application/x-www-form-urlencoded';
                data.csrf_token = CSRF_TOKEN;
                body = new URLSearchParams(data).toString();
            }

            const res = await fetch(url, { method: 'POST', headers, body });
            return await res.json();
        } catch (e) {
            console.error('API POST error:', e);
            return { success: false, erro: 'Erro de conexão.' };
        }
    },

    async delete(url, data = {}) {
        try {
            data.csrf_token = CSRF_TOKEN;
            const res = await fetch(url, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Csrf-Token': CSRF_TOKEN
                },
                body: new URLSearchParams(data).toString()
            });
            return await res.json();
        } catch (e) {
            console.error('API DELETE error:', e);
            return { success: false, erro: 'Erro de conexão.' };
        }
    }
};

// ─── Toast Notification System ───────────────────────────
const Toast = {
    container: null,

    init() {
        if (this.container) return;
        this.container = document.createElement('div');
        this.container.className = 'toast-container';
        document.body.appendChild(this.container);
    },

    show(message, type = 'info', duration = 3000) {
        this.init();

        const icons = {
            success: '✓',
            error: '✕',
            warning: '⚠',
            info: 'ℹ'
        };

        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.innerHTML = `
            <span class="toast-icon">${icons[type] || icons.info}</span>
            <span>${message}</span>
        `;

        this.container.appendChild(toast);

        setTimeout(() => {
            toast.classList.add('toast-dismiss');
            setTimeout(() => toast.remove(), 300);
        }, duration);
    },

    success(msg) { this.show(msg, 'success'); },
    error(msg) { this.show(msg, 'error'); },
    warning(msg) { this.show(msg, 'warning'); },
    info(msg) { this.show(msg, 'info'); }
};

// ─── Time Formatting ─────────────────────────────────────
function timeAgo(dateStr) {
    const date = new Date(dateStr);
    const now = new Date();
    const diff = Math.floor((now - date) / 1000);

    if (diff < 5) return 'agora';
    if (diff < 60) return `${diff}s`;
    if (diff < 3600) return `${Math.floor(diff / 60)}min`;
    if (diff < 86400) return `${Math.floor(diff / 3600)}h`;
    if (diff < 604800) return `${Math.floor(diff / 86400)}d`;

    // Format as "12 jan", "5 mar" etc.
    const months = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun',
                    'jul', 'ago', 'set', 'out', 'nov', 'dez'];
    const day = date.getDate();
    const month = months[date.getMonth()];

    if (date.getFullYear() === now.getFullYear()) {
        return `${day} ${month}`;
    }
    return `${day} ${month} ${date.getFullYear()}`;
}

// ─── Debounce ────────────────────────────────────────────
function debounce(fn, ms = 500) {
    let timer;
    return function (...args) {
        clearTimeout(timer);
        timer = setTimeout(() => fn.apply(this, args), ms);
    };
}

// ─── Content Formatting (hashtags, mentions, code) ───────
function formatContent(text) {
    if (!text) return '';
    // Escape HTML
    let safe = text.replace(/&/g, '&amp;')
                   .replace(/</g, '&lt;')
                   .replace(/>/g, '&gt;');

    // Inline code: `code`
    safe = safe.replace(/`([^`]+)`/g, '<code>$1</code>');

    // Hashtags
    safe = safe.replace(/#([a-zA-Z0-9_\u00C0-\u024F]+)/g,
        '<a href="explorar.php?hashtag=$1" class="hashtag" onclick="event.stopPropagation()">#$1</a>');

    // Mentions
    safe = safe.replace(/@([a-zA-Z0-9_]+)/g,
        '<a href="perfil.php?usuario=$1" class="mention" onclick="event.stopPropagation()">@$1</a>');

    // Line breaks
    safe = safe.replace(/\n/g, '<br>');

    return safe;
}

// ─── Theme Toggle ────────────────────────────────────────
const ThemeManager = {
    init() {
        const saved = localStorage.getItem('theme');
        if (saved) {
            document.documentElement.setAttribute('data-theme', saved);
        } else if (window.matchMedia('(prefers-color-scheme: light)').matches) {
            document.documentElement.setAttribute('data-theme', 'light');
        }
    },

    toggle() {
        const current = document.documentElement.getAttribute('data-theme') || 'dark';
        const next = current === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        localStorage.setItem('theme', next);
        return next;
    },

    get current() {
        return document.documentElement.getAttribute('data-theme') || 'dark';
    }
};

// ─── Scroll to Top Button ────────────────────────────────
function initScrollToTop() {
    const btn = document.getElementById('scrollTopBtn');
    if (!btn) return;

    window.addEventListener('scroll', () => {
        if (window.scrollY > 300) {
            btn.classList.add('visible');
        } else {
            btn.classList.remove('visible');
        }
    });

    btn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
}

// ─── Mobile Menu Toggle ──────────────────────────────────
function initMobileMenu() {
    const toggle = document.getElementById('mobileNavToggle');
    const sidebar = document.querySelector('.sidebar-left');
    const overlay = document.getElementById('mobileDrawerOverlay');

    if (!toggle || !sidebar) return;

    toggle.addEventListener('click', () => {
        sidebar.classList.toggle('mobile-open');
        if (overlay) overlay.classList.toggle('active');
    });

    if (overlay) {
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('mobile-open');
            overlay.classList.remove('active');
        });
    }
}

// ─── Notification Badge Polling ──────────────────────────
let notifInterval = null;

function initNotificationPolling() {
    updateNotificationBadge();
    notifInterval = setInterval(updateNotificationBadge, 30000);
}

async function updateNotificationBadge() {
    try {
        const data = await API.get('api/notificacoes.php?count=1');
        if (data.success) {
            const badges = document.querySelectorAll('.notif-badge-count');
            badges.forEach(badge => {
                if (data.count > 0) {
                    badge.textContent = data.count > 99 ? '99+' : data.count;
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }
            });
        }
    } catch (e) {
        // Silently fail
    }
}

// ─── Lightbox ────────────────────────────────────────────
function openLightbox(src) {
    const existing = document.querySelector('.lightbox');
    if (existing) existing.remove();

    const lightbox = document.createElement('div');
    lightbox.className = 'lightbox';
    lightbox.innerHTML = `
        <button class="lightbox-close" onclick="this.parentElement.remove()">✕</button>
        <img src="${src}" alt="Imagem expandida">
    `;
    lightbox.addEventListener('click', (e) => {
        if (e.target === lightbox) lightbox.remove();
    });
    document.body.appendChild(lightbox);
}

// ─── Modal Helpers ───────────────────────────────────────
function openModal(id) {
    const modal = document.getElementById(id);
    if (modal) modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeModal(id) {
    const modal = document.getElementById(id);
    if (modal) modal.classList.add('hidden');
    document.body.style.overflow = '';
}

// Close modal on overlay click
document.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.add('hidden');
        document.body.style.overflow = '';
    }
});

// Close modal on Escape key
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay:not(.hidden)').forEach(m => {
            m.classList.add('hidden');
        });
        document.body.style.overflow = '';

        // Close lightbox
        document.querySelectorAll('.lightbox').forEach(l => l.remove());
    }
});

// ─── Copy to Clipboard ───────────────────────────────────
async function copyToClipboard(text) {
    try {
        await navigator.clipboard.writeText(text);
        Toast.success('Link copiado!');
    } catch {
        // Fallback
        const ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        ta.remove();
        Toast.success('Link copiado!');
    }
}

// ─── Initialize on DOM Ready ─────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    ThemeManager.init();
    initScrollToTop();
    initMobileMenu();

    // Only poll notifications if user is logged in
    if (document.querySelector('.sidebar-left')) {
        initNotificationPolling();
    }
});
