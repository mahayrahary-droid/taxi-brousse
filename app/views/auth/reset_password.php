<div class="auth-heading">
    <span class="eyebrow">Sécurité du compte</span>
    <h1>Réinitialiser le mot de passe</h1>
    <p>Choisissez un nouveau mot de passe d’au moins 8 caractères.</p>
</div>

<?php if (!($data['tokenValid'] ?? false)): ?>
    <?php if ($error === ''): ?>
        <div class="alert alert-warning" role="status">
            Le lien utilisé n’est plus valable. Demandez un nouveau lien de réinitialisation.
        </div>
    <?php endif; ?>
    <a class="btn btn-emerald btn-lg w-100" href="/mot-de-passe-oublie">Demander un nouveau lien</a>
<?php else: ?>
    <form method="post" action="/reinitialiser-mot-de-passe" class="auth-form">
        <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
        <input type="hidden" name="token" value="<?= escape((string) ($data['token'] ?? '')) ?>">
        <div class="mb-3">
            <label class="form-label" for="mot_de_passe">Nouveau mot de passe</label>
            <input class="form-control form-control-lg" id="mot_de_passe" name="mot_de_passe" type="password" minlength="8" required autocomplete="new-password" placeholder="8 caractères minimum">
        </div>
        <div class="mb-4">
            <label class="form-label" for="confirmation">Confirmer le mot de passe</label>
            <input class="form-control form-control-lg" id="confirmation" name="confirmation" type="password" minlength="8" required autocomplete="new-password" placeholder="Saisir à nouveau le mot de passe">
        </div>
        <button class="btn btn-emerald btn-lg w-100" type="submit">Réinitialiser le mot de passe</button>
    </form>
<?php endif; ?>

<p class="auth-switch"><a href="/login">Retour à la connexion</a></p>
