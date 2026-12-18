<!doctype html>
<?php $currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: ''; ?>
<html lang="<?= escape($language) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f493b">
    <title><?= escape($pageTitle) ?> - TaxiBrousse Manager</title>
    <link href="/css/bootstrap.min.css" rel="stylesheet">
    <link href="/css/app.css" rel="stylesheet">
</head>
<body>
    <?php if ($user): ?>
        <div class="app-shell">
            <aside class="sidebar" id="app-sidebar">
                <a class="brand" href="/">
                    <span class="brand-icon">TB</span>
                    <span class="brand-name">TaxiBrousse<small>MANAGER</small></span>
                </a>

                <div class="sidebar-label"><?= escape(tr('nav.menu')) ?></div>
                <nav class="sidebar-nav" aria-label="Navigation principale">
                    <a class="sidebar-link <?= $currentPath === '/' ? 'active' : '' ?>" href="/" <?= $currentPath === '/' ? 'aria-current="page"' : '' ?>>
                        <span class="nav-symbol" aria-hidden="true">A</span> <?= escape(tr('nav.home')) ?>
                    </a>
                    <?php if (in_array($user['role'], ['administrateur', 'gestionnaire'], true)): ?>
                        <a class="sidebar-link <?= $currentPath === '/dashboard' ? 'active' : '' ?>" href="/dashboard" <?= $currentPath === '/dashboard' ? 'aria-current="page"' : '' ?>>
                            <span class="nav-symbol" aria-hidden="true">T</span> <?= escape(tr('nav.dashboard')) ?>
                        </a>
                    <?php endif; ?>
                    <a class="sidebar-link <?= $currentPath === '/profile' ? 'active' : '' ?>" href="/profile" <?= $currentPath === '/profile' ? 'aria-current="page"' : '' ?>>
                        <span class="nav-symbol" aria-hidden="true">P</span> <?= escape(tr('nav.profile')) ?>
                    </a>
                    <a class="sidebar-link <?= $currentPath === '/preferences' ? 'active' : '' ?>" href="/preferences" <?= $currentPath === '/preferences' ? 'aria-current="page"' : '' ?>>
                        <span class="nav-symbol" aria-hidden="true">S</span> <?= escape(tr('nav.preferences')) ?>
                    </a>
                    <a class="sidebar-link <?= $currentPath === '/emails' || str_starts_with($currentPath, '/emails/') ? 'active' : '' ?>" href="/emails" <?= $currentPath === '/emails' || str_starts_with($currentPath, '/emails/') ? 'aria-current="page"' : '' ?>>
                        <span class="nav-symbol" aria-hidden="true">M</span> Boîte de réception
                        <?php if ($unreadEmailCount > 0): ?>
                            <span class="badge rounded-pill text-bg-warning ms-auto" aria-label="<?= (int) $unreadEmailCount ?> message(s) non lu(s)"><?= (int) $unreadEmailCount ?></span>
                        <?php endif; ?>
                    </a>
                    <?php if ($user['role'] === 'administrateur'): ?>
                        <a class="sidebar-link <?= $currentPath === '/admin/gestionnaires' ? 'active' : '' ?>" href="/admin/gestionnaires" <?= $currentPath === '/admin/gestionnaires' ? 'aria-current="page"' : '' ?>>
                            <span class="nav-symbol" aria-hidden="true">G</span> <?= escape(tr('nav.managers')) ?>
                        </a>
                        <a class="sidebar-link <?= $currentPath === '/admin/utilisateurs' || str_starts_with($currentPath, '/admin/utilisateurs/') ? 'active' : '' ?>" href="/admin/utilisateurs" <?= $currentPath === '/admin/utilisateurs' || str_starts_with($currentPath, '/admin/utilisateurs/') ? 'aria-current="page"' : '' ?>>
                            <span class="nav-symbol" aria-hidden="true">U</span> <?= escape(tr('nav.users')) ?>
                        </a>
                        <a class="sidebar-link <?= $currentPath === '/admin/journal' ? 'active' : '' ?>" href="/admin/journal" <?= $currentPath === '/admin/journal' ? 'aria-current="page"' : '' ?>>
                            <span class="nav-symbol" aria-hidden="true">J</span> <?= escape(tr('nav.journal')) ?>
                        </a>
                    <?php endif; ?>
                    <?php if (in_array($user['role'], ['administrateur', 'gestionnaire'], true)): ?>
                        <a class="sidebar-link <?= $currentPath === '/corbeille' ? 'active' : '' ?>" href="/corbeille" <?= $currentPath === '/corbeille' ? 'aria-current="page"' : '' ?>>
                            <span class="nav-symbol" aria-hidden="true">C</span> <?= escape(tr('nav.trash')) ?>
                        </a>
                        <a class="sidebar-link <?= $currentPath === '/clients' || str_starts_with($currentPath, '/clients/') ? 'active' : '' ?>" href="/clients" <?= $currentPath === '/clients' || str_starts_with($currentPath, '/clients/') ? 'aria-current="page"' : '' ?>>
                            <span class="nav-symbol" aria-hidden="true">C</span> <?= escape(tr('nav.clients')) ?>
                        </a>
                    <?php endif; ?>
                    <?php $catalogueActive = $currentPath === '/produits' || str_starts_with($currentPath, '/produits/'); ?>
                    <a class="sidebar-link <?= $catalogueActive ? 'active' : '' ?>" href="/produits" <?= $catalogueActive ? 'aria-current="page"' : '' ?>>
                        <span class="nav-symbol" aria-hidden="true">V</span> <?= escape(tr('nav.trips')) ?>
                    </a>
                    <?php if (in_array($user['role'], ['administrateur', 'gestionnaire'], true)): ?>
                        <?php $categoriesActive = $currentPath === '/categories' || str_starts_with($currentPath, '/categories/'); ?>
                        <a class="sidebar-link <?= $categoriesActive ? 'active' : '' ?>" href="/categories" <?= $categoriesActive ? 'aria-current="page"' : '' ?>>
                            <span class="nav-symbol" aria-hidden="true">C</span> <?= escape(tr('nav.categories')) ?>
                        </a>
                    <?php endif; ?>
                    <?php $ordersActive = $currentPath === '/commandes' || str_starts_with($currentPath, '/commandes/'); ?>
                    <a class="sidebar-link <?= $ordersActive ? 'active' : '' ?>" href="/commandes" <?= $ordersActive ? 'aria-current="page"' : '' ?>>
                        <span class="nav-symbol" aria-hidden="true">O</span>
                        <?= escape($user['role'] === 'utilisateur' ? tr('nav.my_orders') : tr('nav.orders')) ?>
                    </a>
                </nav>

                <div class="sidebar-bottom">
                    <div class="sidebar-user">
                        <div class="user-avatar"><?= escape(strtoupper(substr($user['nom'], 0, 1))) ?></div>
                        <div class="user-details">
                            <strong><?= escape($user['nom']) ?></strong>
                            <span><?= escape(ucfirst($user['role'])) ?></span>
                        </div>
                    </div>
                    <form method="post" action="/logout" data-confirm="Voulez-vous vraiment vous déconnecter ?">
                        <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
                        <button class="sidebar-logout" type="submit"><?= escape(tr('nav.logout')) ?></button>
                    </form>
                </div>
            </aside>
            <button class="sidebar-backdrop" type="button" aria-label="Fermer le menu" data-sidebar-close></button>

            <div class="main-column">
                <header class="topbar">
                    <button class="menu-toggle" type="button" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="app-sidebar" data-sidebar-toggle>
                        <span></span><span></span><span></span>
                    </button>
                    <div class="topbar-title"><?= escape($pageTitle) ?></div>
                    <div class="topbar-meta">
                        <span class="status-dot"></span>
                        <span><?= escape(tr('topbar.secure')) ?></span>
                    </div>
                </header>
                <main class="page-content">
                    <?php if ($successMessage !== ''): ?>
                        <div class="alert alert-success app-alert" role="status"><?= escape($successMessage) ?></div>
                    <?php endif; ?>
                    <?= $content ?>
                </main>
                <footer class="app-footer"><?= escape(tr('footer.manager')) ?> <span>·</span> <?= escape(tr('footer.coop')) ?></footer>
            </div>
        </div>
    <?php else: ?>
        <header class="public-header">
            <a class="brand" href="/">
                <span class="brand-icon">TB</span>
                <span class="brand-name">TaxiBrousse<small>MANAGER</small></span>
            </a>
            <nav class="public-nav" aria-label="Navigation principale">
                <a href="/login" <?= $currentPath === '/login' ? 'aria-current="page"' : '' ?>>Se connecter</a>
                <a class="btn btn-orange" href="/register" <?= $currentPath === '/register' ? 'aria-current="page"' : '' ?>>Créer un compte</a>
            </nav>
        </header>
        <main class="public-content">
            <?php if ($successMessage !== ''): ?>
                <div class="alert alert-success app-alert" role="status"><?= escape($successMessage) ?></div>
            <?php endif; ?>
            <?= $content ?>
        </main>
        <footer class="public-footer"><?= escape(tr('footer.manager')) ?> <span>·</span> <?= escape(tr('footer.madagascar')) ?></footer>
    <?php endif; ?>
    <script src="/js/app.js"></script>
</body>
</html>
