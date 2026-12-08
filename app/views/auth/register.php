<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscription - TaxiBrousse Manager</title>
</head>
<body>
    <main>
        <h1>Créer un compte</h1>

        <?php if ($error !== ''): ?>
            <p role="alert"><?= escape($error) ?></p>
        <?php endif; ?>

        <form method="post" action="/register">
            <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
            <p>
                <label for="nom">Nom</label>
                <input id="nom" name="nom" type="text" maxlength="100" required autocomplete="name">
            </p>
            <p>
                <label for="email">Adresse e-mail</label>
                <input id="email" name="email" type="email" required autocomplete="email">
            </p>
            <p>
                <label for="mot_de_passe">Mot de passe (8 caractères minimum)</label>
                <input id="mot_de_passe" name="mot_de_passe" type="password" minlength="8" required autocomplete="new-password">
            </p>
            <p>
                <label for="confirmation">Confirmer le mot de passe</label>
                <input id="confirmation" name="confirmation" type="password" minlength="8" required autocomplete="new-password">
            </p>
            <button type="submit">Créer mon compte</button>
        </form>

        <p><a href="/login">Se connecter</a> | <a href="/">Accueil</a></p>
    </main>
</body>
</html>
