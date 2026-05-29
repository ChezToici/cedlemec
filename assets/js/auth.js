// admin/assets/js/auth.js

window.Auth = {
    storageKey: 'admin_token',

    init() {
        this.bindEvents();
    },

    bindEvents() {
        document.getElementById('loginBtn')?.addEventListener('click', async () => {
            await this.login();
        });

        document.getElementById('logoutBtn')?.addEventListener('click', () => {
            this.logout();
        });

        document.getElementById('loginPassword')?.addEventListener('keydown', async (e) => {
            if (e.key === 'Enter') {
                await this.login();
            }
        });
    },

    async login() {
        try {
            UI.clearLoginNotice();

            const username = document.getElementById('loginUsername')?.value.trim();
            const password = document.getElementById('loginPassword')?.value || '';

            if (!username || !password) {
                UI.loginNotice('Veuillez remplir l’identifiant et le mot de passe.', 'error');
                return;
            }

            const response = await API.post('login', { username, password });

            if (!response?.token) {
                throw new Error('Token admin introuvable.');
            }

            API.setToken(response.token);
            sessionStorage.setItem(this.storageKey, response.token);

            UI.showApp();
            UI.notice('Connexion réussie.', 'success');

            await App.initDashboard();
        } catch (e) {
            UI.loginNotice(e.message || 'Échec de connexion.', 'error');
        }
    },

    logout() {
        API.setToken('');
        sessionStorage.removeItem(this.storageKey);

        UI.clearNotice();
        UI.showLogin();

        const pwd = document.getElementById('loginPassword');
        if (pwd) pwd.value = '';
    },

        restoreSession() {
        const token = sessionStorage.getItem(this.storageKey);
        console.log('restoreSession token =', token);
        if (!token) return false;

        API.setToken(token);
        UI.showApp();
        return true;
    }
};