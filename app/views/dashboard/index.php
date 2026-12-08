<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mon espace - TaxiBrousse Manager</title>
</head>
<body>
    <main>
        <h1>Mon espace</h1>
        <p>Bienvenue, <?= escape($user['nom']) ?>.</p>
        <p>Rôle : <?= escape($user['role']) ?></p>

        <?php if (in_array($user['role'], ['administrateur', 'gestionnaire'], true)): ?>
            <p><a href="/gestion">Accéder à la zone de gestion</a></p>
        <?php endif; ?>

        <?php if ($user['role'] === 'administrateur'): ?>
            <p><a href="/admin">Accéder à la zone administrateur</a></p>
        <?php endif; ?>

        <p><a href="/">Accueil</a></p>
        <form method="post" action="/logout">
            <input type="hidden" name="csrf_token" value="<?= escape(csrfToken()) ?>">
            <button type="submit">Se déconnecter</button>
        </form>
    </main>
</body>
</html>
