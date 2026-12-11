<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f493b">
    <title><?= escape($pageTitle) ?> - TaxiBrousse Manager</title>
    <link href="/css/bootstrap.min.css" rel="stylesheet">
    <link href="/css/app.css" rel="stylesheet">
</head>
<body class="auth-page">
    <main class="auth-shell">
        <a class="brand auth-brand" href="/">
            <span class="brand-icon">TB</span>
            <span class="brand-name">TaxiBrousse<small>MANAGER</small></span>
        </a>
        <section class="auth-card">
            <?php if ($successMessage !== ''): ?>
                <div class="alert alert-success app-alert" role="status"><?= escape($successMessage) ?></div>
            <?php endif; ?>
            <?= $content ?>
        </section>
        <a class="auth-back-link" href="/">← Retour à l’accueil</a>
    </main>
    <script src="/js/app.js"></script>
</body>
</html>
