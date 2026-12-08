<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion - TaxiBrousse Manager</title>
</head>
<body>
    <main>
        <h1>Se connecter</h1>

        <?php if ($error !== ''): ?>
            <p role="alert"><?= escape($error) ?></p>
        <?php endif; ?>

        <form method="post" action="/login">
            <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
            <p>
                <label for="email">Adresse e-mail</label>
                <input id="email" name="email" type="email" required autocomplete="email">
            </p>
            <p>
                <label for="mot_de_passe">Mot de passe</label>
                <input id="mot_de_passe" name="mot_de_passe" type="password" required autocomplete="current-password">
            </p>
            <button type="submit">Se connecter</button>
        </form>

        <p><a href="/register">Créer un compte</a> | <a href="/">Accueil</a></p>
    </main>
</body>
</html>
