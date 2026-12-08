<div class="auth-heading">
    <span class="eyebrow">Rejoindre la coopérative</span>
    <h1>Créer un compte</h1>
    <p>Quelques informations suffisent pour commencer.</p>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= escape($error) ?></div>
<?php endif; ?>

<form method="post" action="/register" class="auth-form">
    <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
    <div class="mb-3">
        <label class="form-label" for="nom">Nom complet</label>
        <input class="form-control" id="nom" name="nom" type="text" maxlength="100" required autocomplete="name" placeholder="Votre nom">
    </div>
    <div class="mb-3">
        <label class="form-label" for="email">Adresse e-mail</label>
        <input class="form-control" id="email" name="email" type="email" required autocomplete="email" placeholder="nom@exemple.com">
    </div>
    <div class="mb-3">
        <label class="form-label" for="mot_de_passe">Mot de passe</label>
        <input class="form-control" id="mot_de_passe" name="mot_de_passe" type="password" minlength="8" required autocomplete="new-password" placeholder="8 caractères minimum">
    </div>
    <div class="mb-4">
        <label class="form-label" for="confirmation">Confirmer le mot de passe</label>
        <input class="form-control" id="confirmation" name="confirmation" type="password" minlength="8" required autocomplete="new-password" placeholder="Saisir à nouveau le mot de passe">
    </div>
    <button class="btn btn-orange btn-lg w-100" type="submit">Créer mon compte</button>
</form>

<p class="auth-switch">Vous avez déjà un compte ? <a href="/login">Se connecter</a></p>
