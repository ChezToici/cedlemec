// admin/assets/js/logs.js

window.LogsModule = (() => {
    const $ = (selector) => document.querySelector(selector);

    let currentPage = 1;
    const perPage = 50;
    let currentSearch = '';
    let currentStatus = '';
    let currentProvider = '';
    let debounceTimer = null;
    let isLoading = false;
    const selected = new Set();

    async function load() {
        if (isLoading) return;
        isLoading = true;

        try {
            const data = await API.get('get_email_logs', {
                page: currentPage,
                per_page: perPage,
                search: currentSearch,
                status: currentStatus,
                provider: currentProvider
            });

            cleanSelection(data.logs || []);
            renderTable(data.logs || []);
            renderPagination(data.pagination || {
                page: 1,
                total_pages: 1,
                total: 0
            });
        } catch (e) {
            UI.notice('Erreur logs : ' + e.message, 'error');
            renderTable([]);
            renderPagination({
                page: 1,
                total_pages: 1,
                total: 0
            });
        } finally {
            isLoading = false;
        }
    }

    function cleanSelection(logs) {
        const validIds = new Set((logs || []).map(log => String(log.id || '')));
        [...selected].forEach((id) => {
            if (!validIds.has(id)) {
                selected.delete(id);
            }
        });
    }

    function renderTable(logs) {
        const tbody = $('#logsTableBody');
        if (!tbody) return;

        if (!Array.isArray(logs) || logs.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="table-empty">
                        Aucun log email disponible.
                    </td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = logs.map(log => {
            const id = escapeAttr(String(log.id || ''));

            return `
                <tr>
                    <td>
                        <input
                            type="checkbox"
                            class="table-checkbox"
                            data-log-checkbox="${id}"
                            ${selected.has(String(log.id || '')) ? 'checked' : ''}
                        >
                    </td>
                    <td>${renderStatusBadge(log.status || '-')}</td>
                    <td>
                        <div class="table-primary">${escapeHtml(log.email || '-')}</div>
                    </td>
                    <td>${escapeHtml(log.subject || '-')}</td>
                    <td>${escapeHtml((log.provider || '-').toUpperCase())}</td>
                    <td>${escapeHtml(formatDate(log.created_at || '-'))}</td>
                    <td>
                        <button
                            class="btn btn-ghost btn-sm"
                            data-log-details="${escapeAttr(JSON.stringify({
                                email: log.email || '-',
                                status: log.status || '-',
                                provider: log.provider || '-',
                                created_at: log.created_at || '-',
                                error: log.error || '-',
                                subject: log.subject || '-'
                            }))}"
                        >
                            Voir
                        </button>
                    </td>
                </tr>
            `;
        }).join('');

        bindRowActions();
    }

    function renderPagination(pagination) {
        const info = $('#logsPaginationInfo');
        const prevBtn = $('#logsPrevPageBtn');
        const nextBtn = $('#logsNextPageBtn');

        const page = Number(pagination.page || 1);
        const totalPages = Math.max(1, Number(pagination.total_pages || 1));
        const total = Number(pagination.total || 0);

        currentPage = page;

        if (info) {
            info.textContent = `${total} résultat(s) • page ${page}/${totalPages}`;
        }

        if (prevBtn) {
            prevBtn.disabled = page <= 1;
        }

        if (nextBtn) {
            nextBtn.disabled = page >= totalPages;
        }
    }

    function bindRowActions() {
        document.querySelectorAll('[data-log-details]').forEach(btn => {
            btn.addEventListener('click', () => {
                try {
                    const log = JSON.parse(btn.getAttribute('data-log-details') || '{}');

                    alert([
                        `Email: ${log.email || '-'}`,
                        `Status: ${log.status || '-'}`,
                        `Provider: ${log.provider || '-'}`,
                        `Date: ${log.created_at || '-'}`,
                        `Sujet: ${log.subject || '-'}`,
                        `Erreur: ${log.error || '-'}`
                    ].join('\n'));
                } catch (e) {
                    UI.notice('Impossible d’ouvrir le détail du log.', 'error');
                }
            });
        });

        document.querySelectorAll('[data-log-checkbox]').forEach(checkbox => {
            checkbox.addEventListener('change', () => {
                const id = String(checkbox.getAttribute('data-log-checkbox') || '');
                if (!id) return;

                if (checkbox.checked) {
                    selected.add(id);
                } else {
                    selected.delete(id);
                }
            });
        });
    }

    function applyFilters() {
        currentSearch = ($('#logsSearchInput')?.value || '').trim();
        currentStatus = ($('#logsStatusFilter')?.value || '').trim();
        currentProvider = ($('#logsProviderFilter')?.value || '').trim();
        currentPage = 1;
        selected.clear();
        load();
    }

    function debounceApplyFilters() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(applyFilters, 350);
    }

    function prevPage() {
        if (currentPage > 1) {
            currentPage -= 1;
            selected.clear();
            load();
        }
    }

    function nextPage() {
        currentPage += 1;
        selected.clear();
        load();
    }

    function selectAll() {
        document.querySelectorAll('[data-log-checkbox]').forEach(checkbox => {
            const id = String(checkbox.getAttribute('data-log-checkbox') || '');
            if (!id) return;
            checkbox.checked = true;
            selected.add(id);
        });
    }

    function clearAll() {
        selected.clear();
        document.querySelectorAll('[data-log-checkbox]').forEach(checkbox => {
            checkbox.checked = false;
        });
    }

    async function deleteSelected() {
        const ids = [...selected];
        if (!ids.length) {
            UI.notice('Aucun log sélectionné.', 'error');
            return;
        }

        const confirmed = UI.confirm('Supprimer les logs sélectionnés ?');
        if (!confirmed) return;

        try {
            const res = await API.post('delete_email_logs', { ids });
            selected.clear();
            UI.notice(`${res.deleted || 0} log(s) supprimé(s).`, 'success');
            await load();
        } catch (e) {
            UI.notice('Erreur suppression logs : ' + e.message, 'error');
        }
    }

    function renderStatusBadge(status) {
        const value = String(status || '').toLowerCase();
        let cls = 'badge-neutral';

        if (['delivered', 'sent', 'opened', 'clicked'].includes(value)) {
            cls = 'badge-success';
        } else if (['soft_bounced', 'hard_bounced', 'blocked', 'spam', 'failed'].includes(value)) {
            cls = 'badge-danger';
        } else if (['queued', 'retry', 'processing'].includes(value)) {
            cls = 'badge-warning';
        } else if (['unsubscribed'].includes(value)) {
            cls = 'badge-info';
        }

        return `<span class="badge ${cls}">${escapeHtml(value || '-')}</span>`;
    }

    function formatDate(value) {
        if (!value || value === '-') return '-';

        const d = new Date(String(value).replace(' ', 'T'));
        if (Number.isNaN(d.getTime())) {
            return value;
        }

        return d.toLocaleString('fr-FR');
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function escapeAttr(value) {
        return escapeHtml(value);
    }

    function init() {
        $('#refreshLogsBtn')?.addEventListener('click', load);
        $('#logsPrevPageBtn')?.addEventListener('click', prevPage);
        $('#logsNextPageBtn')?.addEventListener('click', nextPage);

        $('#logsSearchInput')?.addEventListener('input', debounceApplyFilters);
        $('#logsStatusFilter')?.addEventListener('change', applyFilters);
        $('#logsProviderFilter')?.addEventListener('change', applyFilters);

        $('#selectAllLogsBtn')?.addEventListener('click', selectAll);
        $('#clearAllLogsBtn')?.addEventListener('click', clearAll);
        $('#deleteSelectedLogsBtn')?.addEventListener('click', deleteSelected);
    }

    return {
        init,
        load
    };
})();