window.EmailModule = {
    configState: null,
    initialized: false,
    autoSaveTimer: null,
    autoSaveDelay: 700,
    saving: false,
    pendingSave: false,

    init() {
        this.cacheDom();
        if (!this.dom.page) return;

        if (this.dom.page.dataset.emailBound === '1') return;
        this.dom.page.dataset.emailBound = '1';

        this.bindEvents();
        this.initialized = true;
    },

    cacheDom() {
        this.dom = {
            page: document.querySelector('.email-page'),

            activeProvider: document.getElementById('activeProvider'),
            replyToEmail: document.getElementById('replyToEmail'),
            replyToName: document.getElementById('replyToName'),
            maxPerHour: document.getElementById('maxPerHour'),
            maxPerDay: document.getElementById('maxPerDay'),

            batchSize: document.getElementById('batchSize'),
            batchDelay: document.getElementById('batchDelay'),
            maxRetries: document.getElementById('maxRetries'),
            retryDelay: document.getElementById('retryDelay'),
            retryStrategy: document.getElementById('retryStrategy'),
            providerPriority: document.getElementById('providerPriority'),
            cooldownAfter429: document.getElementById('cooldownAfter429'),
            concurrentWorkers: document.getElementById('concurrentWorkers'),
            apiTimeout: document.getElementById('apiTimeout'),
            sessionLifetime: document.getElementById('sessionLifetime'),
            logRetention: document.getElementById('logRetention'),

            cronToken: document.getElementById('cronToken'),
            cronTokenExpiration: document.getElementById('cronTokenExpiration'),

            saveBtn: document.getElementById('saveEmailConfigBtn'),
            sendTestBtn: document.getElementById('sendTestEmailBtn'),
            generateCronTokenBtn: document.getElementById('generateCronTokenBtn'),
            testRecipientEmail: document.getElementById('testRecipientEmail'),

            providerPanels: document.querySelectorAll('[data-provider-panel]')
        };
    },

    bindEvents() {
        this.dom.activeProvider?.addEventListener('change', () => {
            this.handleProviderChange();
        });

        this.dom.saveBtn?.addEventListener('click', async (e) => {
            e.preventDefault();
            await this.saveConfig(true);
        });

        this.dom.sendTestBtn?.addEventListener('click', async (e) => {
            e.preventDefault();
            await this.sendTestEmail();
        });

        this.dom.generateCronTokenBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            this.generateCronToken();
            this.scheduleAutoSave();
        });

        this.dom.page?.addEventListener('input', (e) => {
            const target = e.target;
            if (!target) return;

            if (target.id === 'cronToken') return;

            this.captureDraftState();
            this.scheduleAutoSave();
        });

        this.dom.page?.addEventListener('change', (e) => {
            const target = e.target;
            if (!target) return;

            if (target.name === 'replyMode' || target.name === 'warmupMode' || target.name === 'debugMode' || target.name === 'cronAutoTrigger' || target.name === 'dashboardCronTrigger') {
                this.captureDraftState();
                this.scheduleAutoSave();
            }
        });
    },

    async loadConfig() {
        this.cacheDom();
        if (!this.dom.page) return;

        try {
            const data = await API.get('get_email_config');
            this.configState = this.normalizeConfig(data.config || {});
            this.renderAll();
        } catch (e) {
            UI.notice(e.message || 'Erreur chargement configuration email.', 'error');
        }
    },

    normalizeConfig(config) {
        const defaults = {
            provider: 'brevo',
            reply_mode: 'noreply',
            reply_to_email: '',
            reply_to_name: '',
            limits: {
                per_hour: 100,
                per_day: 1000,
                warmup_mode: '0'
            },
            admin: {
                batch_size: 50,
                batch_delay: 1,
                max_retries: 5,
                retry_delay: 300,
                retry_strategy: 'fixed',
                provider_priority: '',
                cooldown_after_429: 1800,
                concurrent_workers: 1,
                api_timeout: 30,
                session_lifetime: 3600,
                log_retention: 90,
                debug_mode: 0,
                auto_refresh: 1
            },
            cron: {
                enabled: 1,
                token: '',
                expires_at: 0,
                auto_trigger_on_publish: 1,
                auto_trigger_on_dashboard: 0,
                max_runs: 20
            },
            providers: {
                brevo: {
                    sender_email: '',
                    sender_name: '',
                    api_key: ''
                },
                mailjet: {
                    sender_email: '',
                    sender_name: '',
                    api_key: '',
                    api_secret: ''
                },
                aws_ses: {
                    sender_email: '',
                    sender_name: '',
                    access_key: '',
                    secret_key: '',
                    region: ''
                },
                smtp: {
                    sender_email: '',
                    sender_name: '',
                    host: '',
                    port: '',
                    username: '',
                    password: '',
                    encryption: 'tls'
                },
                mailgun: {
                    sender_email: '',
                    sender_name: '',
                    api_key: '',
                    domain: '',
                    region: 'api.eu.mailgun.net'
                },
                sendpulse: {
                    sender_email: '',
                    sender_name: '',
                    user_id: '',
                    secret: ''
                },
                mailrelay: {
                    sender_email: '',
                    sender_name: '',
                    api_key: '',
                    api_url: ''
                },
                rapidmail: {
                    sender_email: '',
                    sender_name: '',
                    username: '',
                    password: ''
                },
                benchmarkmail: {
                    sender_email: '',
                    sender_name: '',
                    api_key: '',
                    api_url: ''
                }
            }
        };

        const out = {
            ...defaults,
            ...config,
            limits: {
                ...defaults.limits,
                ...(config.limits || {})
            },
            admin: {
                ...defaults.admin,
                ...(config.admin || {})
            },
            cron: {
                ...defaults.cron,
                ...(config.cron || {})
            },
            providers: {}
        };

        Object.keys(defaults.providers).forEach((provider) => {
            out.providers[provider] = {
                ...defaults.providers[provider],
                ...((config.providers || {})[provider] || {})
            };
        });

        return out;
    },

    renderAll() {
        if (!this.configState) return;

        this.renderGlobalFields();
        this.renderAdvancedFields();
        this.renderProviderPanel(this.configState.provider);
        this.renderProviderFields(this.configState.provider);
    },

    renderGlobalFields() {
        const config = this.configState;

        this.setValue('activeProvider', config.provider || 'brevo');
        this.setValue('replyToEmail', config.reply_to_email || '');
        this.setValue('replyToName', config.reply_to_name || '');

        this.setRadio('replyMode', config.reply_mode === 'reply_to' ? 'reply_to' : 'noreply');
        this.setRadio('warmupMode', String(config.limits.warmup_mode ?? '0'));

        this.setValue('maxPerHour', config.limits.per_hour ?? 100);
        this.setValue('maxPerDay', config.limits.per_day ?? 1000);
    },

    renderAdvancedFields() {
        const admin = this.configState.admin || {};
        const cron = this.configState.cron || {};

        this.setValue('batchSize', admin.batch_size ?? 50);
        this.setValue('batchDelay', admin.batch_delay ?? 1);
        this.setValue('maxRetries', admin.max_retries ?? 5);
        this.setValue('retryDelay', admin.retry_delay ?? 300);
        this.setValue('retryStrategy', admin.retry_strategy ?? 'fixed');
        this.setValue('providerPriority', admin.provider_priority ?? '');
        this.setValue('cooldownAfter429', admin.cooldown_after_429 ?? 1800);
        this.setValue('concurrentWorkers', admin.concurrent_workers ?? 1);
        this.setValue('apiTimeout', admin.api_timeout ?? 30);
        this.setValue('sessionLifetime', admin.session_lifetime ?? 3600);
        this.setValue('logRetention', admin.log_retention ?? 90);

        this.setRadio('debugMode', String(admin.debug_mode ?? 0));
        this.setRadio('cronAutoTrigger', String(cron.auto_trigger_on_publish ?? 1));
        this.setRadio('dashboardCronTrigger', String(cron.auto_trigger_on_dashboard ?? 0));

        this.setValue('cronToken', cron.token ?? '');
        this.setValue('cronTokenExpiration', this.formatCronExpiration(cron.expires_at ?? 0));
    },

    renderProviderPanel(provider) {
        this.dom.providerPanels.forEach((panel) => {
            panel.classList.add('hidden');
        });

        document.querySelector(`[data-provider-panel="${provider}"]`)?.classList.remove('hidden');
    },

    renderProviderFields(provider) {
        const p = this.configState?.providers?.[provider] || {};

        if (provider === 'brevo') {
            this.setValue('brevoSenderEmail', p.sender_email || '');
            this.setValue('brevoSenderName', p.sender_name || '');
            this.setValue('brevoApiKey', p.api_key || '');
        }

        if (provider === 'mailjet') {
            this.setValue('mailjetSenderEmail', p.sender_email || '');
            this.setValue('mailjetSenderName', p.sender_name || '');
            this.setValue('mailjetApiKey', p.api_key || '');
            this.setValue('mailjetApiSecret', p.api_secret || '');
        }

        if (provider === 'aws_ses') {
            this.setValue('awsSesSenderEmail', p.sender_email || '');
            this.setValue('awsSesSenderName', p.sender_name || '');
            this.setValue('awsSesAccessKey', p.access_key || '');
            this.setValue('awsSesSecretKey', p.secret_key || '');
            this.setValue('awsSesRegion', p.region || '');
        }

        if (provider === 'smtp') {
            this.setValue('smtpSenderEmail', p.sender_email || '');
            this.setValue('smtpSenderName', p.sender_name || '');
            this.setValue('smtpHost', p.host || '');
            this.setValue('smtpPort', p.port || '');
            this.setValue('smtpUsername', p.username || '');
            this.setValue('smtpPassword', p.password || '');
            this.setValue('smtpEncryption', p.encryption || 'tls');
        }

        if (provider === 'mailgun') {
            this.setValue('mailgunSenderEmail', p.sender_email || '');
            this.setValue('mailgunSenderName', p.sender_name || '');
            this.setValue('mailgunApiKey', p.api_key || '');
            this.setValue('mailgunDomain', p.domain || '');
            this.setValue('mailgunRegion', p.region || 'api.eu.mailgun.net');
        }

        if (provider === 'sendpulse') {
            this.setValue('sendpulseSenderEmail', p.sender_email || '');
            this.setValue('sendpulseSenderName', p.sender_name || '');
            this.setValue('sendpulseUserId', p.user_id || '');
            this.setValue('sendpulseSecret', p.secret || '');
        }

        if (provider === 'mailrelay') {
            this.setValue('mailrelaySenderEmail', p.sender_email || '');
            this.setValue('mailrelaySenderName', p.sender_name || '');
            this.setValue('mailrelayApiKey', p.api_key || '');
            this.setValue('mailrelayApiUrl', p.api_url || '');
        }

        if (provider === 'rapidmail') {
            this.setValue('rapidmailSenderEmail', p.sender_email || '');
            this.setValue('rapidmailSenderName', p.sender_name || '');
            this.setValue('rapidmailUsername', p.username || '');
            this.setValue('rapidmailPassword', p.password || '');
        }

        if (provider === 'benchmarkmail') {
            this.setValue('benchmarkSenderEmail', p.sender_email || '');
            this.setValue('benchmarkSenderName', p.sender_name || '');
            this.setValue('benchmarkApiKey', p.api_key || '');
            this.setValue('benchmarkApiUrl', p.api_url || '');
        }
    },

    collectProviderFields(provider) {
        if (provider === 'brevo') {
            return {
                sender_email: this.getValue('brevoSenderEmail'),
                sender_name: this.getValue('brevoSenderName'),
                api_key: this.getValue('brevoApiKey')
            };
        }

        if (provider === 'mailjet') {
            return {
                sender_email: this.getValue('mailjetSenderEmail'),
                sender_name: this.getValue('mailjetSenderName'),
                api_key: this.getValue('mailjetApiKey'),
                api_secret: this.getValue('mailjetApiSecret')
            };
        }

        if (provider === 'aws_ses') {
            return {
                sender_email: this.getValue('awsSesSenderEmail'),
                sender_name: this.getValue('awsSesSenderName'),
                access_key: this.getValue('awsSesAccessKey'),
                secret_key: this.getValue('awsSesSecretKey'),
                region: this.getValue('awsSesRegion')
            };
        }

        if (provider === 'smtp') {
            return {
                sender_email: this.getValue('smtpSenderEmail'),
                sender_name: this.getValue('smtpSenderName'),
                host: this.getValue('smtpHost'),
                port: this.getValue('smtpPort'),
                username: this.getValue('smtpUsername'),
                password: this.getValue('smtpPassword'),
                encryption: this.getValue('smtpEncryption', 'tls')
            };
        }

        if (provider === 'mailgun') {
            return {
                sender_email: this.getValue('mailgunSenderEmail'),
                sender_name: this.getValue('mailgunSenderName'),
                api_key: this.getValue('mailgunApiKey'),
                domain: this.getValue('mailgunDomain'),
                region: this.getValue('mailgunRegion', 'api.eu.mailgun.net')
            };
        }

        if (provider === 'sendpulse') {
            return {
                sender_email: this.getValue('sendpulseSenderEmail'),
                sender_name: this.getValue('sendpulseSenderName'),
                user_id: this.getValue('sendpulseUserId'),
                secret: this.getValue('sendpulseSecret')
            };
        }

        if (provider === 'mailrelay') {
            return {
                sender_email: this.getValue('mailrelaySenderEmail'),
                sender_name: this.getValue('mailrelaySenderName'),
                api_key: this.getValue('mailrelayApiKey'),
                api_url: this.getValue('mailrelayApiUrl')
            };
        }

        if (provider === 'rapidmail') {
            return {
                sender_email: this.getValue('rapidmailSenderEmail'),
                sender_name: this.getValue('rapidmailSenderName'),
                username: this.getValue('rapidmailUsername'),
                password: this.getValue('rapidmailPassword')
            };
        }

        if (provider === 'benchmarkmail') {
            return {
                sender_email: this.getValue('benchmarkSenderEmail'),
                sender_name: this.getValue('benchmarkSenderName'),
                api_key: this.getValue('benchmarkApiKey'),
                api_url: this.getValue('benchmarkApiUrl')
            };
        }

        return {};
    },

    captureDraftState() {
        if (!this.configState) {
            this.configState = this.normalizeConfig({});
        }

        const provider = this.getValue('activeProvider', this.configState.provider || 'brevo');
        this.configState.provider = provider;

        this.configState.reply_mode = this.getRadio('replyMode', 'noreply');
        this.configState.reply_to_email = this.getValue('replyToEmail');
        this.configState.reply_to_name = this.getValue('replyToName');

        this.configState.limits = {
            per_hour: this.toInt(this.getValue('maxPerHour')),
            per_day: this.toInt(this.getValue('maxPerDay')),
            warmup_mode: this.getRadio('warmupMode', '0')
        };

        this.configState.admin = {
            ...(this.configState.admin || {}),
            batch_size: this.toInt(this.getValue('batchSize')),
            batch_delay: this.toFloat(this.getValue('batchDelay')),
            max_retries: this.toInt(this.getValue('maxRetries')),
            retry_delay: this.toInt(this.getValue('retryDelay')),
            retry_strategy: this.getValue('retryStrategy', 'fixed'),
            provider_priority: this.getValue('providerPriority'),
            cooldown_after_429: this.toInt(this.getValue('cooldownAfter429')),
            concurrent_workers: this.toInt(this.getValue('concurrentWorkers')),
            api_timeout: this.toInt(this.getValue('apiTimeout')),
            session_lifetime: this.toInt(this.getValue('sessionLifetime')),
            log_retention: this.toInt(this.getValue('logRetention')),
            debug_mode: this.toInt(this.getRadio('debugMode', '0')),
            auto_refresh: 1
        };

        this.configState.cron = {
            ...(this.configState.cron || {}),
            enabled: 1,
            token: this.getValue('cronToken'),
            expires_at: this.parseCronExpiration(this.getValue('cronTokenExpiration')),
            auto_trigger_on_publish: this.toInt(this.getRadio('cronAutoTrigger', '1')),
            auto_trigger_on_dashboard: this.toInt(this.getRadio('dashboardCronTrigger', '0')),
            max_runs: this.toInt(this.getValue('concurrentWorkers')) || 20
        };

        this.configState.providers[provider] = this.collectProviderFields(provider);
    },

    handleProviderChange() {
        if (!this.configState) {
            this.configState = this.normalizeConfig({});
        }

        const previousProvider = this.configState.provider || 'brevo';
        this.configState.providers[previousProvider] = this.collectProviderFields(previousProvider);

        const newProvider = this.getValue('activeProvider', 'brevo');
        this.configState.provider = newProvider;

        this.renderProviderPanel(newProvider);
        this.renderProviderFields(newProvider);
        this.scheduleAutoSave();
    },

    buildPayload() {
        this.captureDraftState();

        return {
            provider: this.configState.provider,
            reply_mode: this.configState.reply_mode,
            reply_to_email: this.configState.reply_to_email,
            reply_to_name: this.configState.reply_to_name,

            limits: {
                per_hour: this.normalizeLimitValue(this.configState.limits.per_hour),
                per_day: this.normalizeLimitValue(this.configState.limits.per_day),
                warmup_mode: String(this.configState.limits.warmup_mode ?? '0')
            },

            admin: {
                batch_size: Math.max(1, this.toInt(this.configState.admin.batch_size || 50)),
                batch_delay: Math.max(0, this.toFloat(this.configState.admin.batch_delay || 1)),
                max_retries: Math.max(0, this.toInt(this.configState.admin.max_retries || 5)),
                retry_delay: Math.max(0, this.toInt(this.configState.admin.retry_delay || 300)),
                retry_strategy: this.configState.admin.retry_strategy || 'fixed',
                provider_priority: this.configState.admin.provider_priority || '',
                cooldown_after_429: Math.max(0, this.toInt(this.configState.admin.cooldown_after_429 || 1800)),
                concurrent_workers: Math.max(1, this.toInt(this.configState.admin.concurrent_workers || 1)),
                api_timeout: Math.max(1, this.toInt(this.configState.admin.api_timeout || 30)),
                session_lifetime: Math.max(300, this.toInt(this.configState.admin.session_lifetime || 3600)),
                log_retention: Math.max(1, this.toInt(this.configState.admin.log_retention || 90)),
                debug_mode: this.toInt(this.configState.admin.debug_mode || 0),
                auto_refresh: 1
            },

            cron: {
                enabled: 1,
                token: this.configState.cron.token || '',
                expires_at: this.toInt(this.configState.cron.expires_at || 0),
                auto_trigger_on_publish: this.toInt(this.configState.cron.auto_trigger_on_publish || 1),
                auto_trigger_on_dashboard: this.toInt(this.configState.cron.auto_trigger_on_dashboard || 0),
                max_runs: Math.max(1, this.toInt(this.configState.cron.max_runs || 20))
            },

            brevo: this.configState.providers.brevo || {},
            mailjet: this.configState.providers.mailjet || {},
            aws_ses: this.configState.providers.aws_ses || {},
            smtp: this.configState.providers.smtp || {},
            mailgun: this.configState.providers.mailgun || {},
            sendpulse: this.configState.providers.sendpulse || {},
            mailrelay: this.configState.providers.mailrelay || {},
            rapidmail: this.configState.providers.rapidmail || {},
            benchmarkmail: this.configState.providers.benchmarkmail || {}
        };
    },

    normalizeLimitValue(value) {
        const n = this.toInt(value);
        return n < 0 ? 0 : n;
    },

    scheduleAutoSave() {
        clearTimeout(this.autoSaveTimer);
        this.autoSaveTimer = setTimeout(() => {
            this.saveConfig(false);
        }, this.autoSaveDelay);
    },

    async saveConfig(showNotice = true) {
        if (this.saving) {
            this.pendingSave = true;
            return;
        }

        this.saving = true;

        try {
            const payload = this.buildPayload();
            await API.post('save_email_config', payload);

            if (showNotice) {
                UI.notice('Configuration email enregistrée.', 'success');
            }
        } catch (e) {
            UI.notice(e.message || 'Erreur enregistrement configuration email.', 'error');
        } finally {
            this.saving = false;

            if (this.pendingSave) {
                this.pendingSave = false;
                this.scheduleAutoSave();
            }
        }
    },

    async sendTestEmail() {
        const email = this.getValue('testRecipientEmail');

        if (!email) {
            UI.notice('Veuillez saisir un email destinataire.', 'error');
            return;
        }

        try {
            await this.saveConfig(false);

            const response = await API.post('test_email', {
                email,
                reply_mode: this.getRadio('replyMode', 'noreply'),
                reply_to_email: this.getValue('replyToEmail'),
                reply_to_name: this.getValue('replyToName')
            });

            UI.notice(response?.success ? 'Email de test envoyé.' : 'Email de test traité.', 'success');

            if (window.Health?.load) {
                await Health.load();
            }

            if (window.PublicationsModule?.load) {
                await PublicationsModule.load();
            }
        } catch (e) {
            UI.notice(e.message || 'Erreur test email.', 'error');
        }
    },

    generateCronToken() {
        const token = this.randomToken(32);
        const expiresAt = new Date(Date.now() + 24 * 60 * 60 * 1000);

        this.setValue('cronToken', token);
        this.setValue('cronTokenExpiration', this.formatDateTime(expiresAt));

        UI.notice('Token cron généré.', 'info');
    },

    setValue(id, value) {
        const el = document.getElementById(id);
        if (el) {
            el.value = value ?? '';
        }
    },

    getValue(id, fallback = '') {
        const el = document.getElementById(id);
        if (!el) return fallback;
        return typeof el.value === 'string' ? el.value.trim() : fallback;
    },

    setRadio(name, value) {
        document.querySelectorAll(`input[name="${name}"]`).forEach((input) => {
            input.checked = input.value === String(value);
        });
    },

    getRadio(name, fallback = '') {
        return document.querySelector(`input[name="${name}"]:checked`)?.value ?? fallback;
    },

    toInt(value) {
        const n = parseInt(String(value ?? '').trim(), 10);
        return Number.isNaN(n) ? 0 : n;
    },

    toFloat(value) {
        const n = parseFloat(String(value ?? '').trim().replace(',', '.'));
        return Number.isNaN(n) ? 0 : n;
    },

    parseCronExpiration(value) {
        const raw = String(value || '').trim();
        if (!raw) return 0;

        const date = new Date(raw.replace(' ', 'T'));
        if (Number.isNaN(date.getTime())) return 0;

        return Math.floor(date.getTime() / 1000);
    },

    formatCronExpiration(timestamp) {
        const ts = Number(timestamp || 0);
        if (!ts) return '';
        return this.formatDateTime(new Date(ts * 1000));
    },

    formatDateTime(date) {
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        const h = String(date.getHours()).padStart(2, '0');
        const i = String(date.getMinutes()).padStart(2, '0');
        const s = String(date.getSeconds()).padStart(2, '0');

        return `${y}-${m}-${d} ${h}:${i}:${s}`;
    },

    randomToken(length = 32) {
        const chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        let out = '';

        for (let i = 0; i < length; i++) {
            out += chars[Math.floor(Math.random() * chars.length)];
        }

        return out;
    }
};