/* =========================
   UTILS MODULE
========================= */

window.Utils = {

    formatDate(timestamp) {

        if (!timestamp) return '';

        const date = new Date(timestamp * 1000);

        return date.toLocaleString('fr-FR');
    },

    formatCountdown(totalSeconds) {

        totalSeconds = Math.max(
            0,
            parseInt(totalSeconds || 0, 10)
        );

        const minutes = Math.floor(totalSeconds / 60);
        const seconds = totalSeconds % 60;

        return String(minutes).padStart(2, '0') +
            ':' +
            String(seconds).padStart(2, '0');
    },

    generateToken(length = 32) {

        const bytes = new Uint8Array(length / 2);

        crypto.getRandomValues(bytes);

        return Array.from(bytes, b =>
            b.toString(16).padStart(2, '0')
        ).join('');
    },

    generateCronToken() {

        const token = this.generateToken(32);

        const expiresAt =
            Math.floor(Date.now() / 1000) + 86400;

        return {
            token,
            expiresAt,
            expiresText: this.formatDate(expiresAt)
        };
    },

    isValidEmail(email) {

        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(
            String(email || '').trim().toLowerCase()
        );
    },

    sanitize(value) {

        return String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    },

    debounce(callback, delay = 300) {

        let timeout;

        return (...args) => {

            clearTimeout(timeout);

            timeout = setTimeout(() => {
                callback(...args);
            }, delay);
        };
    },

    copy(text) {

        return navigator.clipboard.writeText(text);
    }

};