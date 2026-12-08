<section class="page-heading">
    <div>
        <span class="eyebrow">Compte connecté</span>
        <h1>Mon profil</h1>
        <p>Modifiez les informations de votre compte.</p>
    </div>
</section>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= escape($error) ?></div>
<?php endif; ?>

<section class="dashboard-section">
    <form method="post" action="/profile" class="auth-form">
        <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">

        <div class="mb-3">
            <label class="form-label" for="nom">Nom complet</label>
            <input
                class="form-control"
                id="nom"
                name="nom"
                type="text"
                maxlength="100"
                required
                autocomplete="name"
                value="<?= escape($data['name'] ?? $user['nom']) ?>"
            >
        </div>

        <div class="mb-4">
            <label class="form-label" for="email">Adresse e-mail</label>
            <input
                class="form-control"
                id="email"
                name="email"
                type="email"
                required
                autocomplete="email"
                value="<?= escape($data['email'] ?? $user['email']) ?>"
            >
        </div>

        <hr>
        <h2 class="h5">Changer le mot de passe</h2>
        <p class="text-muted">Le mot de passe actuel est requis pour changer l’adresse e-mail ou le mot de passe.</p>

        <div class="mb-3">
            <label class="form-label" for="mot_de_passe_actuel">Mot de passe actuel</label>
            <input
                class="form-control"
                id="mot_de_passe_actuel"
                name="mot_de_passe_actuel"
                type="password"
                autocomplete="current-password"
            >
        </div>

        <div class="mb-3">
            <label class="form-label" for="nouveau_mot_de_passe">Nouveau mot de passe</label>
            <input
                class="form-control"
                id="nouveau_mot_de_passe"
                name="nouveau_mot_de_passe"
                type="password"
                minlength="8"
                autocomplete="new-password"
            >
        </div>

        <div class="mb-4">
            <label class="form-label" for="confirmation_mot_de_passe">Confirmer le nouveau mot de passe</label>
            <input
                class="form-control"
                id="confirmation_mot_de_passe"
                name="confirmation_mot_de_passe"
                type="password"
                minlength="8"
                autocomplete="new-password"
            >
        </div>

        <button class="btn btn-orange" type="submit">Enregistrer les modifications</button>
    </form>
</section>
