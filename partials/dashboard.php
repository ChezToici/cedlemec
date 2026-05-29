<div class="dashboard-page">

    <!-- HERO / TOPBAR -->
    <section class="dashboard-hero panel">
        <div class="panel-body dashboard-hero-body">
            <div class="dashboard-hero-left">
                <span class="dashboard-kicker">Cedlemec Transactional</span>
                <h1 class="dashboard-title">Vue d’ensemble</h1>
                <p class="dashboard-subtitle">
                    Suivez votre activité d’envoi, vos alertes et vos opérations clés depuis une seule page.
                </p>

                <div class="dashboard-hero-badges">
                    <span class="status-badge success" id="dashboardGlobalStatus">Système opérationnel</span>
                    <span class="status-badge neutral">Provider actif: <strong id="dashboardActiveProvider">-</strong></span>
                    <span class="status-badge neutral">Heure serveur: <strong id="dashboardServerTime">--:--:--</strong></span>
                </div>
            </div>

            <div class="dashboard-hero-right">
                <div class="dashboard-highlight-card">
                    <span class="dashboard-highlight-label">Envoyés aujourd’hui</span>
                    <strong class="dashboard-highlight-value" id="dashboardSentToday">0</strong>
                    <span class="dashboard-highlight-meta" id="dashboardSentTrend">Activité du jour</span>
                </div>

                <button id="dashboardRefreshBtn" class="btn btn-secondary">
                    Actualiser
                </button>
            </div>
        </div>
    </section>

    <!-- KPI -->
    <section class="dashboard-kpi-grid">
        <div class="stat-card">
            <div class="stat-label">Emails envoyés</div>
            <div class="stat-value" id="dashboardStatSent">0</div>
            <div class="stat-trend positive">Aujourd’hui</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">En queue</div>
            <div class="stat-value" id="dashboardStatQueued">0</div>
            <div class="stat-trend neutral">À traiter</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Échecs</div>
            <div class="stat-value" id="dashboardStatFailed">0</div>
            <div class="stat-trend negative">Incidents</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Utilisateurs</div>
            <div class="stat-value" id="dashboardStatUsers">0</div>
            <div class="stat-trend neutral">Emails enregistrés</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Publications</div>
            <div class="stat-value" id="dashboardStatPublications">0</div>
            <div class="stat-trend neutral">Contenus créés</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Provider actif</div>
            <div class="stat-value" id="dashboardStatProvider">-</div>
            <div class="stat-trend neutral">Configuration actuelle</div>
        </div>
    </section>

    <!-- QUICK ACTIONS -->
    <section class="panel">
        <div class="panel-header">
            <div>
                <h3>Actions rapides</h3>
                <p class="panel-subtitle">Accédez directement aux opérations les plus fréquentes.</p>
            </div>
        </div>

        <div class="panel-body">
            <div class="quick-actions-grid">
                <button class="quick-action-card" data-go-tab="users">
                    <span class="quick-action-icon">📥</span>
                    <span class="quick-action-title">Importer des contacts</span>
                    <span class="quick-action-text">Ajouter une nouvelle liste d’emails.</span>
                </button>

                <button class="quick-action-card" data-go-tab="publications">
                    <span class="quick-action-icon">📨</span>
                    <span class="quick-action-title">Nouvelle publication</span>
                    <span class="quick-action-text">Créer, tester et publier un message.</span>
                </button>

                <button class="quick-action-card" data-go-tab="email">
                    <span class="quick-action-icon">⚙️</span>
                    <span class="quick-action-title">Configuration email</span>
                    <span class="quick-action-text">Modifier le provider et les paramètres d’envoi.</span>
                </button>

                <button class="quick-action-card" data-go-tab="health">
                    <span class="quick-action-icon">📊</span>
                    <span class="quick-action-title">Ouvrir monitoring</span>
                    <span class="quick-action-text">Voir la queue, les événements et la santé système.</span>
                </button>
            </div>
        </div>
    </section>

    <!-- ALERTS + SYSTEM -->
    <section class="dashboard-main-grid">
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Alertes et activité</h3>
                    <p class="panel-subtitle">Événements récents, blocages et erreurs prioritaires.</p>
                </div>
            </div>

            <div class="panel-body">
                <div class="dashboard-feed" id="dashboardActivityFeed">
                    <div class="dashboard-feed-item">
                        <span class="dashboard-feed-time">--:--</span>
                        <span class="dashboard-feed-badge neutral">INFO</span>
                        <div class="dashboard-feed-content">Aucune activité récente.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Statut système</h3>
                    <p class="panel-subtitle">Résumé opérationnel de la plateforme.</p>
                </div>
            </div>

            <div class="panel-body">
                <div class="overview-list">
                    <div class="overview-item">
                        <span>Queue status</span>
                        <strong id="dashboardQueueStatus">Active</strong>
                    </div>

                    <div class="overview-item">
                        <span>Rate limit</span>
                        <strong id="dashboardRateLimit">Aucun</strong>
                    </div>

                    <div class="overview-item">
                        <span>Dernière erreur</span>
                        <strong id="dashboardLastError">-</strong>
                    </div>

                    <div class="overview-item">
                        <span>Cron last run</span>
                        <strong id="dashboardCronLastRun">-</strong>
                    </div>

                    <div class="overview-item">
                        <span>Worker queue</span>
                        <strong id="dashboardWorkerStatus">-</strong>
                    </div>

                    <div class="overview-item">
                        <span>Temps restant cooldown</span>
                        <strong id="dashboardCooldown">0s</strong>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- PREVIEWS -->
    <section class="dashboard-bottom-grid">
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Dernières publications</h3>
                    <p class="panel-subtitle">Aperçu rapide des publications récemment créées.</p>
                </div>
            </div>

            <div class="panel-body">
                <div class="mini-table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Titre</th>
                                <th>Sujet</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody id="dashboardPublicationsBody">
                            <tr>
                                <td colspan="3" class="table-empty">
                                    Aucune publication récente.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Derniers utilisateurs</h3>
                    <p class="panel-subtitle">Aperçu des derniers emails ajoutés à la plateforme.</p>
                </div>
            </div>

            <div class="panel-body">
                <div class="mini-table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Email</th>
                                <th>Date d’ajout</th>
                            </tr>
                        </thead>
                        <tbody id="dashboardUsersBody">
                            <tr>
                                <td colspan="2" class="table-empty">
                                    Aucun utilisateur récent.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

</div>