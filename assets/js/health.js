// admin/assets/js/health.js

window.HealthModule = (() => {
    const $ = (selector) => document.querySelector(selector);

    let refreshTimer = null;
    let queuePage = 1;
    const queuePerPage = 50;
    let queueSearch = '';

    async function load() {
        try {
            await Promise.all([
                loadStats(),
                loadQueue()
            ]);

            startAutoRefresh();
        } catch (e) {
            UI.notice(
                'Erreur monitoring : ' + e.message,
                'error'
            );
        }
    }

    async function loadStats() {
        const data = await API.get('get_email_stats');
        const stats = data.stats || {};

        renderTopbar(stats);
        renderKpis(stats);
        renderLiveEvents(stats.events_preview || []);
        renderProviders(stats);
        renderSystemHealth(stats);
    }

    async function loadQueue() {
        const data = await API.get('get_queue', {
            page: queuePage,
            per_page: queuePerPage,
            search: queueSearch
        });

        const items = data.queue || [];
        const pagination = data.pagination || {};

        renderQueueTable(items, pagination);
    }

    function renderTopbar(stats) {
        const queueStatus = stats.queue_status || {};
        const rateLimit = stats.rate_limit || {};

        setText('#monitorQueueStatus', queueStatus.message || 'Active');
        setText('#monitorActiveProvider', (stats.provider || '-').toUpperCase());
        setText('#monitorSentToday', stats.sent_today || 0);
        setText('#monitorServerTime', new Date().toLocaleTimeString('fr-FR'));

        const globalStatus = $('#monitorGlobalStatus');
        const statusPill = globalStatus?.closest('.monitor-pill');

        if (globalStatus) {
            if (rateLimit.active) {
                globalStatus.textContent = 'PROVIDER BLOCKED';
            } else if ((stats.failed || 0) > 0 || (stats.blocked || 0) > 0) {
                globalStatus.textContent = 'DEGRADED';
            } else {
                globalStatus.textContent = 'SYSTEM HEALTHY';
            }
        }

        if (statusPill) {
            statusPill.classList.remove('success', 'warning', 'danger', 'info', 'neutral');

            if (rateLimit.active) {
                statusPill.classList.add('danger');
            } else if ((stats.failed || 0) > 0 || (stats.blocked || 0) > 0) {
                statusPill.classList.add('warning');
            } else {
                statusPill.classList.add('success');
            }
        }
    }

    function renderKpis(stats) {
        const rateLimit = stats.rate_limit || {};

        setText('#kpiSent', stats.sent || 0);
        setText('#kpiFailed', stats.failed || 0);
        setText('#kpiQueue', stats.queued || 0);
        setText('#kpiRateLimited', rateLimit.active ? 1 : 0);
        setText('#kpiBounce', stats.bounce || 0);
        setText('#kpiProviders', stats.providers_configured_count || 0);

        setText('#kpiSentTrend', `${stats.sent_hour || 0} cette heure`);
        setText('#kpiFailedTrend', `${stats.failed || 0} incident(s)`);
        setText('#kpiQueueTrend', `${stats.retry || 0} retry • ${stats.processing || 0} processing`);
        setText(
            '#kpiRateLimitedTrend',
            rateLimit.active
                ? `Pause ${formatSeconds(rateLimit.remaining_seconds || 0)}`
                : 'Stable'
        );
        setText('#kpiBounceTrend', 'Webhooks plus tard');
        setText(
            '#kpiProvidersTrend',
            (stats.providers_configured_count || 0) > 0 ? 'Available' : 'Unavailable'
        );
    }

    function renderLiveEvents(events) {
        const box = $('#liveEventsFeed');
        if (!box) return;

        if (!events.length) {
            box.innerHTML = `
                <div class="live-event-row">
                    <span class="live-event-time">--:--</span>
                    <span class="badge badge-info">INFO</span>
                    <span class="live-event-text">Aucun événement disponible.</span>
                </div>
            `;
            return;
        }

        box.innerHTML = events.map(event => {
            const status = String(event.status || '').toLowerCase();
            const badgeClass = mapEventBadge(status);
            const eventTime = formatEventTime(event.created_at || '');
            const error = event.error ? ` — ${escapeHtml(event.error)}` : '';

            return `
                <div class="live-event-row">
                    <span class="live-event-time">${eventTime}</span>
                    <span class="badge ${badgeClass}">${escapeHtml((event.status || 'info').toUpperCase())}</span>
                    <span class="live-event-text">
                        ${escapeHtml(event.email || '-')} • ${escapeHtml(event.provider || '-')} ${error}
                    </span>
                </div>
            `;
        }).join('');
    }

    function renderProviders(stats) {
        const box = $('#providersStatusList');
        if (!box) return;

        const provider = String(stats.provider || '-').toUpperCase();
        const sentToday = stats.sent_today || 0;
        const sentHour = stats.sent_hour || 0;
        const failed = stats.failed || 0;
        const limits = stats.limits || {};
        const rateLimit = stats.rate_limit || {};

        const hourlyLimit = limits.per_hour || 0;
        const usagePercent = hourlyLimit > 0
            ? Math.min(100, Math.round((sentHour / hourlyLimit) * 100))
            : 0;

        const statusLabel = rateLimit.active ? 'BLOCKED' : 'ACTIVE';
        const statusClass = rateLimit.active ? 'badge-danger' : 'badge-success';
        const healthLabel = rateLimit.active ? 'LIMITED' : (failed > 0 ? 'DEGRADED' : 'GOOD');

        box.innerHTML = `
            <div class="provider-card">
                <div class="provider-card-top">
                    <div>
                        <h4>${escapeHtml(provider)}</h4>
                        <p>Today: <span>${sentToday}</span> • Hour: <span>${sentHour}</span> • Errors: <span>${failed}</span></p>
                    </div>
                    <span class="badge ${statusClass}">${statusLabel}</span>
                </div>

                <div class="provider-quota">
                    <div class="provider-quota-bar">
                        <span style="width: ${usagePercent}%;"></span>
                    </div>
                </div>

                <div class="provider-meta">
                    <span>Health: ${healthLabel}</span>
                    <span>Limit: ${hourlyLimit || 0}/h</span>
                </div>
            </div>
        `;
    }

    function renderQueueTable(items, pagination) {
        const tbody = $('#queueTableBody');
        const info = $('#queuePaginationInfo');
        const prevBtn = $('#queuePrevPageBtn');
        const nextBtn = $('#queueNextPageBtn');

        if (!tbody) return;

        tbody.innerHTML = items.length
            ? items.map(job => `
                <tr>
                    <td>${escapeHtml(job.recipient_email || '-')}</td>
                    <td>${escapeHtml(job.provider || '-')}</td>
                    <td>${renderStatusBadge(job.status || '-')}</td>
                    <td>${Number(job.attempts || 0)} / ${Number(job.max_attempts || 0)}</td>
                    <td>${escapeHtml(job.created_at || '-')}</td>
                </tr>
            `).join('')
            : `
                <tr>
                    <td colspan="5" class="table-empty">
                        Aucune donnée de queue.
                    </td>
                </tr>
            `;

        const page = Number(pagination.page || 1);
        const totalPages = Number(pagination.total_pages || 1);
        const total = Number(pagination.total || 0);

        if (info) {
            info.textContent = `${total} ligne(s) • page ${page}/${totalPages}`;
        }

        if (prevBtn) {
            prevBtn.disabled = page <= 1;
        }

        if (nextBtn) {
            nextBtn.disabled = page >= totalPages;
        }
    }

    function renderSystemHealth(stats) {
        const system = stats.system || {};

        setText('#sysCpuUsage', system.cpu_usage == null ? 'N/A' : `${system.cpu_usage}%`);
        setText('#sysRamUsage', system.ram_usage == null ? 'N/A' : `${system.ram_usage}%`);
        setText('#sysDiskUsage', system.disk_usage == null ? 'N/A' : `${system.disk_usage}%`);
        setText(
            '#sysPhpMemory',
            system.php_memory_mb == null ? 'N/A' : `${system.php_memory_mb} MB`
        );
        setText('#sysCronLastRun', system.cron_last_run || stats.updated_at || '-');
        setText('#sysQueueWorkers', system.queue_workers || 0);
    }

    function renderStatusBadge(status) {
        const value = String(status || '').toLowerCase();
        let cls = 'badge-info';

        if (value === 'sent') cls = 'badge-success';
        else if (value === 'failed' || value === 'blocked' || value === 'cancelled') cls = 'badge-danger';
        else if (value === 'retry') cls = 'badge-warning';
        else if (value === 'processing') cls = 'badge-info';
        else if (value === 'queued') cls = 'badge-neutral';

        return `<span class="badge ${cls}">${escapeHtml(value.toUpperCase())}</span>`;
    }

    function mapEventBadge(status) {
        if (status === 'sent') return 'badge-success';
        if (status === 'failed' || status === 'blocked') return 'badge-danger';
        if (status === 'retry') return 'badge-warning';
        return 'badge-info';
    }

    function formatEventTime(value) {
        if (!value) return '--:--';
        const d = new Date(value.replace(' ', 'T'));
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

    function startAutoRefresh() {
        stopAutoRefresh();

        refreshTimer = setInterval(() => {
            const tab = $('#tab-health');

            if (tab && !tab.classList.contains('hidden')) {
                load();
            }
        }, 5000);
    }

    function stopAutoRefresh() {
        if (refreshTimer) {
            clearInterval(refreshTimer);
            refreshTimer = null;
        }
    }

    async function resetLimits() {
        if (!confirm('Réinitialiser les limites ?')) return;

        try {
            await API.post('reset_limits', {});
            UI.notice('Limites réinitialisées', 'success');
            await load();
        } catch (e) {
            UI.notice(e.message, 'error');
        }
    }

    async function refreshQueue() {
        try {
            await loadQueue();
        } catch (e) {
            UI.notice('Erreur queue : ' + e.message, 'error');
        }
    }

    async function processQueueNow() {
        try {
            await API.post('process_queue_now', {});
            UI.notice('Traitement de la queue lancé', 'success');
            queuePage = 1;
            await load();
        } catch (e) {
            UI.notice(e.message || 'Erreur lors du traitement de la queue', 'error');
        }
    }

    async function retryFailedQueue() {
        if (!confirm('Relancer tous les emails en retry/failed ?')) return;

        try {
            await API.post('retry_failed_queue', {});
            UI.notice('Retries/failed relancés', 'success');
            queuePage = 1;
            await load();
        } catch (e) {
            UI.notice(e.message || 'Erreur lors de la relance des retries/failed', 'error');
        }
    }

    async function clearQueue() {
        if (!confirm('Vider toute la queue en attente ? Cette action est irréversible.')) return;

        try {
            await API.post('clear_queue', {});
            UI.notice('Queue vidée', 'success');
            queuePage = 1;
            await load();
        } catch (e) {
            UI.notice(e.message || 'Erreur lors du vidage de la queue', 'error');
        }
    }

    function bindQueueEvents() {
        $('#refreshQueueBtn')?.addEventListener('click', refreshQueue);
        $('#processQueueBtn')?.addEventListener('click', processQueueNow);
        $('#retryQueueBtn')?.addEventListener('click', retryFailedQueue);
        $('#clearQueueBtn')?.addEventListener('click', clearQueue);

        $('#queuePrevPageBtn')?.addEventListener('click', async () => {
            if (queuePage > 1) {
                queuePage--;
                await refreshQueue();
            }
        });

        $('#queueNextPageBtn')?.addEventListener('click', async () => {
            queuePage++;
            await refreshQueue();
        });

        $('#queueSearchInput')?.addEventListener('input', async (e) => {
            queueSearch = e.target.value.trim();
            queuePage = 1;
            await refreshQueue();
        });
    }

    function init() {
        $('#refreshHealthBtn')?.addEventListener('click', load);
        $('#resetLimitsBtn')?.addEventListener('click', resetLimits);

        bindQueueEvents();
    }

    return {
        init,
        load,
        refreshQueue
    };
})();