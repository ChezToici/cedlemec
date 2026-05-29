// admin/assets/js/dashboard.js

window.DashboardModule = (() => {
    const $ = (selector) => document.querySelector(selector);

    let refreshTimer = null;

    async function load() {
        try {
            const [statsRes, usersRes, publicationsRes] = await Promise.all([
                API.get('get_email_stats'),
                API.get('get_users'),
                API.get('get_publications')
            ]);

            const stats = statsRes.stats || {};
            const users = usersRes.users || [];
            const publications = publicationsRes.publications || [];

            renderHero(stats);
            renderKpis(stats, users, publications);
            renderActivity(stats.events_preview || []);
            renderSystem(stats);
            renderRecentPublications(publications);
            renderRecentUsers(users);

            startAutoRefresh();
        } catch (e) {
            UI.notice('Erreur dashboard : ' + e.message, 'error');
        }
    }

    function renderHero(stats) {
        const rateLimit = stats.rate_limit || {};
        const provider = String(stats.provider || '-').toUpperCase();

        setText('#dashboardActiveProvider', provider);
        setText('#dashboardServerTime', new Date().toLocaleTimeString('fr-FR'));
        setText('#dashboardSentToday', stats.sent_today || 0);
        setText('#dashboardSentTrend', `${stats.sent_hour || 0} envoyé(s) cette heure`);

        const global = $('#dashboardGlobalStatus');
        if (global) {
            global.classList.remove('success', 'warning', 'danger', 'neutral');

            if (rateLimit.active) {
                global.textContent = 'Provider limité';
                global.classList.add('danger');
            } else if ((stats.failed || 0) > 0 || (stats.blocked || 0) > 0) {
                global.textContent = 'Activité dégradée';
                global.classList.add('warning');
            } else {
                global.textContent = 'Système opérationnel';
                global.classList.add('success');
            }
        }
    }

    function renderKpis(stats, users, publications) {
        setText('#dashboardStatSent', stats.sent_today || 0);
        setText('#dashboardStatQueued', stats.queued || 0);
        setText('#dashboardStatFailed', stats.failed || 0);
        setText('#dashboardStatUsers', Array.isArray(users) ? users.length : 0);
        setText('#dashboardStatPublications', Array.isArray(publications) ? publications.length : 0);
        setText('#dashboardStatProvider', String(stats.provider || '-').toUpperCase());
    }

    function renderActivity(events) {
        const box = $('#dashboardActivityFeed');
        if (!box) return;

        if (!Array.isArray(events) || events.length === 0) {
            box.innerHTML = `
                <div class="dashboard-feed-item">
                    <span class="dashboard-feed-time">--:--</span>
                    <span class="dashboard-feed-badge neutral">INFO</span>
                    <div class="dashboard-feed-content">Aucune activité récente.</div>
                </div>
            `;
            return;
        }

        box.innerHTML = events.slice(0, 8).map(event => {
            const status = String(event.status || 'info').toLowerCase();
            const badgeClass = mapFeedBadge(status);
            const badgeLabel = escapeHtml(status.toUpperCase());
            const time = formatEventTime(event.created_at || '');
            const provider = escapeHtml(String(event.provider || '-').toUpperCase());
            const email = escapeHtml(event.email || '-');
            const error = event.error ? ` — ${escapeHtml(cleanError(event.error))}` : '';

            return `
                <div class="dashboard-feed-item">
                    <span class="dashboard-feed-time">${time}</span>
                    <span class="dashboard-feed-badge ${badgeClass}">${badgeLabel}</span>
                    <div class="dashboard-feed-content">${email} • ${provider}${error}</div>
                </div>
            `;
        }).join('');
    }

    function renderSystem(stats) {
        const queueStatus = stats.queue_status || {};
        const rateLimit = stats.rate_limit || {};
        const system = stats.system || {};
        const events = stats.events_preview || [];

        const lastErrorEvent = Array.isArray(events)
            ? events.find(event => ['failed', 'blocked', 'retry'].includes(String(event.status || '').toLowerCase()))
            : null;

        setText('#dashboardQueueStatus', queueStatus.message || 'Active');
        setText(
            '#dashboardRateLimit',
            rateLimit.active ? 'Actif' : 'Aucun'
        );
        setText(
            '#dashboardLastError',
            lastErrorEvent ? truncate(cleanError(lastErrorEvent.error || '-'), 90) : '-'
        );
        setText('#dashboardCronLastRun', system.cron_last_run || stats.updated_at || '-');
        setText('#dashboardWorkerStatus', system.queue_workers || 0);
        setText('#dashboardCooldown', rateLimit.active ? formatSeconds(rateLimit.remaining_seconds || 0) : '0s');
    }

    function renderRecentPublications(publications) {
        const tbody = $('#dashboardPublicationsBody');
        if (!tbody) return;

        if (!Array.isArray(publications) || publications.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="3" class="table-empty">
                        Aucune publication récente.
                    </td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = publications.slice(0, 5).map(pub => `
            <tr>
                <td>${escapeHtml(pub.internal_title || '-')}</td>
                <td>${escapeHtml(pub.subject || '-')}</td>
                <td>${escapeHtml(formatDate(pub.created_at || '-'))}</td>
            </tr>
        `).join('');
    }

    function renderRecentUsers(users) {
        const tbody = $('#dashboardUsersBody');
        if (!tbody) return;

        if (!Array.isArray(users) || users.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="2" class="table-empty">
                        Aucun utilisateur récent.
                    </td>
                </tr>
            `;
            return;
        }

        const sorted = [...users].sort((a, b) =>
            String(b.created_at || '').localeCompare(String(a.created_at || ''))
        );

        tbody.innerHTML = sorted.slice(0, 5).map(user => `
            <tr>
                <td>${escapeHtml(user.email || '-')}</td>
                <td>${escapeHtml(formatDate(user.created_at || '-'))}</td>
            </tr>
        `).join('');
    }

    function bindQuickActions() {
        document.querySelectorAll('[data-go-tab]').forEach(btn => {
            btn.addEventListener('click', () => {
                const tab = btn.getAttribute('data-go-tab');
                if (!tab) return;

                const sidebarBtn = document.querySelector(`[data-tab="${tab}"]`);
                if (sidebarBtn) {
                    sidebarBtn.click();
                }
            });
        });
    }

    function startAutoRefresh() {
        stopAutoRefresh();

        refreshTimer = setInterval(() => {
            const tab = $('#tab-dashboard');

            if (tab && !tab.classList.contains('hidden')) {
                load();
            }
        }, 10000);
    }

    function stopAutoRefresh() {
        if (refreshTimer) {
            clearInterval(refreshTimer);
            refreshTimer = null;
        }
    }

    function mapFeedBadge(status) {
        if (status === 'sent') return 'success';
        if (status === 'failed' || status === 'blocked') return 'danger';
        if (status === 'retry') return 'warning';
        return 'neutral';
    }

    function cleanError(value) {
        const text = String(value || '').trim();
        if (!text) return '';
        return text.replaceAll('\n', ' ').replaceAll('\r', ' ').trim();
    }

    function truncate(value, length) {
        const text = String(value || '');
        return text.length > length ? text.slice(0, length - 1) + '…' : text;
    }

    function formatDate(value) {
        if (!value || value === '-') return '-';

        const d = new Date(String(value).replace(' ', 'T'));
        if (Number.isNaN(d.getTime())) return value;

        return d.toLocaleString('fr-FR', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    function formatEventTime(value) {
        if (!value) return '--:--';

        const d = new Date(String(value).replace(' ', 'T'));
        if (Number.isNaN(d.getTime())) return value;

        return d.toLocaleTimeString('fr-FR', {
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    function formatSeconds(seconds) {
        seconds = Number(seconds || 0);

        const h = Math.floor(seconds / 3600);
        const m = Math.floor((seconds % 3600) / 60);
        const s = seconds % 60;

        if (h > 0) return `${h}h ${m}m`;
        if (m > 0) return `${m}m ${s}s`;
        return `${s}s`;
    }

    function setText(selector, value) {
        const el = $(selector);
        if (el) {
            el.textContent = value;
        }
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function init() {
        $('#dashboardRefreshBtn')?.addEventListener('click', load);
        bindQuickActions();
    }

    return {
        init,
        load
    };
})();