// admin/assets/js/ui.js

window.UI = {
    init() {
        this.cache();
    },

    cache() {
        this.loginScreen = document.getElementById('loginScreen');
        this.appScreen = document.getElementById('appScreen');
        this.loginNoticeBox = document.getElementById('loginNotice');
        this.noticeBox = document.getElementById('noticeArea');
    },

    show(id) {
        const el = document.getElementById(id);
        if (el) el.classList.remove('hidden');
    },

    hide(id) {
        const el = document.getElementById(id);
        if (el) el.classList.add('hidden');
    },

    showLogin() {
        document.body.classList.remove('app-mode');
        document.body.classList.add('login-mode');
        this.hide('appScreen');
        this.show('loginScreen');
    },

    showApp() {
        document.body.classList.remove('login-mode');
        document.body.classList.add('app-mode');
        this.hide('loginScreen');
        this.show('appScreen');
    },

    notice(message, type = 'info') {
        if (!this.noticeBox) return;
        this.noticeBox.innerHTML = `<div class="notice ${type}">${message}</div>`;
    },

    clearNotice() {
        if (!this.noticeBox) return;
        this.noticeBox.innerHTML = '';
    },

    loginNotice(message, type = 'error') {
        if (!this.loginNoticeBox) return;
        this.loginNoticeBox.innerHTML = `<div class="notice ${type}">${message}</div>`;
    },

    clearLoginNotice() {
        if (!this.loginNoticeBox) return;
        this.loginNoticeBox.innerHTML = '';
    },

    confirm(message) {
        return window.confirm(message);
    },

    bindTabs(onChange) {
        document.querySelectorAll('.nav-btn').forEach(button => {
            button.addEventListener('click', async () => {
                document.querySelectorAll('.nav-btn')
                    .forEach(btn => btn.classList.remove('active'));

                button.classList.add('active');

                const tab = button.dataset.tab;

                document.querySelectorAll('.tab-panel')
                    .forEach(panel => panel.classList.add('hidden'));

                const panel = document.getElementById('tab-' + tab);
                if (panel) panel.classList.remove('hidden');

                if (typeof onChange === 'function') {
                    await onChange(tab, button);
                }
            });
        });
    },

    activateDefaultTab() {
        const activeBtn = document.querySelector('.nav-btn.active') || document.querySelector('.nav-btn');
        if (activeBtn) activeBtn.click();
    }
};