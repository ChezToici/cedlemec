<div class="logs-page">

    <section class="panel">
        <div class="panel-header">
            <div>
                <h2>Logs emails</h2>
                <p class="panel-subtitle">Suivi détaillé des statuts d’envoi et d’activité par email.</p>
            </div>

            <div class="action-group">
    <button id="selectAllLogsBtn" class="btn btn-secondary">
        Tout sélectionner
    </button>

    <button id="clearAllLogsBtn" class="btn btn-secondary">
        Tout désélectionner
    </button>

    <button id="deleteSelectedLogsBtn" class="btn btn-danger">
        Supprimer la sélection
    </button>

    <button id="refreshLogsBtn" class="btn btn-secondary">
        Actualiser
    </button>
</div>
        </div>

        <div class="panel-body">
            <div class="logs-filters">
                <input
                    type="text"
                    id="logsSearchInput"
                    class="search-input"
                    placeholder="Rechercher email ou erreur..."
                >

                <select id="logsStatusFilter" class="select">
                    <option value="">Tous les statuts</option>
                    <option value="delivered">Délivré</option>
                    <option value="soft_bounced">Soft bounced</option>
                    <option value="hard_bounced">Hard bounced</option>
                    <option value="opened">Ouvert</option>
                    <option value="queued">En queue</option>
                    <option value="clicked">Cliqué</option>
                    <option value="blocked">Bloqué</option>
                    <option value="unsubscribed">Désinscrit</option>
                    <option value="spam">Spam</option>
                </select>

                <select id="logsProviderFilter" class="select">
                    <option value="">Tous les providers</option>
                    <option value="brevo">Brevo</option>
                    <option value="mailjet">Mailjet</option>
                    <option value="aws_ses">AWS SES</option>
                    <option value="smtp">SMTP</option>
                    <option value="mailgun">Mailgun</option>
                    <option value="sendpulse">SendPulse</option>
                    <option value="mailrelay">Mailrelay API</option>
                    <option value="benchmark">Benchmark Email</option>
                </select>
            </div>

            <div class="table-wrap">
                <table class="table" id="logsTable">
                    <thead>
                        <tr>
                            <th style="width: 70px;">#</th>
                            <th style="width: 150px;">Status</th>
                            <th>Contact</th>
                            <th>Subject</th>
                            <th style="width: 150px;">Provider</th>
                            <th style="width: 180px;">Date</th>
                            <th style="width: 120px;">Action</th>
                        </tr>
                    </thead>
                    <tbody id="logsTableBody">
                        <tr>
                            <td colspan="7" class="table-empty">
                                Aucun log email disponible.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="table-pagination">
                <div class="table-pagination-info" id="logsPaginationInfo">
                    0 résultat
                </div>

                <div class="table-pagination-actions">
                    <button class="btn btn-ghost" id="logsPrevPageBtn">Précédent</button>
                    <button class="btn btn-ghost" id="logsNextPageBtn">Suivant</button>
                </div>
            </div>
        </div>
    </section>

</div>