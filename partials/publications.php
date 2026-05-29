<div class="publications-page">

    <section class="panel">
    <div class="panel-header">
        <div>
            <h2>Nouvelle publication</h2>
            <p class="panel-subtitle">Préparez votre message transactionnel, testez-le puis publiez-le.</p>
        </div>
    </div>

    <div class="panel-body">
        <div class="publication-top-grid">
            <div class="publication-main-column">
                <div class="form-row">
                    <div class="form-group">
                        <label for="publicationInternalTitle">Titre interne</label>
                        <input
                            type="text"
                            id="publicationInternalTitle"
                            class="input"
                            placeholder="Ex: Notification de mise à jour"
                        >
                    </div>

                    <div class="form-group">
                        <label for="publicationSubject">Sujet</label>
                        <input
                            type="text"
                            id="publicationSubject"
                            class="input"
                            placeholder="Ex: Votre mise à jour est disponible"
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="publicationHtml">Contenu HTML</label>
                    <textarea
                        id="publicationHtml"
                        class="textarea publication-editor"
                        rows="14"
                        placeholder="<html><body><h1>Bonjour</h1><p>Votre contenu HTML ici...</p></body></html>"
                    ></textarea>
                </div>

                <div class="action-bar action-bar-inline">
                    <div class="action-group">
                        <button id="previewPublicationBtn" type="button" class="btn btn-secondary">
    Voir en riche texte
</button>

                        <button id="publishPublicationBtn" type="button" class="btn btn-primary">
    Publier
</button>
                    </div>
                </div>
            </div>

            <div class="publication-side-column">
                <div class="form-group">
                    <label for="publicationTestEmail">Email de test</label>
                    <input
                        type="email"
                        id="publicationTestEmail"
                        class="input"
                        placeholder="test@exemple.com"
                    >
                </div>

                <button id="sendPublicationTestBtn" type="button" class="btn btn-warning btn-full">
    Envoyer un test
</button>
            </div>
        </div>
    </div>
</section>

    <section class="panel">
        <div class="panel-header">
            <div>
                <h3>Aperçu riche texte</h3>
                <p class="panel-subtitle">Le rendu HTML s’affiche ici avant l’envoi ou la publication.</p>
            </div>
        </div>

        <div class="panel-body">
            <div id="publicationPreviewEmpty" class="empty-state">
                Aucun aperçu disponible.
            </div>

            <div id="publicationPreviewWrap" class="publication-preview-wrap hidden">
                <iframe
    id="publicationPreviewFrame"
    class="publication-preview-frame"
    title="Aperçu de la publication"
    sandbox=""
></iframe>
            </div>
        </div>
    </section>

    <section class="panel">
    <div class="panel-header">
        <div>
            <h3>Publications enregistrées</h3>
            <p class="panel-subtitle">Historique des publications créées et envoyées.</p>
        </div>

        <div class="action-group">
            <button id="selectAllPublicationsBtn" class="btn btn-secondary">
                Tout sélectionner
            </button>

            <button id="clearAllPublicationsBtn" class="btn btn-secondary">
                Tout désélectionner
            </button>

            <button id="deleteSelectedPublicationsBtn" class="btn btn-danger">
                Supprimer la sélection
            </button>
        </div>
    </div>

    <div class="panel-body">
        <div class="table-wrap">
            <table class="table" id="publicationsTable">
                <thead>
                    <tr>
                        <th style="width: 70px;">#</th>
                        <th>Titre interne</th>
                        <th>Sujet</th>
                        <th style="width: 110px;">Envoyés</th>
                        <th style="width: 110px;">En queue</th>
                        <th style="width: 110px;">Échecs</th>
                        <th style="width: 180px;">Date</th>
                        <th style="width: 140px;">Statut</th>
                        <th style="width: 150px;">Actions</th>
                    </tr>
                </thead>
                <tbody id="publicationsTableBody">
                    <tr>
                        <td colspan="9" class="table-empty">
                            Aucune publication enregistrée.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

</div>