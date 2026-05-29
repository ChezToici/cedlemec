<?php
// admin/index.php
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Admin Dashboard</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="./assets/css/app.css">
    <link rel="stylesheet" href="./assets/css/layout.css">
    <link rel="stylesheet" href="./assets/css/components.css">
    <link rel="stylesheet" href="./assets/css/forms.css">
    <link rel="stylesheet" href="./assets/css/tables.css">
    <link rel="stylesheet" href="./assets/css/responsive.css">
</head>
<body class="login-mode">

<div id="loginScreen" class="login-screen">
    <div class="login-card">
        <div class="login-logo">
            <div class="logo-icon">✉️</div>
            <h1>Cedlemec Transactional</h1>
            <p>Plateforme email transactionnelle</p>
        </div>

        <div id="loginNotice"></div>

        <div class="form-group">
            <label>Identifiant</label>
            <input type="text" id="loginUsername" placeholder="admin">
        </div>

        <div class="form-group">
            <label>Mot de passe</label>
            <input type="password" id="loginPassword" placeholder="••••••••">
        </div>

        <button id="loginBtn" class="btn btn-primary btn-full">
            Connexion
        </button>
    </div>
</div>

<div id="appScreen" class="app hidden">
    <aside class="sidebar">
        <div class="sidebar-top">
            <div class="brand">
                <div class="brand-logo">✉️</div>
                <div class="brand-text">
                    <h2>Cedlemec</h2>
                    <span>Transactional</span>
                </div>
            </div>
        </div>

        <nav class="sidebar-nav">
            <button class="nav-btn active" data-tab="dashboard">
                <span class="nav-icon">📊</span>
                <span>Dashboard</span>
            </button>

            <button class="nav-btn" data-tab="users">
                <span class="nav-icon">👥</span>
                <span>Import Contacts</span>
            </button>

            <button class="nav-btn" data-tab="users-list">
                <span class="nav-icon">📋</span>
                <span>Utilisateurs</span>
            </button>

            <button class="nav-btn" data-tab="publications">
                <span class="nav-icon">📨</span>
                <span>Publications</span>
            </button>

            <button class="nav-btn" data-tab="email">
                <span class="nav-icon">⚙️</span>
                <span>Configuration Email</span>
            </button>

            <button class="nav-btn" data-tab="health">
                <span class="nav-icon">🩺</span>
                <span>Monitoring</span>
            </button>

            <button class="nav-btn" data-tab="logs">
                <span class="nav-icon">🧾</span>
                <span>Logs</span>
            </button>
        </nav>

        <div class="sidebar-bottom">
            <button id="logoutBtn" class="btn btn-danger btn-full">
                Déconnexion
            </button>
        </div>
    </aside>

    <main class="main">
        <header class="topbar">
            <div class="topbar-left">
                <h1 id="pageTitle">Dashboard</h1>
                <p class="topbar-subtitle">
                    Gestion de la plateforme email transactionnelle
                </p>
            </div>

            <div class="topbar-right">
                <div class="status-badge">
                    <span class="status-dot"></span>
                    API Online
                </div>
            </div>
        </header>

        <div id="noticeArea"></div>

        <section class="content-area">
            <div id="tab-dashboard" class="tab-panel">
                <?php include __DIR__ . '/partials/dashboard.php'; ?>
            </div>

            <div id="tab-users" class="tab-panel hidden">
                <?php include __DIR__ . '/partials/users.php'; ?>
            </div>

            <div id="tab-users-list" class="tab-panel hidden">
                <?php include __DIR__ . '/partials/users-list.php'; ?>
            </div>

            <div id="tab-publications" class="tab-panel hidden">
                <?php include __DIR__ . '/partials/publications.php'; ?>
            </div>

            <div id="tab-email" class="tab-panel hidden">
                <?php include __DIR__ . '/partials/email.php'; ?>
            </div>

            <div id="tab-health" class="tab-panel hidden">
                <?php include __DIR__ . '/partials/health.php'; ?>
            </div>

            <div id="tab-logs" class="tab-panel hidden">
                <?php include __DIR__ . '/partials/logs.php'; ?>
            </div>
        </section>
    </main>
</div>

<script src="./assets/js/api.js"></script>
<script src="./assets/js/ui.js"></script>
<script src="./assets/js/auth.js"></script>
<script src="./assets/js/users.js"></script>
<script src="./assets/js/publications.js"></script>
<script src="./assets/js/email.js"></script>
<script src="./assets/js/health.js"></script>
<script src="./assets/js/logs.js"></script>
<script src="./assets/js/utils.js"></script>
<script src="./assets/js/dashboard.js"></script>
<script src="./assets/js/app.js"></script>

</body>
</html>