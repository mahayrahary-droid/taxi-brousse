<div class="auth-heading">
    <span class="eyebrow">Accès au compte</span>
    <h1>Mot de passe oublié</h1>
    <p>Indiquez votre adresse e-mail pour recevoir un lien de réinitialisation.</p>
</div>

<form method="post" action="/mot-de-passe-oublie" class="auth-form">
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
            value="<?= escape($data['email'] ?? '') ?>"
        >
        <div class="form-text">Le message affiché est identique, que l’adresse existe ou non.</div>
    </div>
    <button class="btn btn-emerald btn-lg w-100" type="submit">Envoyer le lien</button>
</form>

<p class="auth-switch">Vous vous souvenez de votre mot de passe ? <a href="/login">Se connecter</a></p>
