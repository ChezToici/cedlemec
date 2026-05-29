<div class="users-page">

    <div class="users-top-grid">

        <section class="panel users-import-panel">
            <div class="panel-header">
                <div>
                    <h2>Importer des contacts</h2>
                    <p class="panel-subtitle">Collez vos emails ou chargez un fichier pour préparer l’import.</p>
                </div>
            </div>

            <div class="panel-body">
                <div class="form-group">
                    <label for="usersPasteInput">Coller du texte</label>
                    <textarea
                        id="usersPasteInput"
                        class="textarea textarea-compact"
                        rows="8"
                        placeholder="Un email par ligne&#10;contact1@email.com&#10;contact2@email.com&#10;contact3@email.com"
                    ></textarea>
                    <small class="field-help">Un email par ligne.</small>
                </div>

                <div class="form-group">
                    <label for="usersFileInput">Importer un fichier CSV / TXT</label>
                    <input
                        type="file"
                        id="usersFileInput"
                        class="input"
                        accept=".csv,.txt"
                    >
                </div>

                <div class="action-bar action-bar-inline">
                    <div class="action-group">
                        <button id="previewUsersBtn" class="btn btn-secondary">
                            Prévisualiser
                        </button>

                        <button id="importUsersBtn" class="btn btn-primary">
                            Ajouter ces contacts
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <section class="panel users-summary-panel">
            <div class="panel-header">
                <div>
                    <h3>Résumé import</h3>
                    <p class="panel-subtitle">Analyse rapide des données détectées.</p>
                </div>
            </div>

            <div class="panel-body">
                <div class="summary-stack">
                    <div class="summary-badge">
                        <span class="summary-badge-label">Lignes analysées</span>
                        <strong id="summaryTotalLines">0</strong>
                    </div>

                    <div class="summary-badge">
                        <span class="summary-badge-label">Emails détectés</span>
                        <strong id="summaryDetectedEmails">0</strong>
                    </div>

                    <div class="summary-badge">
                        <span class="summary-badge-label">Valides</span>
                        <strong id="summaryValidEmails">0</strong>
                    </div>

                    <div class="summary-badge">
                        <span class="summary-badge-label">Invalides</span>
                        <strong id="summaryInvalidEmails">0</strong>
                    </div>

                    <div class="summary-badge">
                        <span class="summary-badge-label">Doublons</span>
                        <strong id="summaryDuplicates">0</strong>
                    </div>
                </div>
            </div>
        </section>

    </div>

    <section class="panel">
        <div class="panel-header">
            <div>
                <h3>Prévisualisation</h3>
                <p class="panel-subtitle">Les emails détectés s’affichent ici ligne par ligne avant l’ajout.</p>
            </div>
        </div>

        <div class="panel-body">
            <div class="table-wrap">
                <table class="table" id="usersPreviewTable">
                    <thead>
                        <tr>
                            <th style="width: 90px;">#</th>
                            <th>Email détecté</th>
                            <th style="width: 160px;">Statut</th>
                        </tr>
                    </thead>
                    <tbody id="usersPreviewBody">
                        <tr>
                            <td colspan="3" class="table-empty">
                                Aucune prévisualisation disponible.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

</div>