<div class="auth-heading">
    <span class="eyebrow">Accès au compte</span>
    <h1>Mot de passe oublié</h1>
    <p>Saisissez l’adresse e-mail associée à votre compte. Un lien de réinitialisation vous sera préparé.</p>
</div>

<form method="post" action="/forgot-password" class="auth-form">
    <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
    <div class="mb-4">
        <label class="form-label" for="email">Adresse e-mail</label>
        <input
            class="form-control form-control-lg"
            id="email"
            name="email"
            type="email"
            required
            autocomplete="email"
            placeholder="nom@exemple.com"
            value="<?= escape((string) ($data['email'] ?? '')) ?>"
        >
    </div>
    <button class="btn btn-emerald btn-lg w-100" type="submit">Demander la réinitialisation</button>
</form>

<p class="auth-switch"><a href="/login">← Retour à la connexion</a></p>
