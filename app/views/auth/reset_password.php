<?php
$resetError = $data['resetError'] ?? '';
$token = $data['token'] ?? '';
?>

<?php if ($resetError !== ''): ?>
    <div class="auth-heading">
        <span class="eyebrow">Lien non valide</span>
        <h1>Réinitialisation impossible</h1>
        <p><?= escape($resetError) ?></p>
    </div>
    <p><a class="btn btn-emerald w-100" href="/forgot-password">Demander un nouveau lien</a></p>
<?php else: ?>
    <div class="auth-heading">
        <span class="eyebrow">Nouveau mot de passe</span>
        <h1>Choisissez un nouveau mot de passe</h1>
        <p>Ce lien est valable 30 minutes et ne peut être utilisé qu’une seule fois.</p>
    </div>

    <form method="post" action="/reset-password" class="auth-form">
        <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
        <input type="hidden" name="token" value="<?= escape((string) $token) ?>">

        <div class="mb-3">
            <label class="form-label" for="nouveau_mot_de_passe">Nouveau mot de passe</label>
            <input
                class="form-control form-control-lg"
                id="nouveau_mot_de_passe"
                name="nouveau_mot_de_passe"
                type="password"
                minlength="8"
                required
                autocomplete="new-password"
                placeholder="8 caractères minimum"
            >
        </div>

        <div class="mb-4">
            <label class="form-label" for="confirmation_mot_de_passe">Confirmer le nouveau mot de passe</label>
            <input
                class="form-control form-control-lg"
                id="confirmation_mot_de_passe"
                name="confirmation_mot_de_passe"
                type="password"
                minlength="8"
                required
                autocomplete="new-password"
                placeholder="Répétez le mot de passe"
            >
        </div>

        <button class="btn btn-emerald btn-lg w-100" type="submit">Réinitialiser le mot de passe</button>
    </form>
<?php endif; ?>

<p class="auth-switch"><a href="/login">Retour à la connexion</a></p>
