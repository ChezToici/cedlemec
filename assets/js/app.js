// admin/assets/js/app.js

window.App = {
    initialized: false,
    activeTab: 'dashboard',

    async init() {
        if (this.initialized) return;
        this.initialized = true;

        UI.init();
        Auth.init();

        window.DashboardModule?.init?.();
        window.UsersModule?.init?.();
        window.PublicationsModule?.init?.();
        window.EmailModule?.init?.();
        window.HealthModule?.init?.();
        window.LogsModule?.init?.();

        UI.bindTabs(async (tab, button) => {
            this.activeTab = tab;
            this.updatePageTitle(button);
            await this.loadTab(tab);
        });

        const restored = Auth.restoreSession();

        if (restored) {
            await this.initDashboard();
        } else {
            UI.showLogin();
        }

        UI.activateDefaultTab();
    },

    updatePageTitle(button) {
        const titleEl = document.getElementById('pageTitle');
        if (!titleEl || !button) return;
        titleEl.textContent = button.textContent.trim();
    },

    async initDashboard() {
        UI.showApp();
        await this.loadCoreStats();
        await this.loadTab(this.activeTab || 'dashboard');
    },

    async loadCoreStats() {
        const statUsers = document.getElementById('statUsers');
        const statPublications = document.getElementById('statPublications');
        const statQueued = document.getElementById('statQueued');
        const statProvider = document.getElementById('statProvider');

        if (statUsers) statUsers.textContent = '0';
        if (statPublications) statPublications.textContent = '0';
        if (statQueued) statQueued.textContent = '0';
        if (statProvider) statProvider.textContent = '-';

        try {
            if (window.UsersModule?.loadSummary) {
                await window.UsersModule.loadSummary();
            }

            if (window.PublicationsModule?.loadSummary) {
                await window.PublicationsModule.loadSummary();
            }

            if (window.EmailModule?.loadSummary) {
                await window.EmailModule.loadSummary();
            }

            if (window.HealthModule?.loadSummary) {
                await window.HealthModule.loadSummary();
            }
        } catch (e) {
            UI.notice(
                e.message || 'Erreur de chargement du dashboard.',
                'error'
            );
        }
    },

    async loadTab(tab) {
        try {
            switch (tab) {
                case 'dashboard':
                    await this.loadCoreStats();

                    if (window.DashboardModule?.load) {
                        await window.DashboardModule.load();
                    }
                    break;

                case 'users':
                case 'users-list':
                    if (window.UsersModule?.load) {
                        await window.UsersModule.load();
                    }
                    break;

                case 'publications':
                    if (window.PublicationsModule?.load) {
                        await window.PublicationsModule.load();
                    }
                    break;

                case 'email':
                    if (window.EmailModule?.loadConfig) {
                        await window.EmailModule.loadConfig();
                    } else if (window.EmailModule?.load) {
                        await window.EmailModule.load();
                    }
                    break;

                case 'health':
                    if (window.HealthModule?.load) {
                        await window.HealthModule.load();
                    }
                    break;

                case 'logs':
                    if (window.LogsModule?.load) {
                        await window.LogsModule.load();
                    }
                    break;

                default:
                    break;
            }
        } catch (e) {
            UI.notice(
                e.message || 'Erreur lors du chargement de l’onglet.',
                'error'
            );
        }
    }
};

document.addEventListener('DOMContentLoaded', async () => {
    await App.init();
});