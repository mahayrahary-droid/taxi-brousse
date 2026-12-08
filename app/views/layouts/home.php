<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TaxiBrousse Manager</title>
</head>
<body>
    <h1>TaxiBrousse Manager</h1>

    <?php if ($user): ?>
        <p>Connecté en tant que <?= escape($user['nom']) ?> (<?= escape($user['role']) ?>).</p>
        <p><a href="/dashboard">Mon espace</a></p>
        <form method="post" action="/logout">
            <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
            <button type="submit">Se déconnecter</button>
        </form>
    <?php else: ?>
        <p>Consultez les informations publiques ou connectez-vous à votre compte.</p>
        <p><a href="/login">Se connecter</a> | <a href="/register">Créer un compte</a></p>
    <?php endif; ?>
</body>
</html>
