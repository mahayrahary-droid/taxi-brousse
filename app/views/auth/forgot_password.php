<div class="auth-heading">
    <span class="eyebrow">Accès au compte</span>
    <h1>Mot de passe oublié</h1>
    <p>Indiquez l’adresse e-mail associée à votre compte. Si un compte correspond, un lien de réinitialisation sera préparé dans un e-mail simulé.</p>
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
        <div class="form-text">La réponse reste identique que l’adresse existe ou non. Aucun e-mail réel n’est envoyé.</div>
    </div>
    <button class="btn btn-emerald btn-lg w-100" type="submit">Demander la réinitialisation</button>
</form>

<p class="auth-switch">Vous vous souvenez de votre mot de passe ? <a href="/login">Retour à la connexion</a></p>
