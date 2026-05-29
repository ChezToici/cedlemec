// admin/assets/js/users.js

window.UsersModule = (() => {
    let users = [];
    let selectedUserIds = new Set();

    let currentPage = 1;
    const perPage = 50;

    let previewRows = [];
    let fileTextCache = '';

    function init() {
        bindImportEvents();
        bindUsersListEvents();
    }

    async function load() {
        await loadUsers();
    }

    async function loadSummary() {
        try {
            const response = await API.get('get_users');
            const list = response.users || [];
            setText('statUsers', list.length);
                } catch (e) {
            console.error('Erreur loadSummary(users):', e);
        }
    }

    async function loadUsers() {
        try {
            const response = await API.get('get_users');
            users = Array.isArray(response.users) ? response.users : [];
            renderUsersList();
            setText('statUsers', users.length);
                } catch (e) {
            console.error('Erreur loadUsers():', e);
            UI.notice('Erreur loadUsers(): ' + (e.message || 'inconnue'), 'error');
        }
    }

    function bindImportEvents() {
        document.getElementById('previewUsersBtn')?.addEventListener('click', async () => {
            await buildPreview();
        });

        document.getElementById('importUsersBtn')?.addEventListener('click', async () => {
            await confirmImport();
        });

        document.getElementById('usersFileInput')?.addEventListener('change', async (e) => {
            const file = e.target.files?.[0];
            if (!file) {
                fileTextCache = '';
                return;
            }

            try {
                fileTextCache = await file.text();
            } catch (err) {
                UI.notice('Impossible de lire le fichier sélectionné.', 'error');
            }
        });
    }

    function bindUsersListEvents() {
        document.getElementById('usersListSearchInput')?.addEventListener(
            'input',
            debounce(() => {
                currentPage = 1;
                renderUsersList();
            }, 250)
        );

        document.getElementById('selectAllUsersBtn')?.addEventListener('click', () => {
            getFilteredUsers().forEach(user => {
                if (user.id) {
                    selectedUserIds.add(String(user.id));
                }
            });
            renderUsersList();
        });

        document.getElementById('clearAllUsersBtn')?.addEventListener('click', () => {
            selectedUserIds.clear();
            renderUsersList();
        });

        document.getElementById('deleteSelectedUsersBtn')?.addEventListener('click', async () => {
            await deleteSelected();
        });

        document.getElementById('usersListPrevPageBtn')?.addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage--;
                renderUsersList();
            }
        });

        document.getElementById('usersListNextPageBtn')?.addEventListener('click', () => {
            const totalPages = getTotalPages();
            if (currentPage < totalPages) {
                currentPage++;
                renderUsersList();
            }
        });

        document.getElementById('selectAllUsersListCheckbox')?.addEventListener('change', (e) => {
            const checked = !!e.target.checked;
            getCurrentPageUsers().forEach(user => {
                const id = String(user.id || '');
                if (!id) return;

                if (checked) {
                    selectedUserIds.add(id);
                } else {
                    selectedUserIds.delete(id);
                }
            });

            renderUsersList();
        });
    }

    async function buildPreview() {
        const pastedText = document.getElementById('usersPasteInput')?.value || '';
        const mergedText = [pastedText, fileTextCache].filter(Boolean).join('\n');

        previewRows = parseContacts(mergedText);
        renderPreview(previewRows);
        renderPreviewSummary(previewRows);

        if (!previewRows.length) {
            UI.notice('Aucune donnée détectée pour la prévisualisation.', 'error');
            return;
        }

        UI.notice('Prévisualisation générée. Aucun contact n’a encore été enregistré.', 'info');
    }

    async function confirmImport() {
        const validEmails = previewRows
            .filter(row => row.status === 'valid')
            .map(row => row.email);

        if (!validEmails.length) {
            UI.notice('Aucun email valide à importer.', 'error');
            return;
        }

        try {
            const response = await API.post('import_contacts', {
                contacts: validEmails
            });

            UI.notice(
                `${response.added || 0} ajouté(s), ${response.existing || 0} déjà présent(s), ${response.invalid || 0} invalide(s).`,
                'success'
            );

            previewRows = [];
            fileTextCache = '';

            const paste = document.getElementById('usersPasteInput');
            const file = document.getElementById('usersFileInput');

            if (paste) paste.value = '';
            if (file) file.value = '';

            renderPreview([]);
            renderPreviewSummary([]);

            await loadUsers();
        } catch (e) {
            UI.notice(e.message || 'Erreur lors de l’import.', 'error');
        }
    }

    function parseContacts(text) {
        const lines = String(text || '')
            .split(/\r?\n|,|;|\t/)
            .map(v => v.trim())
            .filter(Boolean);

        const seen = new Set();

        return lines.map(raw => {
            const email = extractEmail(raw).toLowerCase();
            const valid = isValidEmail(email);

            let status = 'invalid';

            if (valid) {
                if (seen.has(email)) {
                    status = 'duplicate';
                } else {
                    status = 'valid';
                    seen.add(email);
                }
            }

            return {
                raw,
                email: email || raw,
                status
            };
        });
    }

    function renderPreview(rows) {
        const tbody = document.getElementById('usersPreviewBody');
        if (!tbody) return;

        if (!rows.length) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="3" class="table-empty">
                        Aucune prévisualisation disponible.
                    </td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = rows.map((row, index) => `
            <tr>
                <td>${index + 1}</td>
                <td>${escapeHtml(row.email)}</td>
                <td>${renderPreviewStatus(row.status)}</td>
            </tr>
        `).join('');
    }

    function renderPreviewSummary(rows) {
        const total = rows.length;
        const detected = rows.filter(r => r.email).length;
        const valid = rows.filter(r => r.status === 'valid').length;
        const invalid = rows.filter(r => r.status === 'invalid').length;
        const duplicates = rows.filter(r => r.status === 'duplicate').length;

        setText('summaryTotalLines', total);
        setText('summaryDetectedEmails', detected);
        setText('summaryValidEmails', valid);
        setText('summaryInvalidEmails', invalid);
        setText('summaryDuplicates', duplicates);
    }

    function renderPreviewStatus(status) {
        let cls = 'badge-neutral';
        let label = 'Inconnu';

        if (status === 'valid') {
            cls = 'badge-success';
            label = 'Valide';
        } else if (status === 'invalid') {
            cls = 'badge-danger';
            label = 'Invalide';
        } else if (status === 'duplicate') {
            cls = 'badge-warning';
            label = 'Doublon';
        }

        return `<span class="badge ${cls}">${label}</span>`;
    }

    function renderUsersList() {
        const tbody = document.getElementById('usersListTableBody');
        const info = document.getElementById('usersListPaginationInfo');
        const prevBtn = document.getElementById('usersListPrevPageBtn');
        const nextBtn = document.getElementById('usersListNextPageBtn');
        const masterCheckbox = document.getElementById('selectAllUsersListCheckbox');

        if (!tbody) return;

        const pageUsers = getCurrentPageUsers();
        const totalFiltered = getFilteredUsers().length;
        const totalPages = getTotalPages();

        if (!pageUsers.length) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="4" class="table-empty">
                        Aucun utilisateur enregistré.
                    </td>
                </tr>
            `;
        } else {
            tbody.innerHTML = pageUsers.map(user => {
                const id = String(user.id || '');
                const checked = selectedUserIds.has(id);

                return `
                    <tr>
                        <td>
                            <input
                                type="checkbox"
                                class="table-checkbox"
                                ${checked ? 'checked' : ''}
                                data-user-id="${escapeAttr(id)}"
                            >
                        </td>
                        <td>${escapeHtml(user.email || '-')}</td>
                        <td>${escapeHtml(user.created_at || '-')}</td>
                        <td>
                            <button
                                class="btn btn-danger btn-sm"
                                data-delete-user-id="${escapeAttr(id)}"
                            >
                                Supprimer
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        if (info) {
            info.textContent = `${totalFiltered} utilisateur(s) • page ${currentPage}/${totalPages}`;
        }

        if (prevBtn) prevBtn.disabled = currentPage <= 1;
        if (nextBtn) nextBtn.disabled = currentPage >= totalPages;

        if (masterCheckbox) {
            const pageIds = pageUsers
                .map(user => String(user.id || ''))
                .filter(Boolean);

            masterCheckbox.checked = pageIds.length > 0 && pageIds.every(id => selectedUserIds.has(id));
        }

        bindUsersTableEvents();
    }

    function bindUsersTableEvents() {
        document.querySelectorAll('[data-user-id]').forEach(input => {
            input.addEventListener('change', () => {
                const id = String(input.getAttribute('data-user-id') || '');
                if (!id) return;

                if (input.checked) {
                    selectedUserIds.add(id);
                } else {
                    selectedUserIds.delete(id);
                }
            });
        });

        document.querySelectorAll('[data-delete-user-id]').forEach(btn => {
            btn.addEventListener('click', async () => {
                const id = String(btn.getAttribute('data-delete-user-id') || '');
                if (id) {
                    await deleteUser(id);
                }
            });
        });
    }

    async function deleteUser(id) {
        if (!confirm('Supprimer ce contact ?')) return;

        try {
            await API.post('delete_user', { id });
            selectedUserIds.delete(id);
            UI.notice('Contact supprimé.', 'success');
            await loadUsers();
        } catch (e) {
            UI.notice(e.message || 'Erreur suppression contact.', 'error');
        }
    }

    async function deleteSelected() {
        const ids = [...selectedUserIds];
        if (!ids.length) {
            UI.notice('Aucun utilisateur sélectionné.', 'error');
            return;
        }

        if (!confirm('Supprimer les contacts sélectionnés ?')) return;

        try {
            await API.post('delete_users', { ids });
            selectedUserIds.clear();
            UI.notice('Contacts supprimés.', 'success');
            await loadUsers();
        } catch (e) {
            UI.notice(e.message || 'Erreur suppression multiple.', 'error');
        }
    }

    function getFilteredUsers() {
        const search = (document.getElementById('usersListSearchInput')?.value || '').trim().toLowerCase();

        return users.filter(user => {
            const email = String(user.email || '').toLowerCase();
            return !search || email.includes(search);
        });
    }

    function getCurrentPageUsers() {
        const filtered = getFilteredUsers();
        const totalPages = Math.max(1, Math.ceil(filtered.length / perPage));

        if (currentPage > totalPages) {
            currentPage = 1;
        }

        const start = (currentPage - 1) * perPage;
        return filtered.slice(start, start + perPage);
    }

    function getTotalPages() {
        return Math.max(1, Math.ceil(getFilteredUsers().length / perPage));
    }

    function extractEmail(value) {
        const match = String(value || '').match(/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i);
        return match ? match[0] : '';
    }

    function isValidEmail(value) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(value || '').trim());
    }

    function setText(id, value) {
        const el = document.getElementById(id);
        if (el) {
            el.textContent = String(value);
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

    function escapeAttr(value) {
        return escapeHtml(value);
    }

    function debounce(fn, delay = 250) {
        let timer = null;
        return (...args) => {
            clearTimeout(timer);
            timer = setTimeout(() => fn(...args), delay);
        };
    }

    return {
        init,
        load,
        loadSummary
    };
})();