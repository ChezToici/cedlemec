<div class="health-page">

    <!-- HEADER / STATUS GLOBAL -->
    <section class="monitor-topbar">
        <div class="monitor-topbar-left">
            <div class="monitor-pill success">
                <span class="monitor-pill-dot"></span>
                <span id="monitorGlobalStatus">SYSTEM HEALTHY</span>
            </div>

            <div class="monitor-pill info">
                Queue:
                <strong id="monitorQueueStatus">Active</strong>
            </div>

            <div class="monitor-pill info">
                Provider:
                <strong id="monitorActiveProvider">-</strong>
            </div>

            <div class="monitor-pill neutral">
                Heure serveur:
                <strong id="monitorServerTime">--:--:--</strong>
            </div>
        </div>

        <div class="monitor-topbar-right">
            <div class="monitor-pill neutral">
                <span id="monitorSentToday">0</span>&nbsp;Emails Sent Today
            </div>

            <button id="refreshHealthBtn" class="btn btn-secondary">
                Actualiser
            </button>
        </div>
    </section>

    <!-- KPI CARDS -->
    <section class="monitor-kpi-grid">
        <div class="stat-card">
            <div class="stat-label">Sent</div>
            <div class="stat-value" id="kpiSent">0</div>
            <div class="stat-trend positive" id="kpiSentTrend">+0%</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Failed</div>
            <div class="stat-value" id="kpiFailed">0</div>
            <div class="stat-trend negative" id="kpiFailedTrend">0 incident</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Queue</div>
            <div class="stat-value" id="kpiQueue">0</div>
            <div class="stat-trend neutral" id="kpiQueueTrend">0 pending</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Rate Limited</div>
            <div class="stat-value" id="kpiRateLimited">0</div>
            <div class="stat-trend warning" id="kpiRateLimitedTrend">Stable</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Bounce</div>
            <div class="stat-value" id="kpiBounce">0</div>
            <div class="stat-trend warning" id="kpiBounceTrend">0%</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Active Providers</div>
            <div class="stat-value" id="kpiProviders">0</div>
            <div class="stat-trend neutral" id="kpiProvidersTrend">Available</div>
        </div>
    </section>

    <!-- LIVE EVENTS | PROVIDERS -->
    <section class="monitor-main-grid">

        <div class="panel monitor-live-panel">
            <div class="panel-header">
                <div>
                    <h3>Live Events</h3>
                    <p class="panel-subtitle">Flux d’activité temps réel des envois, retries et blocages.</p>
                </div>
            </div>

            <div class="panel-body">
                <div class="live-events-feed" id="liveEventsFeed">
                    <div class="live-event-row">
                        <span class="live-event-time">--:--</span>
                        <span class="badge badge-info">INFO</span>
                        <span class="live-event-text">Aucun événement disponible.</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="panel monitor-providers-panel">
            <div class="panel-header">
                <div>
                    <h3>Providers Status</h3>
                    <p class="panel-subtitle">État, quota et santé de chaque provider.</p>
                </div>
            </div>

            <div class="panel-body">
                <div class="providers-stack" id="providersStatusList">

                    <div class="provider-card">
                        <div class="provider-card-top">
                            <div>
                                <h4>MAILGUN</h4>
                                <p>Today: <span>0</span> • Hour: <span>0</span> • Errors: <span>0</span></p>
                            </div>
                            <span class="badge badge-success">ACTIVE</span>
                        </div>

                        <div class="provider-quota">
                            <div class="provider-quota-bar">
                                <span style="width: 20%;"></span>
                            </div>
                        </div>

                        <div class="provider-meta">
                            <span>Health: GOOD</span>
                            <span>Latency: 0 ms</span>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </section>

    <!-- QUEUE TABLE -->
    <section class="panel">
        <div class="panel-header">
            <div>
                <h3>Email Queue</h3>
                <p class="panel-subtitle">Vue détaillée de la file d’attente et des statuts d’envoi.</p>
            </div>

            <div class="action-group">
                 <input
                     type="text"
                     id="queueSearchInput"
                     class="search-input"
                     placeholder="Rechercher un email..."
                 >
             
                 <button id="processQueueBtn" class="btn btn-primary">
                     Traiter la queue
                 </button>
             
                 <button id="retryQueueBtn" class="btn btn-warning">
                     Relancer retries/failed
                 </button>
             
                 <button id="clearQueueBtn" class="btn btn-danger">
                     Vider la queue
                 </button>
             
                 <button id="refreshQueueBtn" class="btn btn-secondary">
                     Refresh
                 </button>
             </div>
        </div>

        <div class="panel-body">
            <div class="table-wrap">
                <table class="table" id="queueTable">
                    <thead>
                        <tr>
                            <th>Email</th>
                            <th>Provider</th>
                            <th>Status</th>
                            <th>Retries</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody id="queueTableBody">
                        <tr>
                            <td colspan="5" class="table-empty">
                                Aucune donnée de queue.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="table-pagination">
                <div class="table-pagination-info" id="queuePaginationInfo">
                    0 ligne
                </div>

                <div class="table-pagination-actions">
                    <button class="btn btn-ghost" id="queuePrevPageBtn">Précédent</button>
                    <button class="btn btn-ghost" id="queueNextPageBtn">Suivant</button>
                </div>
            </div>
        </div>
    </section>

    <!-- GRAPHS & ANALYTICS -->
    <section class="monitor-charts-grid">
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Sent Graph</h3>
                    <p class="panel-subtitle">Emails envoyés par heure.</p>
                </div>
            </div>

            <div class="panel-body">
                <div class="chart-placeholder" id="sentGraph">
                    Graphique emails/heure
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Error Graph</h3>
                    <p class="panel-subtitle">Erreurs, retries et incidents par heure.</p>
                </div>
            </div>

            <div class="panel-body">
                <div class="chart-placeholder" id="errorGraph">
                    Graphique erreurs/heure
                </div>
            </div>
        </div>
    </section>

    <!-- SYSTEM HEALTH -->
    <section class="panel">
        <div class="panel-header">
            <div>
                <h3>System Health</h3>
                <p class="panel-subtitle">Vue technique de l’état système et de l’exécution des workers.</p>
            </div>

            <div class="action-group">
                <button id="resetLimitsBtn" class="btn btn-danger">
                    Réinitialiser les limites
                </button>
            </div>
        </div>

        <div class="panel-body">
            <div class="system-health-grid">
                <div class="health-mini-card">
                    <span class="health-mini-label">CPU Usage</span>
                    <strong id="sysCpuUsage">0%</strong>
                </div>

                <div class="health-mini-card">
                    <span class="health-mini-label">RAM Usage</span>
                    <strong id="sysRamUsage">0%</strong>
                </div>

                <div class="health-mini-card">
                    <span class="health-mini-label">Disk Usage</span>
                    <strong id="sysDiskUsage">0%</strong>
                </div>

                <div class="health-mini-card">
                    <span class="health-mini-label">PHP Memory</span>
                    <strong id="sysPhpMemory">0 MB</strong>
                </div>

                <div class="health-mini-card">
                    <span class="health-mini-label">Cron Last Run</span>
                    <strong id="sysCronLastRun">-</strong>
                </div>

                <div class="health-mini-card">
                    <span class="health-mini-label">Queue Workers</span>
                    <strong id="sysQueueWorkers">0</strong>
                </div>
            </div>
        </div>
    </section>

</div>