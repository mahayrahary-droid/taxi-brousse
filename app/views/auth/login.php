<div class="auth-heading">
    <span class="eyebrow">Bon retour</span>
    <h1>Connectez-vous</h1>
    <p>Accédez à votre espace TaxiBrousse Manager.</p>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= escape($error) ?></div>
<?php endif; ?>

<form method="post" action="/login" class="auth-form">
    <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
    <div class="mb-3">
        <label class="form-label" for="email">Adresse e-mail</label>
        <input class="form-control form-control-lg" id="email" name="email" type="email" required autocomplete="email" placeholder="nom@exemple.com">
    </div>
    <div class="mb-4">
        <label class="form-label" for="mot_de_passe">Mot de passe</label>
        <input class="form-control form-control-lg" id="mot_de_passe" name="mot_de_passe" type="password" required autocomplete="current-password" placeholder="Votre mot de passe">
    </div>
    <button class="btn btn-emerald btn-lg w-100" type="submit">Se connecter</button>
</form>

<p class="auth-switch">Vous n’avez pas de compte ? <a href="/register">Créer un compte</a></p>
