/* =========================
   API MODULE
========================= */

window.API = {

    baseUrl: './api/index.php',

    token: '',

    setToken(token) {
        this.token = token || '';
    },

    async request(action, method = 'POST', body = null, query = null) {
        let url = this.baseUrl + '?action=' + encodeURIComponent(action);

        if (query && typeof query === 'object') {
            const params = new URLSearchParams();

            Object.entries(query).forEach(([key, value]) => {
                if (value === undefined || value === null || value === '') {
                    return;
                }
                params.append(key, String(value));
            });

            const queryString = params.toString();
            if (queryString) {
                url += '&' + queryString;
            }
        }

        const options = {
            method,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        };

        if (this.token) {
            options.headers['X-Admin-Token'] = this.token;
        }

        if (body !== null) {
            options.body = JSON.stringify(body);
        }
                    console.log('API request:', { action, method, url, token: this.token, body, query });
        const response = await fetch(url, options);
        const raw = await response.text();

        let data;

        try {
            data = JSON.parse(raw);
        } catch (e) {
            console.error('Réponse invalide :', raw);
            throw new Error('Le serveur ne renvoie pas du JSON valide.');
        }

        if (!response.ok || data.success === false) {
            throw new Error(
                data.error || ('Erreur HTTP ' + response.status)
            );
        }

        return data;
    },

    get(action, query = null) {
        return this.request(action, 'GET', null, query);
    },

    post(action, body = {}) {
        return this.request(action, 'POST', body);
    }
};