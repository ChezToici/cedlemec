<div class="panel">
    <div class="panel-header">
        <div>
            <h2>Utilisateurs</h2>
            <p class="panel-subtitle">Liste complète des emails enregistrés.</p>
        </div>

        <div class="action-group">
            <button id="selectAllUsersBtn" class="btn btn-secondary">
                Tout sélectionner
            </button>

            <button id="clearAllUsersBtn" class="btn btn-secondary">
                Tout désélectionner
            </button>

            <button id="deleteSelectedUsersBtn" class="btn btn-danger">
                Supprimer la sélection
            </button>
        </div>
    </div>

    <div class="panel-body">
        <div class="action-bar">
            <div class="search-box">
                <input
                    type="text"
                    id="usersListSearchInput"
                    class="search-input"
                    placeholder="Rechercher un email..."
                >
            </div>
        </div>

        <div class="table-wrap">
            <table class="table" id="usersListTable">
                <thead>
                    <tr>
                        <th style="width: 60px;">
                            <input type="checkbox" id="selectAllUsersListCheckbox">
                        </th>
                        <th>Email</th>
                        <th style="width: 180px;">Date d’ajout</th>
                        <th style="width: 140px;">Actions</th>
                    </tr>
                </thead>
                <tbody id="usersListTableBody">
                    <tr>
                        <td colspan="4" class="table-empty">
                            Aucun utilisateur enregistré.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="table-pagination">
            <div class="table-pagination-info" id="usersListPaginationInfo">
                0 utilisateur
            </div>

            <div class="table-pagination-actions">
                <button class="btn btn-ghost" id="usersListPrevPageBtn">Précédent</button>
                <button class="btn btn-ghost" id="usersListNextPageBtn">Suivant</button>
            </div>
        </div>
    </div>
</div>