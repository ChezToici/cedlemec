window.PublicationsModule = {
    list: [],
    selected: new Set(),
    initialized: false,
    refreshTimer: null,
    refreshIntervalMs: 10000,

    init() {
        this.cacheDom();
        if (!this.dom.page) return;

        this.bindEvents();
        this.loadReplySettings();
        this.initialized = true;
    },

    cacheDom() {
        this.dom = {
            page: document.querySelector('.publications-page'),
            internalTitle: document.getElementById('publicationInternalTitle'),
            subject: document.getElementById('publicationSubject'),
            html: document.getElementById('publicationHtml'),
            testEmail: document.getElementById('publicationTestEmail'),

            replyMode: document.getElementById('publicationReplyMode'),
            replyToEmail: document.getElementById('publicationReplyToEmail'),
            replyToName: document.getElementById('publicationReplyToName'),

            previewBtn: document.getElementById('previewPublicationBtn'),
            publishBtn: document.getElementById('publishPublicationBtn'),
            sendTestBtn: document.getElementById('sendPublicationTestBtn'),

            previewEmpty: document.getElementById('publicationPreviewEmpty'),
            previewWrap: document.getElementById('publicationPreviewWrap'),
            previewFrame: document.getElementById('publicationPreviewFrame'),

            selectAllBtn: document.getElementById('selectAllPublicationsBtn'),
            clearAllBtn: document.getElementById('clearAllPublicationsBtn'),
            deleteSelectedBtn: document.getElementById('deleteSelectedPublicationsBtn'),

            tableBody: document.getElementById('publicationsTableBody')
        };
    },

    bindEvents() {
        if (!this.dom.page || this.dom.page.dataset.publicationsBound === '1') return;
        this.dom.page.dataset.publicationsBound = '1';

        this.dom.previewBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            this.preview();
        });

        this.dom.publishBtn?.addEventListener('click', async (e) => {
            e.preventDefault();
            await this.publish();
        });

        this.dom.sendTestBtn?.addEventListener('click', async (e) => {
            e.preventDefault();
            await this.sendTest();
        });

        this.dom.selectAllBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            this.toggleAll(true);
        });

        this.dom.clearAllBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            this.toggleAll(false);
        });

        this.dom.deleteSelectedBtn?.addEventListener('click', async (e) => {
            e.preventDefault();
            await this.deleteSelected();
        });

        this.dom.tableBody?.addEventListener('change', (e) => {
            const checkbox = e.target.closest('[data-publication-checkbox]');
            if (!checkbox) return;

            const id = String(checkbox.dataset.publicationCheckbox || '');
            if (!id) return;

            this.toggle(id);
        });

        this.dom.tableBody?.addEventListener('click', async (e) => {
            const deleteBtn = e.target.closest('[data-publication-delete]');
            if (!deleteBtn) return;

            e.preventDefault();

            const id = String(deleteBtn.dataset.publicationDelete || '');
            if (!id) return;

            await this.delete(id);
        });
    },

    startAutoRefresh() {
        this.stopAutoRefresh();

        this.refreshTimer = setInterval(async () => {
            if (document.hidden) return;
            if (!this.dom.page || this.dom.page.classList.contains('hidden')) return;

            await this.load(true);
        }, this.refreshIntervalMs);
    },

    stopAutoRefresh() {
        if (this.refreshTimer) {
            clearInterval(this.refreshTimer);
            this.refreshTimer = null;
        }
    },

    async load(silent = false) {
        this.startAutoRefresh();
        this.cacheDom();
        if (!this.dom.tableBody) return;

        try {
            const response = await API.get('get_publications');
            this.list = Array.isArray(response.publications) ? response.publications : [];
            this.cleanSelection();
            this.render();

            if (window.UI?.setText) {
                UI.setText('statPublications', this.list.length);
            }
        } catch (e) {
            if (!silent) {
                UI.notice(e.message || 'Erreur de chargement des publications.', 'error');
            }
        }
    },

    cleanSelection() {
        const validIds = new Set(this.list.map(pub => String(pub.id || '')));
        this.selected.forEach((id) => {
            if (!validIds.has(String(id))) {
                this.selected.delete(id);
            }
        });
    },

    render() {
        if (!this.dom.tableBody) return;

        if (!this.list.length) {
            this.dom.tableBody.innerHTML = `
                <tr>
                    <td colspan="9" class="table-empty">
                        Aucune publication enregistrée.
                    </td>
                </tr>
            `;
            return;
        }

        this.dom.tableBody.innerHTML = this.list.map((pub) => {
            const id = String(pub.id || '');
            const internalTitle = Utils.sanitize(pub.internal_title || '');
            const subject = Utils.sanitize(pub.subject || '');
            const createdAt = Utils.sanitize(pub.created_at || '');

            const queuedCount = Number(pub.queued_count || 0);
            const sentCount = Number(pub.sent_count || 0);
            const failedCount = Number(pub.failed_count || 0);
            const cancelledCount = Number(pub.cancelled_count || 0);

            const status = this.getStatusLabel({
                queuedCount,
                sentCount,
                failedCount,
                cancelledCount
            });

            return `
                <tr>
                    <td>
                        <input
                            type="checkbox"
                            class="table-checkbox"
                            data-publication-checkbox="${this.escapeAttr(id)}"
                            ${this.selected.has(id) ? 'checked' : ''}
                        >
                    </td>
                    <td>${internalTitle}</td>
                    <td>${subject}</td>
                    <td>
                        <span class="table-status table-status-success">${sentCount}</span>
                    </td>
                    <td>
                        <span class="table-status table-status-warning">${queuedCount}</span>
                    </td>
                    <td>
                        <span class="table-status table-status-danger">${failedCount}</span>
                    </td>
                    <td>${createdAt}</td>
                    <td>
                        <span class="table-status ${status.className}">${status.label}</span>
                    </td>
                    <td>
                        <div class="table-actions">
                            <button
                                type="button"
                                class="btn btn-danger"
                                data-publication-delete="${this.escapeAttr(id)}"
                            >
                                Supprimer
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
    },

    getStatusLabel({ queuedCount, sentCount, failedCount, cancelledCount }) {
        if (queuedCount > 0) {
            return {
                label: 'En file',
                className: 'table-status-warning'
            };
        }

        if (sentCount > 0 && failedCount > 0) {
            return {
                label: 'Partielle',
                className: 'table-status-warning'
            };
        }

        if (sentCount > 0) {
            return {
                label: 'Envoyée',
                className: 'table-status-success'
            };
        }

        if (failedCount > 0) {
            return {
                label: 'Échec',
                className: 'table-status-danger'
            };
        }

        if (cancelledCount > 0) {
            return {
                label: 'Annulée',
                className: 'table-status-danger'
            };
        }

        return {
            label: 'Brouillon',
            className: 'table-status-warning'
        };
    },

    toggle(id) {
        const key = String(id || '');
        if (!key) return;

        if (this.selected.has(key)) {
            this.selected.delete(key);
        } else {
            this.selected.add(key);
        }
    },

    toggleAll(state) {
        this.list.forEach((pub) => {
            const id = String(pub.id || '');
            if (!id) return;

            if (state) {
                this.selected.add(id);
            } else {
                this.selected.delete(id);
            }
        });

        this.render();
    },

    getReplyPayload() {
        const replyMode = this.dom.replyMode?.value?.trim() || 'noreply';
        const replyToEmail = this.dom.replyToEmail?.value?.trim() || '';
        const replyToName = this.dom.replyToName?.value?.trim() || '';

        return {
            reply_mode: replyMode,
            reply_to_email: replyToEmail,
            reply_to_name: replyToName
        };
    },

    preview() {
        const html = this.dom.html?.value?.trim() || '';

        if (!html || !this.dom.previewEmpty || !this.dom.previewWrap || !this.dom.previewFrame) {
            this.showEmptyPreview();
            return;
        }

        const previewDoc = `
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aperçu publication</title>
    <style>
        html, body {
            margin: 0;
            padding: 0;
            background: #ffffff;
            color: #111111;
        }
        body {
            padding: 16px;
            box-sizing: border-box;
        }
    </style>
</head>
<body>
${html}
</body>
</html>`.trim();

        this.dom.previewEmpty.classList.add('hidden');
        this.dom.previewWrap.classList.remove('hidden');
        this.dom.previewFrame.srcdoc = previewDoc;
    },

    showEmptyPreview() {
        this.dom.previewEmpty?.classList.remove('hidden');
        this.dom.previewWrap?.classList.add('hidden');
        if (this.dom.previewFrame) {
            this.dom.previewFrame.srcdoc = '';
        }
    },

    async loadReplySettings() {
    try {
        const response = await API.get('get_email_config');
        const config = response.config || {};

        if (this.dom.replyMode) {
            this.dom.replyMode.value = config.reply_mode || 'noreply';
        }

        if (this.dom.replyToEmail) {
            this.dom.replyToEmail.value = config.reply_to_email || '';
        }

        if (this.dom.replyToName) {
            this.dom.replyToName.value = config.reply_to_name || '';
        }
    } catch (e) {
        console.error('Erreur chargement paramètres reply-to publication', e);
    }
}

    async sendTest() {
        const email = this.dom.testEmail?.value?.trim() || '';
        const subject = this.dom.subject?.value?.trim() || '';
        const html = this.dom.html?.value || '';
        const replyPayload = this.getReplyPayload();

        if (!email) {
            UI.notice('Renseignez un email de test.', 'error');
            return;
        }

        if (!subject) {
            UI.notice('Renseignez un sujet.', 'error');
            return;
        }

        if (!html.trim()) {
            UI.notice('Renseignez un contenu HTML.', 'error');
            return;
        }

        try {
            await API.post('test_publication', {
                email,
                subject,
                html,
                ...replyPayload
            });

            UI.notice('Email de test envoyé.', 'success');
        } catch (e) {
            UI.notice(e.message || 'Erreur lors de l’envoi du test.', 'error');
        }
    },

    async publish() {
        const internalTitle = this.dom.internalTitle?.value?.trim() || '';
        const subject = this.dom.subject?.value?.trim() || '';
        const htmlContent = this.dom.html?.value || '';
        const replyPayload = this.getReplyPayload();

        if (!internalTitle) {
            UI.notice('Renseignez un titre interne.', 'error');
            return;
        }

        if (!subject) {
            UI.notice('Renseignez un sujet.', 'error');
            return;
        }

        if (!htmlContent.trim()) {
            UI.notice('Renseignez un contenu HTML.', 'error');
            return;
        }

        if (replyPayload.reply_mode === 'reply_to' && !replyPayload.reply_to_email) {
            UI.notice('Renseignez un email de réponse.', 'error');
            return;
        }

        const confirmed = UI.confirm('Publier et notifier les utilisateurs ?');
        if (!confirmed) return;

        try {
            const response = await API.post('publish', {
                internal_title: internalTitle,
                subject,
                html_content: htmlContent,
                ...replyPayload
            });

            UI.notice(`${response.queued_count || 0} email(s) mis en file.`, 'success');

            this.preview();
            await this.load();

            if (window.Health?.load) {
                await Health.load();
            }

            if (window.Email?.loadStats) {
                await Email.loadStats();
            }
        } catch (e) {
            UI.notice(e.message || 'Erreur lors de la publication.', 'error');
        }
    },

    async delete(id) {
        const key = String(id || '');
        if (!key) return;

        const confirmed = UI.confirm('Supprimer cette publication ?');
        if (!confirmed) return;

        try {
            await API.post('delete_publication', { id: key });
            this.selected.delete(key);
            UI.notice('Publication supprimée.', 'success');
            await this.load();

            if (window.Health?.load) {
                await Health.load();
            }

            if (window.Email?.loadStats) {
                await Email.loadStats();
            }
        } catch (e) {
            UI.notice(e.message || 'Erreur lors de la suppression.', 'error');
        }
    },

    async deleteSelected() {
        const ids = [...this.selected].map(String).filter(Boolean);
        if (!ids.length) {
            UI.notice('Aucune publication sélectionnée.', 'error');
            return;
        }

        const confirmed = UI.confirm('Supprimer les publications sélectionnées ?');
        if (!confirmed) return;

        try {
            await API.post('delete_publications', { ids });
            this.selected.clear();
            UI.notice('Publications supprimées.', 'success');
            await this.load();

            if (window.Health?.load) {
                await Health.load();
            }

            if (window.Email?.loadStats) {
                await Email.loadStats();
            }
        } catch (e) {
            UI.notice(e.message || 'Erreur lors de la suppression multiple.', 'error');
        }
    },

    resetForm() {
        if (this.dom.internalTitle) this.dom.internalTitle.value = '';
        if (this.dom.subject) this.dom.subject.value = '';
        if (this.dom.html) this.dom.html.value = '';
        if (this.dom.testEmail) this.dom.testEmail.value = '';
        if (this.dom.replyMode) this.dom.replyMode.value = 'noreply';
        if (this.dom.replyToEmail) this.dom.replyToEmail.value = '';
        if (this.dom.replyToName) this.dom.replyToName.value = '';
    },

    escapeAttr(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }
};